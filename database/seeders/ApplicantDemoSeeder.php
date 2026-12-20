<?php

namespace Database\Seeders;

use App\Models\ApplicantDocument;
use App\Models\ApplicantPosition;
use App\Models\ApplicantProfile;
use App\Models\Division;
use App\Models\PdsChild;
use App\Models\PdsEducation;
use App\Models\PdsEligibility;
use App\Models\PdsFamilyBackground;
use App\Models\PdsGovernmentId;
use App\Models\PdsOtherInfo;
use App\Models\PdsPersonalInfo;
use App\Models\PdsQuestion;
use App\Models\PdsReference;
use App\Models\PdsTraining;
use App\Models\PdsVoluntaryWork;
use App\Models\PdsWorkExperience;
use App\Models\Position;
use App\Models\User;
use App\Services\ApplicantApplicationService;
use App\Support\PdsFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Made-up SAMPLE applicants for showing HR the Recruitment screens: 5 new applicants and 5 past DA employees
 * (reapplying), each with a filled-in PDS, a resume and a letter of intent (PDF files), trainings and certificates.
 * Their email addresses are verified and reserved example addresses (nothing can be delivered to them).
 *
 *     php artisan db:seed --class=ApplicantDemoSeeder
 *
 * Safe to run again: each account is found by its email and its data is replaced. Never runs on the live server.
 * The password is a sample one for this computer only.
 */
class ApplicantDemoSeeder extends Seeder
{
    public const PASSWORD = 'DemoApplicant#2026';

    /** @var array<int, array<string, mixed>> New applicants. job = [from, to (null = present), title, employer, status, monthly pay]. */
    private const NEW_APPLICANTS = [
        ['first' => 'Maria Clarisse', 'middle' => 'Santos', 'last' => 'Ramos', 'sex' => 'Female', 'dob' => '1999-02-14', 'civil' => 'Single', 'city' => 'Naga City', 'province' => 'Camarines Sur', 'zip' => '4400', 'course' => 'BS Agricultural Technology', 'school' => 'Central Bicol State University of Agriculture', 'grad' => 2021, 'eligibility' => 'Career Service Professional', 'wants' => 'Agriculturist I', 'jobs' => [['2022-02-01', null, 'Farm Technician', 'Ramos Family Farm', 'Contractual', 12000]]],
        ['first' => 'Jericho Paulo', 'middle' => 'Aquino', 'last' => 'Dela Rosa', 'sex' => 'Male', 'dob' => '1997-08-30', 'civil' => 'Single', 'city' => 'Legazpi City', 'province' => 'Albay', 'zip' => '4500', 'course' => 'BS Agricultural and Biosystems Engineering', 'school' => 'Bicol University', 'grad' => 2019, 'eligibility' => 'RA 1080 (Agricultural and Biosystems Engineer)', 'wants' => 'Engineer I', 'jobs' => [['2019-09-02', '2022-06-30', 'Junior Engineer', 'Albay Builders Corporation', 'Contractual', 18000], ['2022-07-04', null, 'Project Engineer', 'Bicol Irrigation Works', 'Contractual', 24000]]],
        ['first' => 'Angelica Mae', 'middle' => 'Lopez', 'last' => 'Bautista', 'sex' => 'Female', 'dob' => '2000-11-05', 'civil' => 'Single', 'city' => 'Iriga City', 'province' => 'Camarines Sur', 'zip' => '4431', 'course' => 'BS Accountancy', 'school' => 'Ateneo de Naga University', 'grad' => 2022, 'eligibility' => null, 'wants' => 'Accounting Clerk', 'jobs' => []],
        ['first' => 'Rodel Cris', 'middle' => 'Garcia', 'last' => 'Villanueva', 'sex' => 'Male', 'dob' => '1995-04-22', 'civil' => 'Married', 'city' => 'Sorsogon City', 'province' => 'Sorsogon', 'zip' => '4700', 'course' => 'BS Information Technology', 'school' => 'Sorsogon State University', 'grad' => 2017, 'eligibility' => 'Career Service Sub-Professional', 'wants' => 'Information Technology Officer I', 'jobs' => [['2017-08-01', '2021-12-31', 'Systems Support Staff', 'Sorsogon Computer Center', 'Contractual', 15000], ['2022-01-03', null, 'IT Assistant', 'Sorsogon Trading Inc.', 'Regular', 21000]]],
        ['first' => 'Katrina Joy', 'middle' => 'Ocampo', 'last' => 'Mendoza', 'sex' => 'Female', 'dob' => '1998-06-18', 'civil' => 'Single', 'city' => 'Daet', 'province' => 'Camarines Norte', 'zip' => '4600', 'course' => 'BS Business Administration, major in Human Resource Management', 'school' => 'Camarines Norte State College', 'grad' => 2020, 'eligibility' => 'Career Service Professional', 'wants' => 'Administrative Assistant I', 'jobs' => [['2020-10-01', '2023-03-31', 'HR Assistant', 'Daet Retail Group', 'Regular', 16000]]],
    ];

