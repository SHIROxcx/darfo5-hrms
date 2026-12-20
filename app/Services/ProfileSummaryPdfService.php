<?php

namespace App\Services;

use App\Models\ApplicantProfile;
use App\Models\User;
use App\Support\PdfBrowsershot;
use App\Support\PdsFiles;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

/**
 * The one-page "Personal & Professional Profile" infographic: a picture of what the person put in their PDS, for a
 * hiring panel or a file. It is a summary, not CS Form 212 (that stays in PdsPdfService, never restyled).
 * Works for employees and applicants alike, because every PDS table is keyed by user_id.
 */
class ProfileSummaryPdfService
{
    /** Rows each box of the page holds. Any more are counted as "+ N more" so the page never spills over. */
    public const LIMITS = ['education' => 5, 'eligibility' => 3, 'work' => 4, 'trainings' => 8, 'items' => 4, 'references' => 3];

    private const EDUCATION_LEVELS = ['Elementary', 'Secondary', 'Vocational', 'College', 'Graduate Studies'];

    public function __construct(private PdsPdfService $pds) {}

    /**
     * Everything the view prints, already cut to what fits.
     *
     * @return array<string, mixed>
     */
    public function summaryFor(User $user): array
    {
        ['ep' => $ep, 'pds' => $pds] = $this->pds->dataFor($user);
        $personal = $pds['personal'];
        $applicant = $user->applicantProfile;

        $education = collect(self::EDUCATION_LEVELS)
            ->flatMap(fn (string $level) => collect($pds['education'])->where('level', $level))
            ->filter(fn ($row) => $this->clean($row->school_name) || $this->clean($row->course))
            ->values();

        $work = collect($pds['work_experience'])
            ->sortByDesc(fn ($row) => ($row->is_present ? '9' : '0').($row->date_from?->format('Y-m-d') ?? '0000-00-00'))
            ->values();

        $trainings = collect($pds['trainings'])
            ->sortByDesc(fn ($row) => $row->date_from?->format('Y-m-d') ?? '0000-00-00')
            ->values();

        $other = $pds['other_info'];

        return [
            'name' => $this->fullName($user),
            'photo' => $this->photoOf($user, $pds['government_id']?->passport_photo),
            // An employee shows position and office; an applicant shows what they are applying as.
            'headline' => $ep
                ? [$this->clean($ep->position), collect([$ep->division, $ep->section])->map(fn ($v) => $this->clean($v))->filter()->join(' · ')]
                : [$applicant?->applicant_type === ApplicantProfile::TYPE_PAST_EMPLOYEE ? 'Past DA employee' : 'Applicant', $this->clean($applicant?->present_position)],
            'personal' => [
                'Name' => $this->fullName($user),
                'Age' => $personal?->date_of_birth ? (string) $personal->date_of_birth->age : null,
                'Sex' => $this->clean($personal?->sex),
                'Civil Status' => $this->clean($personal?->civil_status),
                'Date of Birth' => $personal?->date_of_birth?->format('F j, Y'),
                'Place of Birth' => $this->clean($personal?->birth_place),
                'Residential Address' => collect([
                    $personal?->res_house_no, $personal?->res_street, $personal?->res_subdivision,
                    $personal?->res_barangay, $personal?->res_city, $personal?->res_province,
                ])->map(fn ($v) => $this->clean($v))->filter()->join(', '),
                'Mobile' => $this->clean($personal?->mobile_number),
                'Email' => $this->clean($personal?->email) ?? $user->email,
            ],
            'education' => $this->cut($education, 'education', fn ($row) => [
                'level' => $row->level,
                'school' => $this->clean($row->school_name),
                'course' => $this->clean($row->course),
                'years' => $this->clean($row->year_graduated) ?? collect([$row->period_from, $row->period_to])->map(fn ($v) => $this->clean($v))->filter()->join(' – '),
            ]),
            'eligibility' => $this->cut(collect($pds['eligibilities']), 'eligibility', fn ($row) => [
                'name' => $this->clean($row->career_service),
                'detail' => collect([$this->clean($row->rating) ? 'Rating '.$row->rating : null, $row->date_of_examination?->format('M j, Y')])->filter()->join(' · '),
            ]),
            'work' => $this->cut($work, 'work', fn ($row) => [
                'period' => $this->period($row->date_from, $row->date_to, (bool) $row->is_present),
                'title' => $this->clean($row->position_title),
                'where' => collect([$row->office, $row->department])->map(fn ($v) => $this->clean($v))->filter()->unique()->join(' · '),
                'status' => $this->clean($row->status_of_appointment),
            ]),
            'trainings' => $this->cut($trainings, 'trainings', fn ($row) => [
                'title' => $this->clean($row->title),
                'detail' => collect([
                    $row->date_from?->format('M Y'),
                    $row->number_of_hours ? $row->number_of_hours.' hrs' : null,
                    $this->clean($row->conducted_by),
                ])->filter()->join(' · '),
            ]),
            // The PDS keeps skills and hobbies in one list; honors come from the education rows.
            'other' => [
                'Special Skills & Hobbies' => $this->items($other?->special_skills ?? []),
                'Academic Distinctions' => $this->items(collect($pds['education'])->pluck('honors_received')->all()),
                'Awards & Recognitions' => $this->items($other?->non_academic_distinctions ?? []),
                'Association Membership' => $this->items($other?->organization_memberships ?? []),
            ],
            'references' => collect($pds['references'])->take(self::LIMITS['references'])->map(fn ($row) => [
                'name' => $this->clean($row->name),
                'detail' => collect([$this->clean($row->address), $this->clean($row->telephone)])->filter()->join(' · '),
            ])->all(),
            'made_on' => Carbon::now('Asia/Manila')->format('F j, Y'),
        ];
    }

