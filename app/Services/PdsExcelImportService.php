<?php

namespace App\Services;

use App\Models\PhBarangay;
use App\Models\PhCity;
use App\Models\PhProvince;
use App\Support\XlsxReader;
use Carbon\Carbon;
use RuntimeException;

/**
 * Reads a filled CS Form No. 212 (Revised 2026) Excel file into PDS sections.
 *
 * It only reads: nothing is saved. The person checks every section on the PDS page and saves it themselves.
 * The cell addresses follow Files/CS Form No. 212 Revised 2026 Personal Data Sheet PDS.xlsx (sheets C1-C11);
 * a test keeps them in step with that template. Tick boxes are linked cells that hold TRUE or FALSE.
 */
class PdsExcelImportService
{
    private const EDUCATION_ROWS = [55 => 'Elementary', 56 => 'Secondary', 57 => 'Vocational', 58 => 'College', 59 => 'Graduate Studies'];

    private const APPOINTMENT_STATUSES = ['Permanent', 'Temporary', 'Casual', 'Coterminous', 'Contractual', 'Substitute', 'Job Order', 'Contract of Service', 'Pakyaw'];

    /** Question => [YES cell, NO cell] on sheet C4. */
    private const QUESTIONS = [
        'q34_a' => ['H3', 'J3'], 'q34_b' => ['H8', 'J8'], 'q35_a' => ['H13', 'J13'], 'q35_b' => ['H18', 'J18'],
        'q36' => ['H23', 'J23'], 'q37' => ['H27', 'J27'], 'q38_a' => ['H31', 'J31'], 'q38_b' => ['H34', 'J34'],
        'q39' => ['H37', 'J37'], 'q40_a' => ['H43', 'J43'], 'q40_b' => ['H45', 'J45'], 'q40_c' => ['H47', 'J47'],
    ];

    /** @var list<string> */
    private array $notes = [];

    /** @var array<string, array<string, string>> */
    private array $sheets = [];

    /**
     * @return array{draft: array<string, mixed>, counts: array<string, int>, notes: list<string>}
     */
    public function read(string $path): array
    {
        $this->notes = [];
        $this->sheets = [];

        $reader = new XlsxReader($path);
        foreach ($reader->sheetNames() as $name) {
            if (preg_match('/^C(\d+)(?!\d)/', $name, $m)) {
                $this->sheets[(int) $m[1]] = $reader->cells($name);
            }
        }

        $first = $this->sheets[1] ?? [];
        $marker = ($first['A3'] ?? '').' '.($first['A62'] ?? '');
        if (! preg_match('/Revised\s+2026/i', $marker) || ! isset($this->sheets[2], $this->sheets[3], $this->sheets[4])) {
            throw new RuntimeException('This is not the CS Form No. 212 (Revised 2026) Excel file. Please use the 2026 form: older versions are not supported.');
        }

        $family = $this->family();
        $draft = array_filter([
            'personal' => $this->personal(),
            'family' => $family['family'],
            'children' => $family['children'],
            'education' => $this->education(),
            'eligibilities' => $this->eligibilities(),
            'work_experience' => $this->workExperience(),
            'trainings' => $this->trainings(),
            'voluntary_work' => $this->voluntaryWork(),
            'other_info' => $this->otherInfo(),
            'questions' => $this->questions(),
            'references' => $this->references(),
            'government_id' => $this->governmentId(),
        ], fn ($section) => $section !== [] && $section !== null);

        $counts = array_map(fn ($section) => count(array_filter($section, fn ($v) => $v !== null && $v !== '' && $v !== [])), $draft);

        return ['draft' => $draft, 'counts' => $counts, 'notes' => $this->notes];
    }