    /**
     * Past DA employees (COS or JO) reapplying. They list their DA stints as work experience too.
     * past = [position, year from, year to]; present = what they held last; wants = positions they would apply for.
     *
     * @var array<int, array<string, mixed>>
     */
    private const PAST_EMPLOYEES = [
        ['first' => 'Allan Joseph', 'middle' => 'Cruz', 'last' => 'Reyes', 'sex' => 'Male', 'dob' => '1990-01-09', 'civil' => 'Married', 'city' => 'Pili', 'province' => 'Camarines Sur', 'zip' => '4418', 'course' => 'BS Public Administration', 'school' => 'Partido State University', 'grad' => 2011, 'eligibility' => 'Career Service Professional', 'status' => 'COS', 'present' => 'Administrative Aide VI', 'rate' => 18500, 'since' => '2018-03', 'stay' => 'change', 'wants' => ['Administrative Assistant I', 'Administrative Officer I'], 'past' => [['Administrative Aide III', 2018, 2021], ['Administrative Aide VI', 2021, 2026]]],
        ['first' => 'Belinda', 'middle' => 'Marquez', 'last' => 'Soriano', 'sex' => 'Female', 'dob' => '1988-09-23', 'civil' => 'Married', 'city' => 'Naga City', 'province' => 'Camarines Sur', 'zip' => '4400', 'course' => 'BS Agriculture, major in Crop Science', 'school' => 'Central Bicol State University of Agriculture', 'grad' => 2009, 'eligibility' => 'Career Service Professional', 'status' => 'JO', 'present' => 'Agricultural Technician', 'rate' => 16500, 'since' => '2016-07', 'stay' => 'open', 'wants' => ['Agriculturist I'], 'past' => [['Farm Aide', 2016, 2019], ['Agricultural Technician', 2019, 2026]]],
        ['first' => 'Carlo Miguel', 'middle' => 'Dizon', 'last' => 'Estrada', 'sex' => 'Male', 'dob' => '1993-12-02', 'civil' => 'Single', 'city' => 'Libmanan', 'province' => 'Camarines Sur', 'zip' => '4407', 'course' => 'BS Computer Science', 'school' => 'Ateneo de Naga University', 'grad' => 2014, 'eligibility' => 'Career Service Sub-Professional', 'status' => 'COS', 'present' => 'Computer Programmer', 'rate' => 22000, 'since' => '2020-01', 'stay' => 'change', 'wants' => ['Information Technology Officer I', 'Computer Programmer II'], 'past' => [['Data Encoder', 2020, 2022], ['Computer Programmer', 2022, 2026]]],
        ['first' => 'Diana Rose', 'middle' => 'Aguilar', 'last' => 'Cabrera', 'sex' => 'Female', 'dob' => '1985-05-30', 'civil' => 'Married', 'city' => 'Sipocot', 'province' => 'Camarines Sur', 'zip' => '4408', 'course' => 'BS Accountancy', 'school' => 'Naga College Foundation', 'grad' => 2006, 'eligibility' => 'Career Service Professional', 'status' => 'COS', 'present' => 'Accounting Staff', 'rate' => 20500, 'since' => '2015-02', 'stay' => 'stay', 'wants' => [], 'past' => [['Bookkeeper', 2015, 2018], ['Accounting Staff', 2018, 2026]]],
        ['first' => 'Edgar', 'middle' => 'Santos', 'last' => 'Lim', 'sex' => 'Male', 'dob' => '1982-03-17', 'civil' => 'Married', 'city' => 'Pili', 'province' => 'Camarines Sur', 'zip' => '4418', 'course' => 'Vocational Course in Automotive Servicing', 'school' => 'TESDA Camarines Sur Training Center', 'grad' => 2001, 'eligibility' => null, 'status' => 'JO', 'present' => 'Driver', 'rate' => 14000, 'since' => '2014-09', 'stay' => 'stay', 'wants' => [], 'past' => [['Driver', 2014, 2026]]],
    ];

