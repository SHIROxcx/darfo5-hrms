<?php

namespace App\Services;

use App\Models\ApplicantDocument;
use App\Models\ApplicantPosition;
use App\Models\ApplicantProfile;
use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use App\Support\PdsFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What a person applying for a position tells HR: new applicant or past DA employee, and for a past employee the
 * answers from the COS/JO reapplication survey (present job, years in DA, positions held, positions wanted),
 * plus trainings and certificates.
 *
 * One home for the rules, used at sign-up (CreateNewUser) and on the My Application page.
 */
class ApplicantApplicationService
{
    public const MAX_DESIRED = 2;

    public const MAX_PAST = 30;

    public const MAX_DOCUMENTS = 15;

    public const MIN_YEAR = 1950;

    /**
     * Drops rows left blank, and the "positions I want" list when the person does not want a different position.
     * Array keys are kept, so an error such as "past_positions.2.position" points at the row they typed in.
     */
    public function clean(array $input): array
    {
        $past = ($input['applicant_type'] ?? null) === ApplicantProfile::TYPE_PAST_EMPLOYEE;
        $filled = fn ($value) => $value !== null && $value !== '';

        $rows = is_array($input['past_positions'] ?? null) ? $input['past_positions'] : [];
        $input['past_positions'] = array_filter($rows, fn ($row) => is_array($row) && array_filter($row, $filled) !== []);

        $desired = is_array($input['desired_positions'] ?? null) ? $input['desired_positions'] : [];
        $wantsChange = $past && ($input['stay_preference'] ?? null) !== 'stay';
        $input['desired_positions'] = $wantsChange ? array_filter($desired, fn ($v) => is_string($v) && $filled($v)) : [];

        return $input;
    }

