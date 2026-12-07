<?php

namespace App\Services;

use App\Models\Division;
use App\Models\PdsGovernmentId;
use App\Models\Section;
use App\Models\User;
use App\Support\PdsFiles;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Illuminate\Support\Facades\Storage;

/** What the ARTA ID card prints for a person (resources/views/id/arta-id.blade.php). */
class IdCardService
{
    /** field on the card => [what it is called, where it is filled in, the PDS tab when it is a PDS field] */
    private const REQUIRED = [
        'employee_id' => ['Employee number', 'pds', 'personal'],
        'position' => ['Position', 'hr', null],
        'office' => ['Office', 'hr', null],
        'photo_data_uri' => ['Profile photo', 'profile', null],
        'signature_data_uri' => ['Signature', 'pds', 'references'],
    ];

    /** Everything on the card, with the pictures as data URIs. */
    public function card(User $user): object
    {
        $user->loadMissing(['employeeProfile', 'pdsPersonalInfo']);
        $ep = $user->employeeProfile;
        $gov = PdsGovernmentId::where('user_id', $user->id)->first();

        $employeeNumber = $ep?->employee_number
            ?? $user->pdsPersonalInfo?->agency_employee_no;

        return (object) [
            'employee_id' => $employeeNumber,
            'name' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')),
            'position' => $ep?->position,
            'office' => $this->officeAbbreviation($ep?->section, $ep?->division),
            'employment_type' => $ep?->employment_type,
            'photo_data_uri' => $user->photo ? $this->fileToDataUri(Storage::disk('public')->path($user->photo)) : null,
            'signature_data_uri' => PdsFiles::dataUri($gov?->signature),
            'border_img' => $this->fileToDataUri(public_path('images/arta-border.png')),
            'bagong_pilipinas_img' => $this->fileToDataUri(public_path('images/bagong-pilipinas.png')),
            'da_logo_img' => $this->fileToDataUri(public_path('images/da-masarig-logo.png')),
            'qr_data_uri' => $employeeNumber ? $this->qrDataUri($employeeNumber) : null,
        ];
    }

    /**
     * What is still missing before this card can be printed.
     *
     * @return list<array{label: string, fix: string, section: string|null}>
     */
    public function missing(object $card): array
    {
        $missing = [];

        foreach (self::REQUIRED as $field => [$label, $fix, $section]) {
            if (blank($card->{$field})) {
                $missing[] = ['label' => $label, 'fix' => $fix, 'section' => $section];
            }
        }

        return $missing;
    }

    private function fileToDataUri(string $absolutePath): ?string
    {
        if (! is_file($absolutePath)) {
            return null;
        }

        $mime = mime_content_type($absolutePath) ?: 'image/png';
        $data = base64_encode(file_get_contents($absolutePath));

        return "data:{$mime};base64,{$data}";
    }

    /** Where a scan of the card leads: one set address, not whichever one HR happened to open the system with. */
    public function verifyUrl(string $employeeNumber): string
    {
        return rtrim(config('app.id_qr_url'), '/').route('public.employee.show', $employeeNumber, false);
    }

    private function qrDataUri(string $employeeNumber): string
    {
        return Builder::create()
            ->data($this->verifyUrl($employeeNumber))
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->size(300)
            ->margin(10)
            ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
            ->build()
            ->getDataUri();
    }

    /** "ORED - ICT Unit": the division's and section's short names, or whichever one exists. */
    private function officeAbbreviation(?string $sectionName, ?string $divisionName): ?string
    {
        $division = $divisionName ? Division::where('name', $divisionName)->value('abbreviation') : null;
        $section = $sectionName ? Section::where('name', $sectionName)->value('abbreviation') : null;

        if ($division && $section) {
            return "{$division} - {$section}";
        }

        return $division ?? $section;
    }
}