    // ── Sections ────────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function personal(): array
    {
        $value = fn (string $cell) => $this->cell(1, $cell);

        $civil = collect(['D17' => 'Single', 'E17' => 'Married', 'D18' => 'Widowed', 'E19' => 'Separated', 'D20' => 'Other'])
            ->filter(fn ($label, $cell) => $this->ticked(1, $cell))->values()->first();

        $citizenship = null;
        $type = null;
        $country = null;
        if ($this->ticked(1, 'K13')) {
            $citizenship = 'Dual Citizenship';
            $type = $this->ticked(1, 'L14') ? 'by_birth' : ($this->ticked(1, 'M14') ? 'by_naturalization' : null);
            // The country drop-down stores the position of the chosen line in Q11:Q217 (line 1 is its own heading).
            $position = (int) $value('J16');
            $country = $position > 1 ? $this->cell(1, 'Q'.(10 + $position)) : null;
        } elseif ($this->ticked(1, 'J13')) {
            $citizenship = 'Filipino';
        }

        $data = [
            'date_of_birth' => $this->date($value('D13'), 'Date of birth'),
            'birth_place' => $value('D15'),
            'sex' => $this->ticked(1, 'D16') ? 'Male' : ($this->ticked(1, 'E16') ? 'Female' : null),
            'civil_status' => $civil,
            'height' => $this->measure($value('D22'), 3, 'Height'),
            'weight' => $this->measure($value('D24'), 500, 'Weight'),
            'blood_type' => $this->bloodType($value('D25')),
            'umid_number' => $value('D27'),
            'pagibig_number' => $value('D29'),
            'philhealth_number' => $value('D31'),
            'philsys_number' => $value('D32'),
            'tin_number' => $value('D33'),
            'agency_employee_no' => $value('D34'),
            'citizenship' => $citizenship,
            'citizenship_type' => $type,
            'citizenship_country' => $country,
            'res_house_no' => $value('I17'), 'res_street' => $value('L17'),
            'res_subdivision' => $value('I19'), 'res_barangay' => $value('L19'),
            'res_city' => $value('I22'), 'res_province' => $value('L22'), 'res_zipcode' => $value('I24'),
            'perm_house_no' => $value('I25'), 'perm_street' => $value('L25'),
            'perm_subdivision' => $value('I27'), 'perm_barangay' => $value('L27'),
            'perm_city' => $value('I29'), 'perm_province' => $value('L29'), 'perm_zipcode' => $value('I31'),
            'telephone' => $value('I32'),
            'mobile_number' => $this->mobile($value('I33')),
            'email' => $value('I34'),
        ];

        $data = array_filter($data, fn ($v) => $v !== null && $v !== '');
        $this->matchPlace($data, 'res', 'Residential');
        $this->matchPlace($data, 'perm', 'Permanent');

        $required = [
            'sex' => 'Sex', 'birth_place' => 'Place of birth', 'civil_status' => 'Civil status', 'date_of_birth' => 'Date of birth',
            'mobile_number' => 'Mobile no.', 'citizenship' => 'Citizenship', 'res_house_no' => 'Residential house/lot no.',
            'res_street' => 'Residential street', 'res_barangay' => 'Residential barangay', 'res_city' => 'Residential city',
            'res_province' => 'Residential province', 'perm_house_no' => 'Permanent house/lot no.', 'perm_street' => 'Permanent street',
            'perm_barangay' => 'Permanent barangay', 'perm_city' => 'Permanent city', 'perm_province' => 'Permanent province',
            'pagibig_number' => 'PAG-IBIG no.', 'philhealth_number' => 'PhilHealth no.', 'philsys_number' => 'PhilSys no.', 'tin_number' => 'TIN',
        ];
        $missing = array_values(array_diff_key($required, $data));
        if ($missing !== [] && $data !== []) {
            $this->notes[] = 'Personal information: not found in the file: '.implode(', ', $missing).'.';
        }

        if (($data['citizenship'] ?? null) === 'Dual Citizenship' && empty($data['citizenship_country'])) {
            $this->notes[] = 'Personal information: you ticked Dual Citizenship but the other country was not found. Please choose it.';
        }

        return $data;
    }

