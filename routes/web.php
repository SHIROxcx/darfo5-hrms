<?php

use App\Http\Controllers\Admin\AnnouncementHistoryController;
use App\Http\Controllers\Admin\ApplicantController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\ChatSettingsController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\IdRequestController as AdminIdRequestController;
use App\Http\Controllers\Admin\JobPostingController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\MemoController as AdminMemoController;
use App\Http\Controllers\Admin\RecruitmentController;
use App\Http\Controllers\Admin\ReferenceData\BachelorsDegreeController;
use App\Http\Controllers\Admin\ReferenceData\DivisionController;
use App\Http\Controllers\Admin\ReferenceData\EligibilityController;
use App\Http\Controllers\Admin\ReferenceData\GraduateProgramController;
use App\Http\Controllers\Admin\ReferenceData\HolidayController;
use App\Http\Controllers\Admin\ReferenceData\PositionController;
use App\Http\Controllers\Admin\ReferenceData\SectionController;
use App\Http\Controllers\Admin\ServiceRecordBulkPdfController;
use App\Http\Controllers\Admin\ServiceRecordController;
use App\Http\Controllers\Admin\ServiceRecordImportController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Applicant\ApplicationController as ApplicantApplicationController;
use App\Http\Controllers\Applicant\DocumentController as ApplicantDocumentController;
use App\Http\Controllers\Applicant\JobController as ApplicantJobController;
use App\Http\Controllers\ArtaIdController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IdRequestController;
use App\Http\Controllers\LeaveApplicationController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\MemoFileController;
use App\Http\Controllers\NewHireFileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PdsController;
use App\Http\Controllers\PdsFileController;
use App\Http\Controllers\PdsImportController;
use App\Http\Controllers\PdsPdfController;
use App\Http\Controllers\ProfileSummaryController;
use App\Http\Controllers\PublicEmployeeController;
use App\Http\Controllers\PublicJobController;
use App\Http\Controllers\ServiceRecordPdfController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\WesController;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

// Public on purpose: the security-code picture is needed on the login and sign-up pages, before anyone is logged in.
// Every request issues a new answer, so it is limited to 120 a minute per address (which also limits guessing). It is
// per address and the office may share one, so the number leaves room for many people opening the login page at once.
Route::get('/captcha', CaptchaController::class)->middleware('throttle:120,1')->name('captcha');

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

// Old address of the applicant sign-up: there is one sign-up page now (/register), opened on "New applicant".
Route::redirect('/apply', '/register?type=new')->middleware('guest')->name('apply');

// Job openings for people with no account: no login on purpose (the link is given out publicly); it shows only open
// jobs and only what the advertisement says. 120 a minute per address, like the other public pages. Apply is the only
// part behind the login: a guest is sent to sign in and comes back to it (the login page remembers the address).
Route::get('/jobs', [PublicJobController::class, 'index'])->middleware('throttle:120,1')->name('public.jobs.index');
Route::get('/jobs/{jobPosting}', [PublicJobController::class, 'show'])->middleware('throttle:120,1')->name('public.jobs.show');
Route::get('/jobs/{jobPosting}/apply', [PublicJobController::class, 'apply'])->middleware(['auth', 'verified'])->name('public.jobs.apply');

// Employee QR details display
Route::get('/employee/{employeeNumber}', [PublicEmployeeController::class, 'show'])
    ->where('employeeNumber', '.*') // an employee number may contain a slash
    ->middleware('throttle:30,1')
    ->name('public.employee.show');

// Pending approval page — accessible without auth
Route::get('/pending-approval', function () {
    return inertia('auth/pending-approval');
})->name('pending.approval');

// Only superadmin can access
Route::middleware(['auth', 'verified', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/users', [SuperAdminUserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/role', [SuperAdminUserController::class, 'assignRole'])->name('users.role');
        Route::post('/users/{user}/toggle-approval', [SuperAdminUserController::class, 'toggleApproval'])->name('users.toggle-approval');
        Route::delete('/users/{user}', [SuperAdminUserController::class, 'destroy'])->name('users.destroy');
    });

