<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * The requirements for new hires (nonpermanent personnel), from the agency form AFD-HRMS-043-3, minus what HR itself
 * provides (the approved letter request, the approved memorandum, and the BIR forms). A person who was hired from the
 * applicants uploads a scan of each on their profile; HR reads them there.
 *
 * Each item: label, group, whether it is required, and an optional note.
 */
final class NewHireRequirements
{
    public const ITEMS = [
        'urinalysis' => ['Urinalysis test results', 'Medical', true, null],
        'cbc' => ['Complete blood count test results', 'Medical', true, null],
        'xray' => ['X-ray test results', 'Medical', true, null],
        'drug_test' => ['Drug test results', 'Medical', true, null],
        'medical_certificate' => ['Certificate of medical fitness', 'Medical', true, null],
        'vaccination_card' => ['COVID-19 vaccination card', 'Medical', false, 'Only if you are vaccinated.'],
        'tor' => ['Transcript of Records (TOR)', 'Documents', false, 'If applicable.'],
        'pds' => ['Personal Data Sheet (CS Form No. 212, Revised 2025), signed', 'Documents', true, 'Print it with Generate PDS on your profile, sign it, then scan it.'],
        'atm' => ['Land Bank ATM card, showing the savings account number', 'Documents', true, 'A copy also goes to the Cash Unit.'],
        'sss' => ['Social Security System (SSS) number', 'Documents', true, null],
        'pagibig' => ['PAG-IBIG HDMF number / MDF', 'Documents', true, null],
        'philhealth' => ['PhilHealth number / MDR', 'Documents', true, null],
        'tin' => ['Tax Identification Number (TIN)', 'Documents', true, null],
        'nbi' => ['NBI clearance', 'Documents', true, null],
    ];

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::ITEMS);
    }

    /**
     * Who has the list: an employee who was hired from the applicants (they keep their applicant record) into a
     * nonpermanent post. The form is for nonpermanent personnel only, so a permanent hire has none.
     */
    public static function applies(User $user): bool
    {
        return $user->hasRole('employee')
            && $user->applicantProfile()->exists()
            && ($type = $user->employeeProfile?->employment_type) !== null
            && strtolower($type) !== 'permanent';
    }

    /** The checklist for the profile page: every requirement with the file sent for it, or null when the person has none. */
    public static function forUser(User $user): ?array
    {
        if (! self::applies($user)) {
            return null;
        }

        $files = $user->newHireFiles()->get()->keyBy('requirement');
        $items = [];

        foreach (self::ITEMS as $key => [$label, $group, $required, $note]) {
            $file = $files->get($key);
            $items[] = [
                'key' => $key,
                'label' => $label,
                'group' => $group,
                'required' => $required,
                'note' => $note,
                'file' => $file ? ['id' => $file->id, 'original_name' => $file->original_name, 'size' => $file->size, 'sent_at' => $file->updated_at->toIso8601String()] : null,
            ];
        }

        $required = collect($items)->where('required', true);

        return [
            'position' => $user->employeeProfile->position,
            'hired_on' => $user->employeeProfile->date_hired ? Carbon::parse($user->employeeProfile->date_hired)->toDateString() : null,
            'items' => $items,
            'required_total' => $required->count(),
            'required_done' => $required->filter(fn ($item) => $item['file'] !== null)->count(),
        ];
    }
}