    /**
     * The PDS page picks province, city and barangay from the Philippine lists and stores the list's own spelling
     * ("Butuan City (City)"); typed text is turned into that spelling so the page can select it again.
     *
     * @param  array<string, mixed>  $data
     */
    private function matchPlace(array &$data, string $prefix, string $label): void
    {
        $typed = $data[$prefix.'_province'] ?? null;
        if ($typed === null) {
            return;
        }

        $province = PhProvince::whereRaw('lower(name) = ?', [mb_strtolower($typed)])->first();
        if ($province === null) {
            $this->notes[] = "{$label} province \"{$typed}\" is not in the list. Please choose it.";

            return;
        }
        $data[$prefix.'_province'] = $province->name;

        $typedCity = $data[$prefix.'_city'] ?? null;
        if ($typedCity === null) {
            return;
        }

        $city = PhCity::where('province_id', $province->id)->get()->first(fn ($c) => $this->placeKey($c->name) === $this->placeKey($typedCity));
        if ($city === null) {
            $this->notes[] = "{$label} city \"{$typedCity}\" is not in the list for {$province->name}. Please choose it.";

            return;
        }
        $data[$prefix.'_city'] = str_starts_with(strtolower($city->name), 'city of') ? $city->name : ($city->is_city ? $city->name.' (City)' : $city->name);
        if (empty($data[$prefix.'_zipcode']) && $city->zip_code) {
            $data[$prefix.'_zipcode'] = $city->zip_code;
        }

        $typedBarangay = $data[$prefix.'_barangay'] ?? null;
        if ($typedBarangay === null) {
            return;
        }
        $barangay = PhBarangay::where('city_id', $city->id)->get()->first(fn ($b) => $this->placeKey($b->name) === $this->placeKey($typedBarangay));
        if ($barangay === null) {
            $this->notes[] = "{$label} barangay \"{$typedBarangay}\" is not in the list for {$city->name}. Please choose it.";

            return;
        }
        $data[$prefix.'_barangay'] = $barangay->name;
    }

    /** "City of Butuan", "Butuan City", "Butuan (City)" and "Brgy. Libertad" all compare as their bare name. */
    private function placeKey(string $name): string
    {
        return trim(preg_replace('/\s*\(city\)|^(?:city|municipality) of\s+|\s+city$|^(?:brgy|barangay)\.?\s+/i', '', mb_strtolower(trim($name))) ?? '');
    }

    /** @return array{family: array<string, string>, children: list<array<string, string|null>>} */
    private function family(): array
    {
        $value = fn (string $cell) => $this->cell(1, $cell);

        $family = array_filter([
            'spouse_surname' => $value('D36'), 'spouse_first_name' => $value('D37'), 'spouse_name_ext' => $value('H37'),
            'spouse_middle_name' => $value('D38'), 'spouse_occupation' => $value('D39'), 'spouse_employer' => $value('D40'),
            'spouse_business_address' => $value('D41'), 'spouse_telephone' => $value('D42'),
            'father_surname' => $value('D44'), 'father_first_name' => $value('D45'), 'father_name_ext' => $value('H45'),
            'father_middle_name' => $value('D46'),
            'mother_surname' => $value('D48'), 'mother_first_name' => $value('D49'), 'mother_middle_name' => $value('D50'),
        ], fn ($v) => $v !== null && $v !== '');

        $children = [];
        foreach ([[1, range(37, 49), 'I', 'L', 'M', 'N'], [7, range(4, 23), 'I', 'K', 'L', 'N']] as [$sheet, $rows, $nameFrom, $nameTo, $dobFrom, $dobTo]) {
            foreach ($rows as $row) {
                $name = $this->span($sheet, $nameFrom, $nameTo, $row);
                if ($name === null || preg_match('/^n\/?a$/i', $name)) {
                    continue;
                }
                $dob = $this->span($sheet, $dobFrom, $dobTo, $row);
                $children[] = ['full_name' => $name, 'date_of_birth' => $dob === null ? null : $this->date($dob, 'Child date of birth')];
            }
        }

        return ['family' => $family, 'children' => $children];
    }

    /** @return list<array<string, string|null>> */
    private function education(): array
    {
        $rows = [];
        $add = function (int $sheet, int $row, ?string $level) use (&$rows) {
            $school = $this->span($sheet, 'D', 'F', $row);
            $course = $this->span($sheet, 'G', 'I', $row);
            if ($school === null && $course === null) {
                return;
            }
            if ($level === null) {
                $this->notes[] = "Education (sheet C{$sheet}, row {$row}): the level was not understood, so this row was skipped.";

                return;
            }
            $rows[] = [
                'level' => $level, 'school_name' => $school, 'course' => $course,
                'period_from' => $this->year($this->cell($sheet, 'J'.$row)), 'period_to' => $this->year($this->cell($sheet, 'K'.$row)),
                'highest_level' => $this->cell($sheet, 'L'.$row), 'year_graduated' => $this->year($this->cell($sheet, 'M'.$row)),
                'honors_received' => $this->cell($sheet, 'N'.$row),
            ];
        };

        foreach (self::EDUCATION_ROWS as $row => $level) {
            $add(1, $row, $level);
        }
        foreach (range(6, 42) as $row) {
            $add(8, $row, $this->educationLevel($this->span(8, 'A', 'C', $row)));
        }

        return $rows;
    }