// Only HR staff can access
Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{user}/view', [EmployeeController::class, 'show'])->name('employees.show');
        Route::post('/employees/{user}/approve', [EmployeeController::class, 'approve'])->name('employees.approve');
        Route::post('/employees/{user}/toggle-approval', [EmployeeController::class, 'toggleApproval'])->name('employees.toggle-approval');
        Route::post('/employees/{user}/toggle-active', [EmployeeController::class, 'toggleActive'])->name('employees.toggle-active');
        Route::delete('/employees/{user}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        Route::get('/employees/{user}/profile', [EmployeeController::class, 'show'])->name('employees.profile');

        // Recruitment overview: numbers about applicants and job postings
        Route::get('/recruitment', [RecruitmentController::class, 'index'])->name('recruitment.index');

        // People who signed up to apply for a position (role applicant)
        Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/applicants/{applicant}', [ApplicantController::class, 'show'])->name('applicants.show');
        Route::get('/applicants/{applicant}/documents/{document}', [ApplicantController::class, 'document'])->name('applicants.documents.show');
        Route::get('/applicants/{applicant}/pds', [ApplicantController::class, 'pds'])->middleware('throttle:20,1')->name('applicants.pds');
        Route::get('/applicants/{applicant}/summary', [ApplicantController::class, 'summary'])->middleware('throttle:20,1')->name('applicants.summary');
        Route::post('/applicants/{applicant}/hire', [ApplicantController::class, 'hire'])->name('applicants.hire');

        // Job openings: HR posts them, applicants apply, HR moves each application along
        Route::get('/jobs', [JobPostingController::class, 'index'])->name('jobs.index');
        Route::post('/jobs', [JobPostingController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{jobPosting}', [JobPostingController::class, 'show'])->name('jobs.show');
        Route::put('/jobs/{jobPosting}', [JobPostingController::class, 'update'])->name('jobs.update');
        Route::delete('/jobs/{jobPosting}', [JobPostingController::class, 'destroy'])->name('jobs.destroy');
        Route::put('/jobs/{jobPosting}/applications/{application}', [JobPostingController::class, 'updateApplication'])->name('jobs.applications.update');

        // ID requests: HR checks each one, prints the ID and records where it is
        Route::get('/id-requests', [AdminIdRequestController::class, 'index'])->name('id-requests.index');
        Route::put('/id-requests/{idRequest}', [AdminIdRequestController::class, 'update'])->name('id-requests.update');
    });

// Applicants only: their own application details, trainings and certificates, and the open job postings
Route::middleware(['auth', 'verified', 'role:applicant'])
    ->prefix('applicant')
    ->name('applicant.')
    ->group(function () {
        Route::get('/application', [ApplicantApplicationController::class, 'edit'])->name('application.edit');
        Route::put('/application', [ApplicantApplicationController::class, 'update'])->name('application.update');
        Route::post('/documents', [ApplicantDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}', [ApplicantDocumentController::class, 'show'])->name('documents.show');
        Route::delete('/documents/{document}', [ApplicantDocumentController::class, 'destroy'])->name('documents.destroy');

        // Open job postings and applying to them
        Route::get('/jobs', [ApplicantJobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{jobPosting}', [ApplicantJobController::class, 'show'])->name('jobs.show');
        Route::post('/jobs/{jobPosting}/apply', [ApplicantJobController::class, 'apply'])->name('jobs.apply');
        Route::delete('/jobs/{jobPosting}/apply', [ApplicantJobController::class, 'withdraw'])->name('jobs.withdraw');
    });

// ARTA ID — admin and superadmin, because a superadmin can open any profile and press "Generate ARTA ID".
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/arta-id/preview/{userToken}', [ArtaIdController::class, 'preview'])->name('arta-id.preview');
        Route::get('/arta-id/download/{userToken}', [ArtaIdController::class, 'download'])->name('arta-id.download');
    });

// Leave management — HR admin and superadmin (both receive leave
// submission notifications, so both must be able to open what they link to).
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/leave', [AdminLeaveController::class, 'index'])->name('leave.index');
        Route::get('/leave/pending', [AdminLeaveController::class, 'pending'])->name('leave.pending');
        Route::get('/leave/{leaveRequest}', [AdminLeaveController::class, 'show'])->name('leave.show');
        Route::get('/leave/{leaveRequest}/review', [AdminLeaveController::class, 'review'])->name('leave.review');
        Route::get('/leave/{leaveRequest}/pdf', [AdminLeaveController::class, 'pdf'])->name('leave.pdf');
        Route::post('/leave/{leaveRequest}/approve', [AdminLeaveController::class, 'approve'])->name('leave.approve');
        Route::post('/leave/{leaveRequest}/deny', [AdminLeaveController::class, 'deny'])->name('leave.deny');
    });