    private const TRAININGS = [
        ['Basic Occupational Safety and Health', 'Department of Labor and Employment', 8, 'Technical'],
        ['Data Privacy Act Orientation', 'National Privacy Commission', 8, 'Etc.'],
        ['Gender Sensitivity Training', 'DA Regional Field Office 5', 8, 'Technical'],
        ['Records Management Seminar', 'National Archives of the Philippines', 16, 'Technical'],
        ['Microsoft Excel Intermediate', 'TESDA', 16, 'Technical'],
        ['Organic Agriculture NC II', 'TESDA', 24, 'Technical'],
        ['Fundamentals of Government Procurement', 'Government Procurement Policy Board', 16, 'Supervisory'],
    ];

    public function run(): void
    {
        abort_if(app()->isProduction(), 403, 'Sample data is never added to the live server.');

        // Nothing leaves this computer: mail is only collected in memory and nothing is left for the queue worker to send.
        config(['mail.default' => 'array', 'queue.default' => 'sync', 'broadcasting.default' => 'null']);

        Role::findOrCreate('applicant');

        foreach (self::NEW_APPLICANTS as $i => $p) {
            $this->person($i + 1, $p, ApplicantProfile::TYPE_NEW);
        }
        foreach (self::PAST_EMPLOYEES as $i => $p) {
            $this->person($i + 1, $p, ApplicantProfile::TYPE_PAST_EMPLOYEE);
        }

        $this->command?->info('10 sample applicants are ready (5 new, 5 past employees).');
    }