    /** Validation rules. A new applicant is asked only the type; the rest applies to past employees. Give it the cleaned input. */
    public function rules(array $input): array
    {
        $rules = ['applicant_type' => ['required', Rule::in(ApplicantProfile::TYPES)]];

        if (($input['applicant_type'] ?? null) !== ApplicantProfile::TYPE_PAST_EMPLOYEE) {
            return $rules;
        }

        $change = ($input['stay_preference'] ?? null) === 'change';
        $thisYear = (int) now()->format('Y');
        $now = now()->format('Y-m');

        $year = ['nullable', 'integer', 'between:'.self::MIN_YEAR.','.$thisYear];

        return $rules + [
            'employment_status' => ['required', 'string', 'max:60'],
            'present_division' => ['nullable', 'string', 'max:255'],
            'present_unit' => ['nullable', 'string', 'max:255'],
            'present_position' => ['required', 'string', 'max:255'],
            'monthly_rate' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            // A month input sends "2021-03"; "YYYY-MM" strings sort in date order, so they can be compared as text.
            'first_hired_on' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', function ($attribute, $value, $fail) use ($now) {
                if ($value < sprintf('%d-01', self::MIN_YEAR) || $value > $now) {
                    $fail('The month you were first hired is not possible.');
                }
            }],
            'stay_preference' => ['required', Rule::in(ApplicantProfile::STAY)],
            'desired_positions' => [$change ? 'required' : 'nullable', 'array', 'max:'.self::MAX_DESIRED],
            'desired_positions.*' => ['string', 'max:255', 'distinct', Rule::exists('positions', 'title')],
            'past_positions' => ['nullable', 'array', 'max:'.self::MAX_PAST],
            'past_positions.*.position' => ['required', 'string', 'max:255'],
            'past_positions.*.division' => ['nullable', 'string', 'max:255'],
            'past_positions.*.unit' => ['nullable', 'string', 'max:255'],
            'past_positions.*.year_from' => $year,
            'past_positions.*.year_to' => [...$year, function ($attribute, $value, $fail) use ($input) {
                $from = $input['past_positions'][explode('.', $attribute)[1]]['year_from'] ?? null;
                if ($from !== null && $from !== '' && (int) $value < (int) $from) {
                    $fail('Year to cannot be earlier than year from.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        $pick = 'Choose whether you are a new applicant or a past DA employee.';
        $year = 'Enter a four-digit year, '.self::MIN_YEAR.' or later and not in the future.';

        return [
            'applicant_type.required' => $pick,
            'applicant_type.in' => $pick,
            'employment_status.required' => 'Employment status is required.',
            'employment_status.max' => 'Employment status is too long (maximum :max characters).',
            'present_position.required' => 'Present position is required.',
            'present_position.max' => 'Present position is too long (maximum :max characters).',
            'present_division.max' => 'Division is too long (maximum :max characters).',
            'present_unit.max' => 'Unit is too long (maximum :max characters).',
            'monthly_rate.numeric' => 'Monthly rate must be a number.',
            'monthly_rate.min' => 'Monthly rate cannot be negative.',
            'monthly_rate.max' => 'Monthly rate is too large.',
            'first_hired_on.required' => 'Tell us the month and year you were first hired at DA.',
            'first_hired_on.regex' => 'Choose the month and year you were first hired at DA.',
            'stay_preference.required' => 'Tell us if you want to stay in your present position.',
            'stay_preference.in' => 'Tell us if you want to stay in your present position.',
            'desired_positions.required' => 'Choose the position you want to apply for (up to '.self::MAX_DESIRED.').',
            'desired_positions.max' => 'You can choose up to '.self::MAX_DESIRED.' positions.',
            'desired_positions.*.exists' => 'Choose a position from the list.',
            'desired_positions.*.distinct' => 'Choose two different positions.',
            'past_positions.max' => 'You can list up to '.self::MAX_PAST.' past positions.',
            'past_positions.*.position.required' => 'Each past position needs a position title.',
            'past_positions.*.position.max' => 'A position title is too long (maximum :max characters).',
            'past_positions.*.year_from.integer' => $year,
            'past_positions.*.year_from.between' => $year,
            'past_positions.*.year_to.integer' => $year,
            'past_positions.*.year_to.between' => $year,
        ];
    }

    /** Saves validated answers. Past-employee answers are kept (not deleted) if the person later says they are a new applicant. */
    public function save(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $profile = $user->applicantProfile()->firstOrNew();
            $profile->applicant_type = $data['applicant_type'];

            if ($data['applicant_type'] === ApplicantProfile::TYPE_PAST_EMPLOYEE) {
                $profile->fill(Arr::only($data, ['employment_status', 'present_division', 'present_unit', 'present_position', 'monthly_rate', 'stay_preference']));
                $profile->first_hired_on = $data['first_hired_on'].'-01';
            }

            $profile->save();

            if ($data['applicant_type'] !== ApplicantProfile::TYPE_PAST_EMPLOYEE) {
                return;
            }

            $user->applicantPositions()->delete();

            $order = 0;
            foreach (array_values($data['past_positions'] ?? []) as $row) {
                $user->applicantPositions()->create([
                    'kind' => ApplicantPosition::PAST,
                    'position' => $row['position'],
                    'division' => $row['division'] ?? null,
                    'unit' => $row['unit'] ?? null,
                    'year_from' => $row['year_from'] ?? null,
                    'year_to' => $row['year_to'] ?? null,
                    'sort_order' => $order++,
                ]);
            }

            foreach (array_values($data['desired_positions'] ?? []) as $title) {
                $user->applicantPositions()->create([
                    'kind' => ApplicantPosition::DESIRED,
                    'position' => $title,
                    'sort_order' => $order++,
                ]);
            }
        });
    }

    /** The saved answers, shaped for the page (the month as "YYYY-MM", like the month input). */
    public function details(User $user): array
    {
        $profile = $user->applicantProfile;
        $positions = $user->applicantPositions()->orderBy('sort_order')->orderBy('id')->get();
        $hired = $profile?->first_hired_on;

        return [
            'applicant_type' => $profile?->applicant_type,
            'employment_status' => $profile?->employment_status,
            'present_division' => $profile?->present_division,
            'present_unit' => $profile?->present_unit,
            'present_position' => $profile?->present_position,
            'monthly_rate' => $profile?->monthly_rate,
            'first_hired_on' => $hired?->format('Y-m'),
            'years_in_da' => $hired ? (int) $hired->diffInYears(now()) : null,
            'stay_preference' => $profile?->stay_preference,
            'desired_positions' => $positions->where('kind', ApplicantPosition::DESIRED)->pluck('position')->values()->all(),
            'past_positions' => $positions->where('kind', ApplicantPosition::PAST)
                ->map(fn (ApplicantPosition $p) => $p->only(['position', 'division', 'unit', 'year_from', 'year_to']))
                ->values()->all(),
        ];
    }

    /** The lists the page offers: divisions with their units, and positions. Typed text is still accepted for past jobs. */
    public function choices(): array
    {
        return [
            'divisions' => Division::with('sections:id,division_id,name')->orderBy('name')->get(['id', 'name'])
                ->map(fn (Division $d) => ['name' => $d->name, 'units' => $d->sections->pluck('name')->sort()->values()->all()])
                ->all(),
            'positions' => Position::orderBy('title')->pluck('title')->all(),
        ];
    }

    public function documents(User $user): array
    {
        return $user->applicantDocuments()->orderByDesc('id')->get()->map(fn (ApplicantDocument $d) => [
            'id' => $d->id,
            'title' => $d->title,
            'type' => $d->type,
            'issuer' => $d->issuer,
            'issued_on' => $d->issued_on?->format('Y-m-d'),
            'hours' => $d->hours,
            'has_file' => $d->file_path !== null,
            'original_name' => $d->original_name,
            'size' => $d->size,
        ])->all();
    }

    public function addDocument(User $user, array $data, ?UploadedFile $file): ApplicantDocument
    {
        // store(): a random file name on the private disk, so the person's own file name is never trusted as a path.
        $path = $file?->store("applicant/{$user->id}", PdsFiles::DISK);

        $document = $user->applicantDocuments()->create([
            'title' => $data['title'],
            'type' => $data['type'],
            'issuer' => $data['issuer'] ?? null,
            'issued_on' => $data['issued_on'] ?? null,
            'hours' => $data['hours'] ?? null,
            'file_path' => $path,
            'original_name' => $file ? Str::limit(basename($file->getClientOriginalName()), 200, '') : null,
            'size' => $file?->getSize(),
        ]);

        // A new resume or letter of intent replaces the old one, file and all.
        if (array_key_exists($data['type'], ApplicantDocument::MAIN_TYPES)) {
            $user->applicantDocuments()->where('type', $data['type'])->whereKeyNot($document->id)->get()
                ->each(fn (ApplicantDocument $old) => $this->removeDocument($old));
        }

        return $document;
    }

    public function removeDocument(ApplicantDocument $document): void
    {
        if ($document->file_path !== null) {
            PdsFiles::disk()->delete($document->file_path);
        }

        $document->delete();
    }

    /** The stored file. The caller has already checked who may open it. */
    public function fileResponse(ApplicantDocument $document): StreamedResponse
    {
        abort_unless($document->file_path !== null && PdsFiles::disk()->exists($document->file_path), 404);

        $response = PdsFiles::disk()->response($document->file_path, $document->original_name);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