// Chat with employees — HR admin and superadmin share one inbox (every employee has one chat with HR).
// Each message is one request, so a person can send at most 30 a minute.
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/messages', [AdminChatController::class, 'index'])->name('chat.index');
        Route::get('/messages/{employee}', [AdminChatController::class, 'show'])->name('chat.show');
        Route::post('/messages/{employee}', [AdminChatController::class, 'store'])->middleware('throttle:30,1')->name('chat.store');
    });

// Settings > Chat Email Alerts — the switch for emailing employees about unread HR messages.
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin/settings')
    ->name('admin.settings.')
    ->group(function () {
        Route::get('/chat', [ChatSettingsController::class, 'edit'])->name('chat.edit');
        Route::put('/chat', [ChatSettingsController::class, 'update'])->name('chat.update');
    });

// Chat with HR — employees and applicants (RestrictApplicants lists chat.* so an applicant gets through).
Route::middleware(['auth', 'verified', 'role:employee|applicant'])->group(function () {
    Route::get('/messages', [ChatController::class, 'show'])->name('chat.show');
    // 10 a minute and 200 a day (own counter, the third value): anyone can open an applicant account, so one account must not flood HR's inbox.
    Route::post('/messages', [ChatController::class, 'store'])->middleware(['throttle:10,1', 'throttle:200,1440,chat-day'])->name('chat.store');
});

// Reference Data management — HR admin and superadmin
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin/reference-data')
    ->name('admin.reference-data.')
    ->group(function () {
        Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
        Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
        Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
        Route::delete('/divisions/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');

        Route::post('/divisions/{division}/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::patch('/sections/{section}/move', [SectionController::class, 'move'])->name('sections.move');
        Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');

        Route::get('/positions', [PositionController::class, 'index'])->name('positions.index');
        Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
        Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update');
        Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');

        Route::get('/eligibilities', [EligibilityController::class, 'index'])->name('eligibilities.index');
        Route::post('/eligibilities', [EligibilityController::class, 'store'])->name('eligibilities.store');
        Route::put('/eligibilities/{eligibility}', [EligibilityController::class, 'update'])->name('eligibilities.update');
        Route::delete('/eligibilities/{eligibility}', [EligibilityController::class, 'destroy'])->name('eligibilities.destroy');

        Route::get('/graduate-programs', [GraduateProgramController::class, 'index'])->name('graduate-programs.index');
        Route::post('/graduate-programs', [GraduateProgramController::class, 'store'])->name('graduate-programs.store');
        Route::put('/graduate-programs/{graduateProgram}', [GraduateProgramController::class, 'update'])->name('graduate-programs.update');
        Route::delete('/graduate-programs/{graduateProgram}', [GraduateProgramController::class, 'destroy'])->name('graduate-programs.destroy');

        Route::get('/bachelors-degrees', [BachelorsDegreeController::class, 'index'])->name('bachelors-degrees.index');
        Route::post('/bachelors-degrees', [BachelorsDegreeController::class, 'store'])->name('bachelors-degrees.store');
        Route::put('/bachelors-degrees/{bachelorsDegree}', [BachelorsDegreeController::class, 'update'])->name('bachelors-degrees.update');
        Route::delete('/bachelors-degrees/{bachelorsDegree}', [BachelorsDegreeController::class, 'destroy'])->name('bachelors-degrees.destroy');

        Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
        Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
        Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
        Route::post('/holidays/{holiday}/exceptions', [HolidayController::class, 'storeException'])->name('holidays.exceptions.store');
        Route::delete('/holidays/{holiday}/exceptions/{year}', [HolidayController::class, 'destroyException'])->name('holidays.exceptions.destroy');
        Route::post('/holidays/prefill', [HolidayController::class, 'prefill'])->name('holidays.prefill');
    });

// Service Records — HR admin and superadmin
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/employees/{user}/service-records', [ServiceRecordController::class, 'store'])->name('service-records.store');
        Route::put('/service-records/{serviceRecord}', [ServiceRecordController::class, 'update'])->name('service-records.update');
        Route::delete('/service-records/{serviceRecord}', [ServiceRecordController::class, 'destroy'])->name('service-records.destroy');

        Route::get('/service-records/import/template', [ServiceRecordImportController::class, 'template'])->name('service-records.import.template');
        Route::post('/service-records/import/preview', [ServiceRecordImportController::class, 'preview'])->name('service-records.import.preview');
        Route::post('/service-records/import/commit', [ServiceRecordImportController::class, 'commit'])->name('service-records.import.commit');

        Route::post('/service-records/pdf/bulk', [ServiceRecordBulkPdfController::class, 'bulk'])->name('service-records.pdf.bulk');
    });

