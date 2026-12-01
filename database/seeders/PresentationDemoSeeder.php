<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Memo;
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
use App\Models\RecordEvent;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use App\Services\LeaveService;
use App\Services\MemoService;
use App\Support\AnnouncementFiles;
use App\Support\PdsFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Made-up SAMPLE data for presenting the system on a developer or demo computer: a complete PDS for permanent1, service
 * records, holidays, leave applications, memos, announcements and two sign-ups waiting for approval.
 *
 *     php artisan db:seed --class=PresentationDemoSeeder
 *
 * Safe to run again. Needs the normal seeders first (permanent1..permanent10 and an admin). Never runs on the live server,
 * and sends no email. It REPLACES permanent1's PDS, so run it only where that account is a demo account.
 */
class PresentationDemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->isProduction(), 403, 'Sample data is never added to the live server.');

        // Nothing leaves this computer: mail is only collected in memory and nothing is left for the queue worker to send.
        config(['mail.default' => 'array', 'queue.default' => 'sync', 'broadcasting.default' => 'null']);

        $employee = User::where('email', 'permanent1@hris.com')->firstOrFail();
        $admin = User::role('admin')->orderBy('id')->firstOrFail();

        $this->pds($employee);
        $this->serviceRecords($employee);
        $this->holidays();
        $this->leave($admin);
        $this->announcements($admin);
        $this->memos($admin);
        $this->pendingSignUps();

        $this->command?->info('Sample data for the presentation is ready.');
    }

    private function pds(User $user): void
    {
        $id = $user->id;
        $photo = "photos/demo-user-{$id}.png";
        $passport = "pds/{$id}/demo-passport-photo.png";
        Storage::disk('public')->put($photo, $this->placeholderPhoto(600, 600));
        Storage::disk(PdsFiles::DISK)->put($passport, $this->placeholderPhoto(413, 531));
        $user->forceFill(['photo' => $photo])->save();
        $user->employeeProfile?->update(['date_hired' => '2001-06-04']);

        PdsPersonalInfo::updateOrCreate(['user_id' => $id], [
            'date_of_birth' => '1979-05-14', 'sex' => 'Female', 'birth_place' => 'Naga City, Camarines Sur', 'civil_status' => 'Married',
            'citizenship' => 'Filipino', 'citizenship_type' => null, 'citizenship_country' => null,
            'height' => 1.62, 'weight' => 58, 'blood_type' => 'O+', 'agency_employee_no' => $user->employeeProfile?->employee_number,
            'res_house_no' => '24', 'res_street' => 'Magnolia Street', 'res_subdivision' => 'Villa Sample Homes',
            'res_barangay' => 'Triangulo', 'res_city' => 'Naga City', 'res_province' => 'Camarines Sur', 'res_zipcode' => '4400',
            'perm_house_no' => '24', 'perm_street' => 'Magnolia Street', 'perm_subdivision' => 'Villa Sample Homes',
            'perm_barangay' => 'Triangulo', 'perm_city' => 'Naga City', 'perm_province' => 'Camarines Sur', 'perm_zipcode' => '4400',
            'telephone' => '(054) 473-0000', 'mobile_number' => '09171234567', 'email' => $user->email,
            'umid_number' => '0000-1234567-8', 'pagibig_number' => '1234-5678-9012', 'philhealth_number' => '12-345678901-2',
            'philsys_number' => '1234-5678-9012-3456', 'tin_number' => '123-456-789-000',
        ]);

        PdsFamilyBackground::updateOrCreate(['user_id' => $id], [
            'spouse_surname' => 'Skiles', 'spouse_first_name' => 'Antonio', 'spouse_middle_name' => 'Reyes',
            'spouse_occupation' => 'Civil Engineer', 'spouse_employer' => 'Sample Builders Corporation',
            'spouse_business_address' => 'Panganiban Drive, Naga City', 'spouse_telephone' => '(054) 472-0000',
            'father_surname' => 'Sauer', 'father_first_name' => 'Roberto', 'father_middle_name' => 'Santos',
            'mother_surname' => 'Villanueva', 'mother_first_name' => 'Lourdes', 'mother_middle_name' => 'Cruz',
        ]);

        $this->replaceRows(PdsChild::class, $id, [
            ['full_name' => 'Sofia Sauer Skiles', 'date_of_birth' => '2008-03-21'],
            ['full_name' => 'Miguel Sauer Skiles', 'date_of_birth' => '2012-09-05'],
        ]);

        $this->replaceRows(PdsEducation::class, $id, [
            $this->school('Elementary', 'Naga Central School I', 'Primary Education', '1986', '1992', 'With Honors'),
            $this->school('Secondary', 'Camarines Sur National High School', 'High School', '1992', '1996', 'With Honors'),
            $this->school('Vocational', 'TESDA Regional Training Center', 'Computer Systems Servicing NC II', '1996', '1996', 'N/A'),
            $this->school('College', 'Central Bicol State University of Agriculture', 'BS Agriculture, major in Crop Science', '1996', '2000', 'Cum Laude'),
            $this->school('Graduate Studies', 'Bicol University', 'Master in Public Administration', '2008', '2011', 'With Distinction'),
        ], ordered: false);

        $this->replaceRows(PdsEligibility::class, $id, [
            ['career_service' => 'Career Service Professional', 'rating' => '84.50', 'date_of_examination' => '2001-03-18', 'place_of_examination' => 'Legazpi City'],
            ['career_service' => 'RA 1080 (Licensed Agriculturist)', 'rating' => '86.20', 'date_of_examination' => '2000-08-13', 'place_of_examination' => 'Manila', 'license_number' => '0001234', 'license_validity' => '2028-05-14'],
        ]);

        $office = 'DA Regional Field Office 5';
        $job = fn (string $from, ?string $to, string $title, string $grade, int $salary, string $duties, string $done) => [
            'date_from' => $from, 'date_to' => $to, 'is_present' => $to === null, 'position_title' => $title,
            'department' => 'Department of Agriculture', 'office' => $office, 'supervisor' => 'Regional Executive Director',
            'location' => 'Pili, Camarines Sur', 'monthly_salary' => $salary, 'salary_grade' => $grade,
            'status_of_appointment' => 'Permanent', 'is_government_service' => true, 'actual_duties' => $duties, 'accomplishments' => $done,
        ];
        $this->replaceRows(PdsWorkExperience::class, $id, [
            $job('2020-10-01', null, 'Director I', '25-1', 42445, 'Leads the Research Division and its R4D centers.', 'Set up the organic farming research program in three provinces.'),
            $job('2017-01-02', '2020-09-30', 'Chief Agriculturist', '24-1', 38000, 'Supervised crop programs and field staff.', 'Raised program completion from 78% to 95%.'),
            $job('2012-01-02', '2016-12-31', 'Supervising Agriculturist', '22-1', 32000, 'Planned and monitored regional rice and corn projects.', 'Trained 400 farmer-leaders on climate-resilient practices.'),
            $job('2005-01-03', '2011-12-31', 'Agriculturist II', '15-1', 21000, 'Provided technical assistance to farmer groups.', 'Assisted 25 farmer associations to qualify for support programs.'),
            $job('2001-06-04', '2004-12-31', 'Agriculturist I', '11-1', 13500, 'Conducted field validation and data gathering.', 'Completed baseline surveys in 12 municipalities.'),
        ]);

        $this->replaceRows(PdsVoluntaryWork::class, $id, [
            ['organization_name' => 'Philippine Red Cross, Camarines Sur Chapter', 'organization_address' => 'Naga City', 'date_from' => '2019-06-01', 'date_to' => '2019-06-30', 'number_of_hours' => 40, 'position' => 'Volunteer'],
            ['organization_name' => 'Barangay Triangulo Community Garden', 'organization_address' => 'Triangulo, Naga City', 'date_from' => '2022-01-15', 'date_to' => '2022-12-15', 'number_of_hours' => 96, 'position' => 'Technical Adviser'],
        ]);

        $training = fn (string $title, string $from, string $to, int $hours, string $type, string $by) => [
            'title' => $title, 'date_from' => $from, 'date_to' => $to, 'number_of_hours' => $hours, 'type_of_ld' => $type, 'conducted_by' => $by,
        ];
        $this->replaceRows(PdsTraining::class, $id, [
            $training('Executive Leadership Program', '2025-03-10', '2025-03-14', 40, 'Managerial', 'Development Academy of the Philippines'),
            $training('Strategic Performance Management System (SPMS)', '2024-07-08', '2024-07-10', 24, 'Supervisory', 'Civil Service Commission Region V'),
            $training('Climate-Resilient Agriculture', '2023-05-15', '2023-05-19', 40, 'Technical', 'Agricultural Training Institute'),
            $training('Data Privacy Act Orientation', '2022-09-21', '2022-09-21', 8, 'Etc.', 'National Privacy Commission'),
            $training('Gender and Development Planning', '2021-11-09', '2021-11-10', 16, 'Technical', 'DA RFO 5'),
        ]);

        PdsOtherInfo::updateOrCreate(['user_id' => $id], [
            'special_skills' => ['Project management', 'Public speaking', 'Data analysis', 'Organic farming'],
            'non_academic_distinctions' => ['Outstanding Public Servant, 2023 (sample)', 'Best Research Team Leader, 2021 (sample)'],
            'organization_memberships' => ['Philippine Society of Agriculturists', 'Crop Science Society of the Philippines'],
        ]);

        $answers = array_fill_keys(['q34_a', 'q34_b', 'q35_a', 'q35_b', 'q36', 'q37', 'q38_a', 'q38_b', 'q39', 'q40_a', 'q40_b', 'q40_c'], false);
        PdsQuestion::updateOrCreate(['user_id' => $id], $answers);

        $this->replaceRows(PdsReference::class, $id, [
            ['name' => 'Dr. Elena M. Ramos', 'address' => 'Pili, Camarines Sur', 'telephone' => '09170000001'],
            ['name' => 'Engr. Jose P. Dela Cruz', 'address' => 'Naga City', 'telephone' => '09170000002'],
            ['name' => 'Atty. Carmen L. Bautista', 'address' => 'Legazpi City', 'telephone' => '09170000003'],
        ]);

        // The signature picture already on the account (if any) is kept.
        PdsGovernmentId::updateOrCreate(['user_id' => $id], [
            'id_type' => 'UMID', 'id_number' => '0000-1234567-8', 'date_of_issuance' => '2019-02-11',
            'place_of_issuance' => 'SSS Naga Branch', 'date_accomplished' => '2026-11-27', 'passport_photo' => $passport,
        ]);
    }

    /** @return array<string, string> */
    private function school(string $level, string $name, string $course, string $from, string $to, string $honors): array
    {
        return [
            'level' => $level, 'school_name' => $name, 'course' => $course, 'period_from' => $from, 'period_to' => $to,
            'highest_level' => 'Graduated', 'year_graduated' => $to, 'honors_received' => $honors,
        ];
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function replaceRows(string $model, int $userId, array $rows, bool $ordered = true): void
    {
        $model::where('user_id', $userId)->delete();

        foreach ($rows as $order => $row) {
            $model::create(['user_id' => $userId] + $row + ($ordered ? ['sort_order' => $order] : []));
        }
    }

    /** The earlier appointments that match the work experience; the account's own later records are kept. */
    private function serviceRecords(User $user): void
    {
        foreach ([
            ['2001-06-04', '2004-12-31', 'Agriculturist I', 162000],
            ['2005-01-03', '2011-12-31', 'Agriculturist II', 252000],
            ['2012-01-02', '2016-12-31', 'Supervising Agriculturist', 384000],
            ['2017-01-02', '2020-09-30', 'Chief Agriculturist', 456000],
        ] as [$from, $to, $designation, $salary]) {
            if (! ServiceRecord::where('user_id', $user->id)->whereDate('date_from', $from)->exists()) {
                ServiceRecord::create([
                    'user_id' => $user->id, 'date_from' => $from, 'date_to' => $to, 'designation' => $designation,
                    'employment_status' => 'Permanent', 'salary' => $salary, 'branch' => 'National',
                    'station_place_of_assignment' => 'DA Regional Field Office 5',
                ]);
            }
        }
    }

    /** Fixed-date holidays repeat yearly; the movable ones are for 2026. HR should check them against the proclamation. */
    private function holidays(): void
    {
        foreach ([
            ["New Year's Day", 'regular', 1, 1], ['Araw ng Kagitingan', 'regular', 4, 9], ['Labor Day', 'regular', 5, 1],
            ['Independence Day', 'regular', 6, 12], ['Bonifacio Day', 'regular', 11, 30], ['Christmas Day', 'regular', 12, 25],
            ['Rizal Day', 'regular', 12, 30], ['Ninoy Aquino Day', 'special', 8, 21], ["All Saints' Day", 'special', 11, 1],
            ['Feast of the Immaculate Conception', 'special', 12, 8], ['Last Day of the Year', 'special', 12, 31],
        ] as [$name, $type, $month, $day]) {
            Holiday::firstOrCreate(['name' => $name], ['type' => $type, 'is_recurring' => true, 'month' => $month, 'day' => $day]);
        }

        foreach ([
            ['Chinese New Year', 'special', '2026-02-17'], ['Maundy Thursday', 'regular', '2026-04-02'],
            ['Good Friday', 'regular', '2026-04-03'], ['National Heroes Day', 'regular', '2026-08-31'],
        ] as [$name, $type, $date]) {
            Holiday::firstOrCreate(['name' => $name], ['type' => $type, 'is_recurring' => false, 'date' => $date]);
        }
    }

    /** Approved leave for the calendar and the history, and some still pending for HR to act on during the presentation. */
    private function leave(User $admin): void
    {
        $service = app(LeaveService::class);
        $types = LeaveType::pluck('id', 'code');

        // [employee number, leave code, from, to, approve?, detail type, detail text]
        foreach ([
            [1, 'VL', '2026-10-12', '2026-10-13', true, 'within_ph', null],
            [1, 'WL', '2026-10-27', '2026-10-27', true, null, null],
            [1, 'VL', '2026-12-14', '2026-12-16', false, 'within_ph', null],
            [2, 'VL', '2026-12-01', '2026-12-03', true, 'within_ph', null],
            [3, 'SL', '2026-11-25', '2026-11-26', true, 'out_patient', 'Flu (sample)'],
            [4, 'SL', '2026-11-26', '2026-11-27', false, 'out_patient', 'Medical check-up (sample)'],
            [5, 'WL', '2026-12-17', '2026-12-17', false, null, null],
            [6, 'VL', '2026-11-23', '2026-11-25', true, 'within_ph', null],
            [7, 'VL', '2026-12-21', '2026-12-23', false, 'within_ph', null],
        ] as [$number, $code, $from, $to, $approve, $detail, $text]) {
            $user = User::where('email', "permanent{$number}@hris.com")->first();
            if (! $user || LeaveRequest::where('user_id', $user->id)->whereDate('start_date', $from)->exists()) {
                continue;
            }
            $service->seedCreditsForUser($user, 2026);

            $request = $code === 'WL'
                ? $service->submitRequest($user, ['leave_type_id' => $types[$code], 'start_date' => $from, 'end_date' => $to, 'reason' => 'Personal wellness (sample)'])
                : $service->submitCscApplication($user, [
                    'leave_type_id' => $types[$code], 'start_date' => $from, 'end_date' => $to,
                    'commutation_requested' => false, 'detail_type' => $detail, 'detail_text' => $text,
                ]);

            if ($approve) {
                // A fresh copy, as the web page does: submitting leaves only part of the leave type loaded on the record,
                // and approving that copy would not move the leave credits.
                $request = $request->fresh();
                $service->approveRequest($request, $admin, 'Approved (sample)', $request->isCscForm() ? array_merge($service->certificationFor($request), [
                    'recommendation' => 'for_approval', 'approved_days_with_pay' => $request->days_requested, 'approved_days_without_pay' => 0,
                ]) : []);
            }
        }
    }

    private function announcements(User $admin): void
    {
        foreach ([
            'General Assembly on 4 December (Sample)' => 'All personnel are invited to the year-end general assembly at the regional training hall, 8:00 AM.',
            'Submission of 2026 SALN (Sample)' => 'Kindly prepare your Statement of Assets, Liabilities and Net Worth for submission to the HR office.',
            'Flu Vaccination Schedule (Sample)' => 'Free flu vaccination for employees on 9 and 10 December at the clinic.',
        ] as $title => $text) {
            if (Announcement::where('title', $title)->exists()) {
                continue;
            }

            $announcement = Announcement::create([
                'title' => $title, 'body' => null, 'date' => now(config('memos.timezone'))->toDateString(), 'tag' => 'General',
                'created_by' => $admin->id, 'attachments' => [AnnouncementFiles::store($this->samplePdf($title, $text))],
                'auto_delete' => false,
            ]);
            RecordEvent::record($announcement, 'created', ['title' => $title], $admin);

            // The bell only (no email).
            $bell = new AnnouncementNotification(
                announcementId: $announcement->id, title: $title, body: null,
                date: now()->format('M d, Y'), tag: 'General', tagColor: Announcement::tagColor('General'),
            );
            User::where('is_approved', true)->whereNotNull('email_verified_at')->where('id', '!=', $admin->id)->get()
                ->each(fn (User $recipient) => $recipient->notify($bell));
        }
    }

    private function memos(User $admin): void
    {
        $service = app(MemoService::class);

        foreach ([
            'Sample Memo - Year-End Performance Review Schedule' => true,
            'Sample Memo - Wearing of Office Uniform' => true,
            'Sample Memo - Holiday Work Arrangement' => true,
            'Sample Memo - Records Inventory (draft)' => false,
        ] as $subject => $publish) {
            if (Memo::where('subject', $subject)->exists()) {
                continue;
            }

            $memo = $service->saveDraft($this->samplePdf($subject, 'This is a sample memorandum used to show how memos work in the system.'), $admin);
            if ($publish) {
                $service->publish($memo, $admin);
            }
        }
    }

    /** Two verified sign-ups waiting for HR, so approval can be shown. Their addresses are reserved example addresses. */
    private function pendingSignUps(): void
    {
        foreach ([['Ramon', 'Garcia', 'Agriculturist I', 'Male'], ['Liza', 'Mendoza', 'Administrative Aide IV', 'Female']] as $n => [$first, $last, $position, $sex]) {
            $email = 'pending.demo'.($n + 1).'@example.com';
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $user = User::create(['name' => "{$first} {$last}", 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'password' => Hash::make('password'), 'is_approved' => false]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('employee');
            $user->employeeProfile()->create(['employment_type' => 'permanent', 'position' => $position, 'salary_grade' => $n === 0 ? 11 : 4, 'division' => 'Research Division', 'section' => 'Organic R4D Center', 'place_assign' => 'Department of Agriculture Regional Field Office 5']);
            PdsPersonalInfo::create(['user_id' => $user->id, 'sex' => $sex, 'date_of_birth' => '1996-01-15', 'mobile_number' => '0917000010'.$n]);
        }
    }

    /** A one-page PDF clearly marked as a sample, wrapped like an uploaded file. */
    private function samplePdf(string $title, string $text): UploadedFile
    {
        $html = '<div style="font-family: DejaVu Sans, sans-serif">'
            .'<p style="color:#b91c1c;font-weight:bold;border:2px solid #b91c1c;padding:8px;text-align:center">SAMPLE DOCUMENT &mdash; FOR SYSTEM PRESENTATION ONLY</p>'
            .'<h3 style="text-align:center">Department of Agriculture &mdash; Regional Field Office 5</h3>'
            .'<h2>'.e($title).'</h2><p>'.e($text).'</p></div>';

        $path = tempnam(sys_get_temp_dir(), 'demo');
        file_put_contents($path, Pdf::loadHTML($html)->output());

        return new UploadedFile($path, "{$title}.pdf", 'application/pdf', null, true);
    }

    /** A plain silhouette marked SAMPLE: never a real person's photo. */
    private function placeholderPhoto(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 232, 242, 232));
        $figure = imagecolorallocate($image, 110, 140, 115);
        imagefilledellipse($image, intdiv($width, 2), (int) ($height * 0.38), (int) ($width * 0.42), (int) ($width * 0.42), $figure);
        imagefilledellipse($image, intdiv($width, 2), $height, (int) ($width * 0.82), (int) ($height * 0.72), $figure);

        $label = imagecreatetruecolor(60, 16);
        imagefill($label, 0, 0, imagecolorallocate($label, 20, 90, 50));
        imagestring($label, 5, 4, 0, 'SAMPLE', imagecolorallocate($label, 255, 255, 255));
        imagecopyresized($image, $label, intdiv($width, 2) - 90, (int) ($height * 0.80), 0, 0, 180, 48, 60, 16);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