    /** The page's HTML. $preview adds an on-screen outline for the local html-preview route; it never reaches the PDF. */
    public function buildHtml(User $user, bool $preview = false): string
    {
        return view('profile-summary.pdf', ['s' => $this->summaryFor($user), 'preview' => $preview])->render();
    }

    public function buildPdf(User $user): string
    {
        return $this->browsershot($this->buildHtml($user))->pdf();
    }

    public function filenameFor(User $user): string
    {
        return 'Profile_Summary_'
            .str_replace(' ', '_', strtoupper($user->last_name ?? 'EMPLOYEE'))
            .'_'.now()->format('Ymd').'.pdf';
    }

    /** @return array{rows: list<array<string, mixed>>, more: int} */
    private function cut(Collection $rows, string $key, callable $shape): array
    {
        $limit = self::LIMITS[$key];

        return [
            'rows' => $rows->take($limit)->map($shape)->values()->all(),
            'more' => max(0, $rows->count() - $limit),
        ];
    }

    /** One line for a list of short items: the first few, then how many were left out. */
    private function items(array $list): string
    {
        $items = collect($list)->map(fn ($v) => $this->clean(is_string($v) ? $v : null))->filter()->unique()->values();
        $line = $items->take(self::LIMITS['items'])->join(', ');

        return $items->count() > self::LIMITS['items'] ? $line.' (+'.($items->count() - self::LIMITS['items']).' more)' : $line;
    }

    /** The PDS prints "N/A" for a box that does not apply; the summary just leaves it out. */
    private function clean(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' || strcasecmp($text, 'N/A') === 0 ? null : $text;
    }

    private function fullName(User $user): string
    {
        return collect([$user->first_name, $user->middle_name, $user->last_name, $user->name_ext])->filter()->join(' ');
    }

    private function period(?DateTimeInterface $from, ?DateTimeInterface $to, bool $present): string
    {
        $end = $present ? 'Present' : $to?->format('Y');

        return collect([$from?->format('Y'), $end])->filter()->unique()->join(' – ');
    }

    /** The passport photo of the PDS, else the profile photo; null shows the grey silhouette. */
    private function photoOf(User $user, ?string $passportPhoto): ?string
    {
        if ($uri = PdsFiles::dataUri($passportPhoto)) {
            return $uri;
        }

        $public = Storage::disk('public');
        if ($user->photo && $public->exists($user->photo)) {
            return 'data:'.($public->mimeType($user->photo) ?: 'image/jpeg').';base64,'.base64_encode($public->get($user->photo));
        }

        return null;
    }

    private function browsershot(string $html): Browsershot
    {
        // A4 with no margin: the design is full-bleed and its own box is exactly one page tall.
        return PdfBrowsershot::make($html)
            ->format('A4')
            ->margins(0, 0, 0, 0, 'mm')
            ->showBackground()
            ->waitUntilNetworkIdle()
            ->deviceScaleFactor(2)
            ->timeout(60);
    }
}