// Announcement history and memos — HR admin and superadmin.
// Fixed paths such as /admin/memos/create must stay above any /admin/memos/{memo} route added to this group.
Route::middleware(['auth', 'verified', 'role:admin|superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/announcements/history', [AnnouncementHistoryController::class, 'index'])->name('announcements.history');
        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');

        // Memos. Fixed paths (create here) stay above any /memos/{memo} route.
        Route::get('/memos', [AdminMemoController::class, 'index'])->name('memos.index');
        Route::get('/memos/create', [AdminMemoController::class, 'create'])->name('memos.create');
        Route::post('/memos', [AdminMemoController::class, 'store'])->name('memos.store');
        Route::get('/memos/{memo}/edit', [AdminMemoController::class, 'edit'])->name('memos.edit');
        Route::put('/memos/{memo}', [AdminMemoController::class, 'update'])->name('memos.update');
        Route::delete('/memos/{memo}', [AdminMemoController::class, 'destroy'])->name('memos.destroy');
        Route::post('/memos/{memo}/publish', [AdminMemoController::class, 'publish'])->name('memos.publish');
        Route::post('/memos/{memo}/withdraw', [AdminMemoController::class, 'withdraw'])->name('memos.withdraw');
        Route::post('/memos/{memo}/restore', [AdminMemoController::class, 'restore'])->name('memos.restore');
        // HR can open the file of any memo (a draft's, a withdrawn memo's); the same controller serves employees.
        Route::get('/memos/{memo}/file', [MemoFileController::class, 'show'])->name('memos.file');
        // The memo's own page. After every fixed path above (create), which would otherwise be read as a memo id.
        Route::get('/memos/{memo}', [AdminMemoController::class, 'show'])->name('memos.show');
    });