    /** @param array<string, mixed> $p */
    private function person(int $n, array $p, string $type): void
    {
        $past = $type === ApplicantProfile::TYPE_PAST_EMPLOYEE;
        $email = ($past ? 'past.employee' : 'new.applicant')."{$n}@example.com";
        $id = ($past ? 100 : 0) + $n;   // a number to vary the sample data from person to person

        $user = User::updateOrCreate(['email' => $email], [
            'name' => "{$p['first']} {$p['middle']} {$p['last']}", 'first_name' => $p['first'], 'middle_name' => $p['middle'], 'last_name' => $p['last'],
            'password' => Hash::make(self::PASSWORD), 'is_approved' => true, 'access_revoked_at' => null,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles(['applicant']);

        $profile = ['applicant_type' => $type];
        $desired = [];

        if ($past) {
            [$division, $unit] = $this->place($n);
            $profile += [
                'employment_status' => $p['status'], 'present_division' => $division, 'present_unit' => $unit, 'present_position' => $p['present'],
                'monthly_rate' => $p['rate'], 'first_hired_on' => $p['since'].'-01', 'stay_preference' => $p['stay'],
            ];
            // Only titles that exist in the positions list (the sign-up form checks the same).
            $desired = $p['stay'] === 'stay' ? [] : Position::whereIn('title', $p['wants'])->orderBy('title')->pluck('title')->all();
        }
        ApplicantProfile::updateOrCreate(['user_id' => $user->id], $profile);

        ApplicantPosition::where('user_id', $user->id)->delete();
        foreach ($past ? $p['past'] : [] as $order => [$title, $from, $to]) {
            [$division, $unit] = $this->place($n + $order);
            ApplicantPosition::create(['user_id' => $user->id, 'kind' => ApplicantPosition::PAST, 'position' => $title, 'division' => $division, 'unit' => $unit, 'year_from' => $from, 'year_to' => $to, 'sort_order' => $order]);
        }
        foreach ($desired as $order => $title) {
            ApplicantPosition::create(['user_id' => $user->id, 'kind' => ApplicantPosition::DESIRED, 'position' => $title, 'sort_order' => $order]);
        }

        $this->pds($user, $p, $id, $past);
        $this->documents($user, $p, $id, $past, $desired[0] ?? null);
    }

    /** A division and one of its units from the reference data (made-up names if there is none yet). */
    private function place(int $n): array
    {
        $divisions = Division::with('sections')->orderBy('name')->get();

        if ($divisions->isEmpty()) {
            return ['Administrative and Finance Division', 'Accounting Unit'];
        }

        $division = $divisions[$n % $divisions->count()];

        return [$division->name, $division->sections->sortBy('name')->values()->get($n % max(1, $division->sections->count()))?->name];
    }

    /** @param array<string, mixed> $p */
    private function pds(User $user, array $p, int $id, bool $past): void
    {
        $uid = $user->id;
        $married = $p['civil'] === 'Married';
        $address = ['house_no' => (string) (10 + $id), 'street' => 'Rizal Street', 'subdivision' => null, 'barangay' => 'Poblacion', 'city' => $p['city'], 'province' => $p['province'], 'zipcode' => $p['zip']];

        PdsPersonalInfo::updateOrCreate(['user_id' => $uid], [
            'date_of_birth' => $p['dob'], 'sex' => $p['sex'], 'birth_place' => "{$p['city']}, {$p['province']}", 'civil_status' => $p['civil'],
            'citizenship' => 'Filipino', 'citizenship_type' => null, 'citizenship_country' => null,
            'height' => $p['sex'] === 'Male' ? 1.70 : 1.58, 'weight' => $p['sex'] === 'Male' ? 68 : 54, 'blood_type' => ['O+', 'A+', 'B+', 'AB+'][$id % 4],
            'agency_employee_no' => null,
            ...collect($address)->mapWithKeys(fn ($v, $k) => ["res_{$k}" => $v])->all(),
            ...collect($address)->mapWithKeys(fn ($v, $k) => ["perm_{$k}" => $v])->all(),
            'telephone' => null, 'mobile_number' => '0917000'.str_pad((string) (1000 + $id), 4, '0', STR_PAD_LEFT), 'email' => $user->email,
            'umid_number' => '0000-00'.(10000 + $id).'-1', 'pagibig_number' => '1000-0000-'.(1000 + $id), 'philhealth_number' => '10-0000'.(1000 + $id).'-1',
            'philsys_number' => '1000-0000-0000-'.(1000 + $id), 'tin_number' => '100-000-'.(100 + $id).'-000',
        ]);

        $father = ['Roberto', 'Eduardo', 'Ramon', 'Alfredo', 'Domingo'][$id % 5];
        $mother = ['Lourdes', 'Teresita', 'Corazon', 'Remedios', 'Luzviminda'][$id % 5];
        PdsFamilyBackground::updateOrCreate(['user_id' => $uid], [
            'spouse_surname' => $married ? ['Navarro', 'Pascual', 'Tolentino', 'Salvador'][$id % 4] : null,
            'spouse_first_name' => $married ? ['Antonio', 'Marites', 'Joel', 'Grace'][$id % 4] : null,
            'spouse_middle_name' => $married ? 'Reyes' : null, 'spouse_occupation' => $married ? 'Self-employed' : null,
            'spouse_employer' => null, 'spouse_business_address' => null, 'spouse_telephone' => null,
            'father_surname' => $p['last'], 'father_first_name' => $father, 'father_middle_name' => 'Cruz',
            'mother_surname' => ['Villanueva', 'Santos', 'Garcia', 'Mercado', 'Flores'][$id % 5], 'mother_first_name' => $mother, 'mother_middle_name' => 'Dela Cruz',
        ]);

        $this->replaceRows(PdsChild::class, $uid, $married ? [['full_name' => "Sample Child {$p['last']}", 'date_of_birth' => '2020-05-12']] : []);

        $to = (string) $p['grad'];
        $school = fn (string $level, string $name, string $course, int $from, int $until, string $honors) => [
            'level' => $level, 'school_name' => $name, 'course' => $course, 'period_from' => (string) $from, 'period_to' => (string) $until,
            'highest_level' => 'Graduated', 'year_graduated' => (string) $until, 'honors_received' => $honors,
        ];
        $this->replaceRows(PdsEducation::class, $uid, [
            $school('Elementary', "{$p['city']} Central School", 'Primary Education', $p['grad'] - 14, $p['grad'] - 8, 'N/A'),
            $school('Secondary', "{$p['city']} National High School", 'High School', $p['grad'] - 8, $p['grad'] - 4, $id % 3 === 0 ? 'With Honors' : 'N/A'),
            $school('College', $p['school'], $p['course'], $p['grad'] - 4, (int) $to, $id % 4 === 0 ? 'Cum Laude' : 'N/A'),
        ], ordered: false);

        $this->replaceRows(PdsEligibility::class, $uid, $p['eligibility'] ? [[
            'career_service' => $p['eligibility'], 'rating' => (string) (80 + ($id % 9) + 0.5), 'date_of_examination' => ($p['grad'] + 1).'-03-17',
            'place_of_examination' => 'Legazpi City',
        ]] : []);

        $jobs = $past
            ? array_map(fn ($row) => [$row[1].'-01-04', $row[2] >= 2026 ? null : $row[2].'-12-31', $row[0], 'Department of Agriculture RFO 5', $p['status'] === 'COS' ? 'Contract of Service' : 'Job Order', (int) $p['rate'] - ($row[2] >= 2026 ? 0 : 2000), true], $p['past'])
            : array_map(fn ($row) => [...$row, false], $p['jobs']);
        $this->replaceRows(PdsWorkExperience::class, $uid, array_map(fn ($job) => [
            'date_from' => $job[0], 'date_to' => $job[1], 'is_present' => $job[1] === null, 'position_title' => $job[2],
            'department' => $job[6] ? 'Department of Agriculture' : $job[3], 'office' => $job[3], 'supervisor' => 'Immediate Supervisor',
            'location' => "{$p['city']}, {$p['province']}", 'monthly_salary' => $job[5], 'salary_grade' => null, 'status_of_appointment' => $job[4],
            'is_government_service' => $job[6], 'actual_duties' => 'Performed the duties of the position as assigned.', 'accomplishments' => 'Completed assigned work on time.',
        ], $jobs));

        $this->replaceRows(PdsVoluntaryWork::class, $uid, $id % 2 === 0 ? [[
            'organization_name' => "Barangay Poblacion Youth Council, {$p['city']}", 'organization_address' => "{$p['city']}, {$p['province']}",
            'date_from' => '2023-06-01', 'date_to' => '2023-06-30', 'number_of_hours' => 40, 'position' => 'Volunteer',
        ]] : []);

        $this->replaceRows(PdsTraining::class, $uid, array_map(fn ($t, $k) => [
            'title' => $t[0], 'date_from' => (2023 + $k).'-05-08', 'date_to' => sprintf('%d-05-%02d', 2023 + $k, 7 + (int) ceil($t[2] / 8)), 'number_of_hours' => $t[2],
            'type_of_ld' => $t[3], 'conducted_by' => $t[1],
        ], $this->trainingsFor($id), [0, 1, 2]));

        PdsOtherInfo::updateOrCreate(['user_id' => $uid], [
            'special_skills' => [['Computer literacy', 'Public speaking', 'Report writing', 'Farm management', 'Data encoding'][$id % 5], 'Teamwork'],
            'non_academic_distinctions' => $id % 3 === 0 ? ['Employee of the Quarter (sample)'] : [],
            'organization_memberships' => $id % 2 === 0 ? ['Samahan ng mga Kabataan (sample)'] : [],
        ]);

        PdsQuestion::updateOrCreate(['user_id' => $uid], array_fill_keys(['q34_a', 'q34_b', 'q35_a', 'q35_b', 'q36', 'q37', 'q38_a', 'q38_b', 'q39', 'q40_a', 'q40_b', 'q40_c'], false));

        $this->replaceRows(PdsReference::class, $uid, [
            ['name' => 'Dr. Elena M. Ramos', 'address' => 'Pili, Camarines Sur', 'telephone' => '09170000001'],
            ['name' => 'Engr. Jose P. Dela Cruz', 'address' => 'Naga City', 'telephone' => '09170000002'],
            ['name' => 'Atty. Carmen L. Bautista', 'address' => 'Legazpi City', 'telephone' => '09170000003'],
        ]);

        PdsGovernmentId::updateOrCreate(['user_id' => $uid], [
            'id_type' => "Driver's License", 'id_number' => 'N01-26-'.(100000 + $id), 'date_of_issuance' => '2024-02-11',
            'place_of_issuance' => 'LTO Naga', 'date_accomplished' => '2026-12-10',
        ]);
    }

    /** Three trainings, a different three for each person. */
    private function trainingsFor(int $id): array
    {
        return array_map(fn ($k) => self::TRAININGS[($id + $k * 2) % count(self::TRAININGS)], [0, 1, 2]);
    }

    /** @param array<string, mixed> $p */
    private function documents(User $user, array $p, int $id, bool $past, ?string $desired): void
    {
        $name = "{$p['first']} {$p['middle'][0]}. {$p['last']}";
        $wants = $desired ?? ($past ? $p['present'] : $p['wants']);
        $trainings = $this->trainingsFor($id);

        // The old resume, letter and listed items go, files and all, so running again leaves one of each.
        $service = app(ApplicantApplicationService::class);
        $user->applicantDocuments()->get()->each(fn (ApplicantDocument $d) => $service->removeDocument($d));

        $education = "{$p['course']}, {$p['school']} ({$p['grad']})";
        $experience = $past ? "Past DA RFO 5 {$p['status']} staff: ".collect($p['past'])->map(fn ($r) => "{$r[0]} ({$r[1]}-{$r[2]})")->implode('; ') : ($p['jobs'] ? collect($p['jobs'])->map(fn ($j) => "{$j[2]}, {$j[3]}")->implode('; ') : 'Fresh graduate, ready to learn on the job.');

        $resume = '<h1 style="margin:0">'.e($name).'</h1><p>'.e("{$p['city']}, {$p['province']}").' | '.e($user->email).' | 0917 000 '.(1000 + $id).'</p><hr>'
            .'<h3>Objective</h3><p>'.e("To serve as {$wants} at the Department of Agriculture Regional Field Office 5.").'</p>'
            .'<h3>Education</h3><p>'.e($education).'</p>'
            .'<h3>Experience</h3><p>'.e($experience).'</p>'
            .'<h3>Trainings</h3><ul>'.collect($trainings)->map(fn ($t) => '<li>'.e("{$t[0]} - {$t[1]} ({$t[2]} hours)").'</li>')->implode('').'</ul>'
            .'<p style="color:#666;font-size:11px">Sample document for demonstration.</p>';

        $letter = '<p>December 18, 2026</p><p>The Regional Executive Director<br>Department of Agriculture Regional Field Office 5<br>San Agustin, Pili, Camarines Sur</p><p>Sir/Madam:</p>'
            .'<p>'.e("I am writing to express my interest in the position of {$wants}.").'</p>'
            .'<p>'.e($past
                ? "I served the office as {$p['status']} staff ({$p['present']}) and would be glad to serve again. I know the work and the people, and I am ready to continue."
                : "I finished {$p['course']} at {$p['school']} and I want to put what I learned to work for Filipino farmers and fishers.").'</p>'
            .'<p>Attached are my Personal Data Sheet and other documents. Thank you for your time and consideration.</p><p>Respectfully yours,<br><br><strong>'.e($name).'</strong></p>'
            .'<p style="color:#666;font-size:11px">Sample document for demonstration.</p>';

        foreach (['resume' => [$resume, 'resume'], 'letter_of_intent' => [$letter, 'letter-of-intent']] as $type => [$html, $file]) {
            $stored = "applicant/{$user->id}/".Str::random(40).'.pdf';
            PdsFiles::disk()->put($stored, Pdf::loadHTML("<html><body style=\"font-family:sans-serif;font-size:13px\">{$html}</body></html>")->setPaper('a4')->output());
            $user->applicantDocuments()->create([
                'title' => ApplicantDocument::MAIN_TYPES[$type], 'type' => $type, 'file_path' => $stored,
                'original_name' => Str::slug($name)."-{$file}.pdf", 'size' => PdsFiles::disk()->size($stored),
            ]);
        }

        // Trainings and certificates listed on My Application (no file attached, which is allowed).
        foreach ($trainings as $k => [$title, $issuer, $hours]) {
            $user->applicantDocuments()->create(['title' => $title, 'type' => $k === 2 ? 'certificate' : 'training', 'issuer' => $issuer, 'issued_on' => (2023 + $k).'-05-12', 'hours' => $hours]);
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function replaceRows(string $model, int $userId, array $rows, bool $ordered = true): void
    {
        $model::where('user_id', $userId)->delete();

        foreach (array_values($rows) as $order => $row) {
            $model::create(['user_id' => $userId] + $row + ($ordered ? ['sort_order' => $order] : []));
        }
    }
}