    /** @return list<array<string, string|null>> */
    private function eligibilities(): array
    {
        $rows = [];
        foreach ([[2, range(5, 11), 'L', 'M', 'I', 'K'], [9, range(5, 28), 'J', 'K', 'I', 'I']] as [$sheet, $range, $license, $valid, $placeFrom, $placeTo]) {
            foreach ($range as $row) {
                $name = $this->span($sheet, 'A', 'E', $row);
                if ($name === null) {
                    continue;
                }
                $validity = $this->cell($sheet, $valid.$row);
                $rows[] = [
                    'career_service' => $name, 'rating' => $this->cell($sheet, 'F'.$row),
                    'date_of_examination' => $this->date($this->span($sheet, 'G', 'H', $row), 'Date of examination'),
                    'place_of_examination' => $this->span($sheet, $placeFrom, $placeTo, $row),
                    'license_number' => $this->cell($sheet, $license.$row),
                    'license_validity' => $validity === null ? null : $this->date($validity, 'Licence validity'),
                ];
            }
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function workExperience(): array
    {
        $rows = [];
        foreach ([[2, range(18, 41)], [6, range(7, 39)]] as [$sheet, $range]) {
            foreach ($range as $row) {
                $position = $this->span($sheet, 'D', 'F', $row);
                $agency = $this->span($sheet, 'G', 'I', $row);
                $from = $this->span($sheet, 'A', 'B', $row);
                if ($position === null && $agency === null && $from === null) {
                    continue;
                }

                $to = $this->cell($sheet, 'C'.$row);
                $present = $to !== null && preg_match('/^(present|now|current|to date)$/i', $to) === 1;
                $status = $this->cell($sheet, 'L'.$row);
                $gov = $this->cell($sheet, 'M'.$row);

                $rows[] = [
                    'date_from' => $from === null ? null : $this->date($from, "Work experience row {$row}: start date"),
                    'date_to' => $present || $to === null ? null : $this->date($to, "Work experience row {$row}: end date"),
                    'is_present' => $present,
                    'position_title' => $position,
                    'department' => $agency,
                    'monthly_salary' => $this->salary($this->cell($sheet, 'J'.$row)),
                    'salary_grade' => $this->grade($this->cell($sheet, 'K'.$row)),
                    'status_of_appointment' => $status === null ? null : $this->status($status),
                    'is_government_service' => $gov !== null && preg_match('/^(y|yes|true|1)/i', $gov) === 1,
                ];
            }
        }
        if ($rows !== []) {
            $this->notes[] = 'Work experience: the Excel file has no office, supervisor, place, duties or accomplishments. Please add them for the Work Experience Sheet.';
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function trainings(): array
    {
        $rows = [];
        foreach ([[3, range(5, 21)], [5, range(6, 49)]] as [$sheet, $range]) {
            foreach ($range as $row) {
                $title = $this->span($sheet, 'A', 'D', $row);
                if ($title === null) {
                    continue;
                }
                $from = $this->cell($sheet, 'E'.$row);
                $to = $this->cell($sheet, 'F'.$row);
                $rows[] = [
                    'title' => $title,
                    'date_from' => $from === null ? null : $this->date($from, 'Training start date'),
                    'date_to' => $to === null ? null : $this->date($to, 'Training end date'),
                    'number_of_hours' => $this->hours($this->cell($sheet, 'G'.$row)),
                    'type_of_ld' => $this->trainingType($this->cell($sheet, 'H'.$row)),
                    'conducted_by' => $this->span($sheet, 'I', 'K', $row),
                ];
            }
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function voluntaryWork(): array
    {
        $rows = [];
        foreach ([[3, range(27, 35)], [10, range(6, 34)]] as [$sheet, $range]) {
            foreach ($range as $row) {
                $organization = $this->span($sheet, 'A', 'D', $row);
                if ($organization === null) {
                    continue;
                }
                $from = $this->cell($sheet, 'E'.$row);
                $to = $this->cell($sheet, 'F'.$row);
                $rows[] = [
                    // The form has one box for "name & address"; the PDS page has two, each 100 letters at most.
                    'organization_name' => mb_substr($organization, 0, 100),
                    'organization_address' => mb_strlen($organization) > 100 ? mb_substr($organization, 100, 100) : null,
                    'date_from' => $from === null ? null : $this->date($from, 'Voluntary work start date'),
                    'date_to' => $to === null ? null : $this->date($to, 'Voluntary work end date'),
                    'number_of_hours' => $this->hours($this->cell($sheet, 'G'.$row)),
                    'position' => $this->span($sheet, 'H', 'K', $row),
                ];
            }
        }

        return $rows;
    }

    /** @return array<string, list<string>> */
    private function otherInfo(): array
    {
        $lists = ['special_skills' => [], 'non_academic_distinctions' => [], 'organization_memberships' => []];
        foreach ([[3, range(39, 45)], [11, range(4, 34)]] as [$sheet, $range]) {
            foreach ($range as $row) {
                foreach ([['special_skills', 'A', 'B'], ['non_academic_distinctions', 'C', 'H'], ['organization_memberships', 'I', 'K']] as [$key, $from, $to]) {
                    $text = $this->span($sheet, $from, $to, $row);
                    if ($text !== null && ! preg_match('/^n\/?a$/i', $text)) {
                        $lists[$key][] = mb_substr($text, 0, 100);
                    }
                }
            }
        }

        return array_filter($lists);
    }

    /** @return array<string, bool> */
    private function questions(): array
    {
        $answers = [];
        $unanswered = [];
        foreach (self::QUESTIONS as $key => [$yes, $no]) {
            $isYes = $this->ticked(4, $yes);
            $isNo = $this->ticked(4, $no);
            if ($isYes === $isNo) {
                $unanswered[] = $this->questionLabel($key);

                continue;
            }
            $answers[$key] = $isYes;
            if ($isYes) {
                $this->notes[] = 'Legal declarations: you ticked YES for item '.$this->questionLabel($key).'. Please type the details yourself.';
            }
        }
        if ($answers !== [] && $unanswered !== []) {
            $this->notes[] = 'Legal declarations: no clear YES or NO for item(s) '.implode(', ', $unanswered).'. Please answer them.';
        }

        return $answers;
    }

    /** @return list<array<string, string>> */
    private function references(): array
    {
        $rows = [];
        foreach (range(52, 54) as $row) {
            $name = $this->span(4, 'A', 'F', $row);
            if ($name === null) {
                continue;
            }
            $rows[] = array_filter([
                'name' => $name,
                'address' => $this->cell(4, 'G'.$row),
                'telephone' => $this->span(4, 'H', 'J', $row),
            ], fn ($v) => $v !== null);
        }

        return $rows;
    }

    /** @return array<string, string> */
    private function governmentId(): array
    {
        $issued = $this->span(4, 'D', 'E', 64);
        $date = null;
        $place = $issued;
        // The form has one box, "Date/Place of Issuance"; the PDS page keeps them apart.
        if ($issued !== null && preg_match('/(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}|\d{4}-\d{2}-\d{2})/', $issued, $m)) {
            $date = $this->date($m[1], 'Date of issuance');
            $place = trim(preg_replace('/\s*[\/,;-]?\s*$|^\s*[\/,;-]\s*/', '', str_replace($m[1], '', $issued)) ?? '');
        }

        return array_filter([
            'id_type' => $this->span(4, 'D', 'E', 61),
            'id_number' => $this->span(4, 'D', 'E', 62),
            'date_of_issuance' => $date,
            'place_of_issuance' => $place === '' ? null : $place,
        ], fn ($v) => $v !== null);
    }

    // ── Cell helpers ────────────────────────────────────────────────────────────

    private function cell(int $sheet, string $address): ?string
    {
        $value = $this->sheets[$sheet][$address] ?? null;

        return $value === null || $value === '' ? null : $value;
    }

    /** First filled cell from column $from to $to of one row (merged boxes keep their text in the first cell). */
    private function span(int $sheet, string $from, string $to, int $row): ?string
    {
        foreach (range($from, $to) as $column) {
            $value = $this->cell($sheet, $column.$row);
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private function ticked(int $sheet, string $address): bool
    {
        return strtoupper($this->sheets[$sheet][$address] ?? '') === 'TRUE';
    }

    private function date(?string $text, string $what): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = trim($text);
        $date = null;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m)) {
            $date = [$m[1], $m[2], $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/', $text, $m)) {
            $date = [$m[3], $m[2], $m[1]]; // the form says dd/mm/yyyy
        } elseif (preg_match('/^[A-Za-z]{3,9}\.? \d{1,2}, \d{4}$/', $text)) {
            try {
                return Carbon::parse($text)->format('Y-m-d');
            } catch (\Throwable) {
                $date = null;
            }
        }

        if ($date !== null && checkdate((int) $date[1], (int) $date[2], (int) $date[0])) {
            return sprintf('%04d-%02d-%02d', $date[0], $date[1], $date[2]);
        }

        $this->notes[] = "{$what}: \"{$text}\" was not understood as a date, so it was left empty.";

        return null;
    }

    private function year(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        return preg_match('/^(\d{4})-\d{2}-\d{2}$/', $text, $m) ? $m[1] : mb_substr($text, 0, 20);
    }

    private function measure(?string $text, float $max, string $what): ?string
    {
        if ($text === null || ! preg_match('/\d+(?:[.,]\d+)?/', $text, $m)) {
            return null;
        }
        $number = (float) str_replace(',', '.', $m[0]);
        // "155" for a height means centimetres.
        if ($what === 'Height' && $number > $max && $number <= 300) {
            $number /= 100;
        }
        if ($number <= 0 || $number > $max) {
            $this->notes[] = "{$what}: \"{$text}\" looks wrong, so it was left empty.";

            return null;
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }

    private function bloodType(?string $text): ?string
    {
        if ($text === null || ! preg_match('/^(AB|A|B|O)\s*(\+|-|pos(?:itive)?|neg(?:ative)?)$/i', trim($text), $m)) {
            return null;
        }

        return strtoupper($m[1]).(str_starts_with(strtolower($m[2]), 'p') || $m[2] === '+' ? '+' : '-');
    }

    private function mobile(?string $text): ?string
    {
        // Excel drops the leading zero of a number typed as 9171234567.
        return $text !== null && preg_match('/^9\d{9}$/', $text) ? '0'.$text : $text;
    }

    private function salary(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $number = str_replace([',', ' '], '', preg_replace('/[^\d.,\s]/', '', $text) ?? '');

        return is_numeric($number) ? $number : null;
    }

    private function grade(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        if (preg_match('/(\d{1,2})\s*-\s*(\d)/', $text, $m)) {
            return $m[1].'-'.$m[2];
        }

        return preg_match('/^\d{1,2}$/', trim($text)) ? trim($text) : null;
    }

    private function status(string $text): ?string
    {
        foreach (self::APPOINTMENT_STATUSES as $status) {
            if (strcasecmp($status, trim($text)) === 0) {
                return $status;
            }
        }
        if (preg_match('/^(cos|contract of service)$/i', trim($text))) {
            return 'Contract of Service';
        }
        if (preg_match('/^(jo|job order)$/i', trim($text))) {
            return 'Job Order';
        }

        $this->notes[] = "Work experience: the appointment status \"{$text}\" is not in the list, so it was left empty. Please choose one.";

        return null;
    }

    private function hours(?string $text): ?string
    {
        return $text !== null && preg_match('/\d+/', $text, $m) ? $m[0] : null;
    }

    private function trainingType(?string $text): string
    {
        return match (true) {
            $text !== null && stripos($text, 'manag') !== false => 'Managerial',
            $text !== null && stripos($text, 'supervis') !== false => 'Supervisory',
            $text !== null && stripos($text, 'tech') !== false => 'Technical',
            default => 'Etc.',
        };
    }

    private function educationLevel(?string $text): ?string
    {
        return match (true) {
            $text === null => null,
            stripos($text, 'elem') !== false => 'Elementary',
            stripos($text, 'second') !== false || stripos($text, 'high school') !== false => 'Secondary',
            stripos($text, 'vocat') !== false || stripos($text, 'trade') !== false => 'Vocational',
            stripos($text, 'grad') !== false => 'Graduate Studies',
            stripos($text, 'college') !== false => 'College',
            default => null,
        };
    }

    private function questionLabel(string $key): string
    {
        return strtoupper(str_replace('q', '', str_replace('_', '.', $key)));
    }
}