// Authenticated Routes for verified users
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile page
    Route::get('/profile', [UserProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/{id}', [UserProfileController::class, 'show'])->name('profile.show.user');
    Route::post('/profile/photo', [UserProfileController::class, 'uploadPhoto'])->name('profile.photo');

    // Scanned requirements of a new hire (hired from the applicants): the owner uploads; the owner and HR open; the owner removes.
    Route::post('/new-hire-files/{requirement}', [NewHireFileController::class, 'store'])->middleware('throttle:60,1')->name('new-hire-files.store');
    Route::get('/new-hire-files/{newHireFile}', [NewHireFileController::class, 'show'])->name('new-hire-files.show');
    Route::delete('/new-hire-files/{newHireFile}', [NewHireFileController::class, 'destroy'])->name('new-hire-files.destroy');
    Route::post('/profile/personal', [UserProfileController::class, 'updatePersonal'])->name('profile.personal');
    Route::post('/profile/{id}/personal', [UserProfileController::class, 'updatePersonalFor'])->name('profile.personal.for');
    Route::post('/profile/{id}/company', [UserProfileController::class, 'updateCompany'])->name('profile.company');
    Route::post('/profile/{userId}/degree', [UserProfileController::class, 'storeDegree'])->name('profile.degree.store');
    Route::post('/profile/degree/{id}', [UserProfileController::class, 'updateDegree'])->name('profile.degree.update');
    Route::post('/profile/{userId}/program', [UserProfileController::class, 'storeGraduateStudy'])->name('profile.program.store');
    Route::post('/profile/program/{id}', [UserProfileController::class, 'updateGraduateStudy'])->name('profile.program.update');
    Route::post('/profile/{userId}/eligibility', [UserProfileController::class, 'storeEligibility'])->name('profile.eligibility.store');
    Route::post('/profile/eligibility/{id}', [UserProfileController::class, 'updateEligibility'])->name('profile.eligibility.update');

    // My ID: a person checks their own card and asks HR to print it
    Route::get('/my-id', [IdRequestController::class, 'index'])->name('id-requests.my');
    Route::post('/my-id', [IdRequestController::class, 'store'])->name('id-requests.store');
    Route::get('/my-id/preview', [IdRequestController::class, 'preview'])->name('id-requests.preview');

    // Notification Routes
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Announcement Routes
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    if (app()->environment('local')) {
        Route::get('/pds/html-preview/{userId?}', [PdsPdfController::class, 'htmlPreview'])
            ->middleware(['auth'])->name('pds.html-preview');

        Route::get('/profile-summary/html-preview/{userId?}', [ProfileSummaryController::class, 'htmlPreview'])
            ->middleware(['auth'])->name('profile-summary.html-preview');

        Route::get('/service-records/html-preview/{userId?}', function (?int $userId = null) {
            $authUser = Auth::user();
            $targetId = $userId ?? $authUser->id;

            // Local computers can hold real records too: only the owner or HR.
            abort_unless($targetId === $authUser->id || $authUser->hasAnyRole(['admin', 'superadmin']), 403);

            $user = \App\Models\User::findOrFail($targetId);

            // Reuses the exact same HTML the PDF generator renders — so the
            // browser displays it directly. Reload the tab to see any change.
            return app(\App\Services\ServiceRecordPdfService::class)->buildHtml($user, preview: true);
        })->middleware(['auth'])->name('service-records.html-preview');

        Route::get('/leave/html-preview/{leaveRequest}', function (\App\Models\LeaveRequest $leaveRequest) {
            abort_unless(
                $leaveRequest->user_id === Auth::id() || Auth::user()->hasAnyRole(['admin', 'superadmin']),
                403
            );

            // The exact HTML the CSC Form 6 PDF renders. Reload the tab to see any change.
            return app(\App\Services\LeaveApplicationPdfService::class)->buildHtml($leaveRequest, screen: true);
        })->middleware(['auth'])->name('leave.html-preview');
    }

    // PDS Routes
    // Each PDF costs a headless browser several seconds, so the throttle:20,1 routes below share 20 a minute per person.
    Route::get('/pds/preview/{userToken?}', [PdsPdfController::class, 'preview'])->middleware('throttle:20,1')->name('pds.preview');
    Route::get('/pds/download/{userToken?}', [PdsPdfController::class, 'download'])->middleware('throttle:20,1')->name('pds.download');
    Route::get('/pds', [PdsController::class, 'index'])->name('pds.index');
    // Must stay above /pds/{userId}, which would otherwise take "file" as a user id.
    Route::get('/pds/file', [PdsFileController::class, 'show'])->name('pds.file');
    Route::get('/pds/{userId}', [PdsController::class, 'show'])->name('pds.show');
    Route::post('/pds/save/{section}', [PdsController::class, 'saveSection'])->name('pds.save');
    // Reads a filled Excel PDS and returns it as a draft; nothing is saved here.
    Route::post('/pds/import', [PdsImportController::class, 'store'])->middleware('throttle:10,1')->name('pds.import');

    // PDS Work Experience Sheet Section
    Route::get('/pds/wes/preview/{userToken?}', [WesController::class, 'preview'])->middleware('throttle:20,1')->name('pds.wes.preview');
    Route::get('/pds/wes/download/{userToken?}', [WesController::class, 'download'])->middleware('throttle:20,1')->name('pds.wes.download');

    // One-page "Personal & Professional Profile" infographic (owner, HR, superadmin), drawn like the PDS PDF
    Route::get('/profile-summary/preview/{userToken?}', [ProfileSummaryController::class, 'preview'])->middleware('throttle:20,1')->name('profile-summary.preview');
    Route::get('/profile-summary/download/{userToken?}', [ProfileSummaryController::class, 'download'])->middleware('throttle:20,1')->name('profile-summary.download');

    // Service Record PDF (AFD-HRMS-012-0)
    Route::get('/service-records/pdf/preview/{userToken?}', [ServiceRecordPdfController::class, 'preview'])->middleware('throttle:20,1')->name('service-records.pdf.preview');
    Route::get('/service-records/pdf/download/{userToken?}', [ServiceRecordPdfController::class, 'download'])->middleware('throttle:20,1')->name('service-records.pdf.download');

    // Location Routes
    Route::prefix('api/locations')->group(function () {
        Route::get('/provinces', [LocationController::class, 'provinces']);
        Route::get('/cities/{provinceId}', [LocationController::class, 'cities']);
        Route::get('/barangays/{cityId}', [LocationController::class, 'barangays']);
    });

    Route::get('/api/eligibilities', function () {
        return response()->json(
            \DB::table('eligibilities')->orderBy('title')->get(['id', 'title', 'abbreviation'])
        );

    });
    // Leave Routes
    Route::get('/my-leave', [LeaveController::class, 'index'])->name('leave.my');
    Route::post('/my-leave', [LeaveController::class, 'store'])->name('leave.store');
    Route::put('/my-leave/{leaveRequest}', [LeaveController::class, 'update'])->name('leave.update');
    Route::post('/my-leave/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->name('leave.cancel');

    // CSC Form 6 (Application for Leave) — Permanent employees only,
    // enforced in LeaveApplicationController / StoreLeaveApplicationRequest.
    Route::get('/my-leave/apply', [LeaveApplicationController::class, 'create'])->name('leave.apply');
    Route::post('/my-leave/apply/preview', [LeaveApplicationController::class, 'preview'])->middleware('throttle:20,1')->name('leave.apply.preview');
    Route::post('/my-leave/apply', [LeaveApplicationController::class, 'store'])->name('leave.apply.store');
    Route::get('/my-leave/{leaveRequest}/edit', [LeaveApplicationController::class, 'edit'])->name('leave.apply.edit');
    Route::put('/my-leave/{leaveRequest}/apply', [LeaveApplicationController::class, 'update'])->name('leave.apply.update');
    Route::get('/my-leave/{leaveRequest}/pdf', [LeaveApplicationController::class, 'pdf'])->name('leave.pdf');

    // Memos: read-only for employees (published memos only). The controllers check the account, and Memo::visibleTo the memo.
    Route::get('/memos', [MemoController::class, 'index'])->name('memos.index');
    Route::get('/memos/{memo}', [MemoController::class, 'show'])->name('memos.show');
    Route::get('/memos/{memo}/file', [MemoFileController::class, 'show'])->name('memos.file');

});

// Email Verification (OTP-based)
Route::get('/email/verify', function () {
    $user = auth()->user();

    return inertia('auth/verify-email', [
        'email' => $user?->email,
        'first_name' => $user?->first_name,
    ]);
})->middleware('auth')->name('verification.notice');

// The "Verify my email" button in the code email. `signed` refuses a changed or expired address.
Route::get('/email/verify/{id}/{hash}', function (Request $request, string $id, string $hash) {
    $user = User::findOrFail($id);

    if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
        abort(403, 'Invalid verification link.');
    }

    $user->confirmEmail();

    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return $user->is_approved
        ? redirect()->route('login')->with('status', 'Your email is verified. You can log in.')
        : redirect('/pending-approval');
})->middleware(['signed', 'throttle:20,1'])->name('verification.verify');

// OTP Routes
Route::post('/otp/send', [OtpController::class, 'send'])->middleware('auth');
Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('auth');

// Idle-timeout warning: the page pings keep-alive while the person is active and calls idle-logout when they are not.
// Signed-in only; no ids and no data in either.
Route::middleware('auth')->group(function () {
    Route::post('/session/keep-alive', [SessionController::class, 'keepAlive'])->name('session.keep-alive');
    Route::post('/session/idle-logout', [SessionController::class, 'idleLogout'])->name('session.idle-logout');
});

// Data Routes (public on purpose: the sign-up form reads them). 240 a minute per visitor address on their own counter, two calls per page load.
Route::get('/divisions', fn () => Division::with('sections')->get())->middleware('throttle:240,1,lists');
Route::get('/positions', fn () => \App\Models\Position::orderBy('title')->get(['id', 'title', 'salary_grade']))->middleware('throttle:240,1,lists');

require __DIR__.'/settings.php';
