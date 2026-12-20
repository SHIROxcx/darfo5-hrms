<?php

use App\Models\ApplicantProfile;
use App\Models\EmployeeProfile;
use App\Models\PdsEducation;
use App\Models\PdsOtherInfo;
use App\Models\PdsPersonalInfo;
use App\Models\PdsTraining;
use App\Models\PdsWorkExperience;
use App\Services\ProfileSummaryPdfService;

// The one-page "Personal & Professional Profile" PDF. No headless Chrome in tests: HTTP checks mock the service,
// layout checks read the HTML the service builds.

function mockSummaryService(): void
{
    test()->mock(ProfileSummaryPdfService::class, function ($mock) {
        $mock->shouldReceive('buildPdf')->andReturn('%PDF-1.4 fake');
        $mock->shouldReceive('filenameFor')->andReturn('Profile_Summary_TEST.pdf');
    });
}

function summaryHtml($user, bool $preview = false): string
{
    return app(ProfileSummaryPdfService::class)->buildHtml($user, $preview);
}

it('gives the owner and HR the summary as a PDF, and turns everyone else away', function () {
    mockSummaryService();
    $owner = pdsUser();

    foreach ([$owner, pdsUser('admin'), pdsUser('superadmin')] as $viewer) {
        $this->actingAs($viewer)->get(route('profile-summary.preview', $owner->public_token))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($viewer)->get(route('profile-summary.download', $owner->public_token))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="Profile_Summary_TEST.pdf"');
    }

    $this->actingAs(pdsUser())->get(route('profile-summary.preview', $owner->public_token))->assertForbidden();
    $this->actingAs(pdsUser())->get(route('profile-summary.download', $owner->public_token))->assertForbidden();
});

it('sends a guest to the login page', function () {
    $this->get(route('profile-summary.preview'))->assertRedirect(route('login'));
    $this->get(route('profile-summary.download'))->assertRedirect(route('login'));
});

it('lets HR open an applicant summary, and refuses everyone else', function () {
    mockSummaryService();
    $applicant = pdsUser('applicant');
    ApplicantProfile::create(['user_id' => $applicant->id, 'applicant_type' => 'new']);

    $this->get(route('admin.applicants.summary', $applicant))->assertRedirect(route('login'));
    $this->actingAs(pdsUser('admin'))->get(route('admin.applicants.summary', $applicant))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');

    // Only people who signed up as applicants: an employee or an HR account is 404 for HR, 403 for the rest.
    $this->actingAs(pdsUser('admin'))->get(route('admin.applicants.summary', pdsUser()))->assertNotFound();
    $this->actingAs(pdsUser())->get(route('admin.applicants.summary', $applicant))->assertForbidden();
});

it('throttles every summary route to 20 a minute', function (string $name) {
    expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('throttle:20,1');
})->with(['profile-summary.preview', 'profile-summary.download', 'admin.applicants.summary']);

it('prints the name, the headline and the personal details, with the newest job first', function () {
    $user = pdsUser();
    $user->update(['first_name' => 'Maria', 'middle_name' => 'Cruz', 'last_name' => 'Santos']);
    EmployeeProfile::create(['user_id' => $user->id, 'employee_number' => 'E-1', 'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'Planning Division', 'is_active' => true]);
    PdsPersonalInfo::create(['user_id' => $user->id, 'date_of_birth' => now()->subYears(30)->toDateString(), 'sex' => 'Female', 'mobile_number' => '09171234567', 'res_city' => 'Legazpi City']);
    PdsWorkExperience::create(['user_id' => $user->id, 'date_from' => '2015-01-01', 'date_to' => '2018-01-01', 'position_title' => 'Older Job']);
    PdsWorkExperience::create(['user_id' => $user->id, 'date_from' => '2021-01-01', 'is_present' => true, 'position_title' => 'Newest Job']);

    $html = summaryHtml($user);

    expect($html)->toContain('Maria Cruz Santos')
        ->toContain('Agriculturist I')->toContain('Planning Division')
        ->toContain('09171234567')->toContain('Legazpi City')
        ->toContain('2021 – Present')
        ->and(strpos($html, 'Newest Job'))->toBeLessThan(strpos($html, 'Older Job'));
});

it('leaves out N/A, cuts each box to what fits and says how many were left out', function () {
    $user = pdsUser();
    PdsEducation::create(['user_id' => $user->id, 'level' => 'College', 'school_name' => 'Bicol University', 'course' => 'N/A', 'year_graduated' => '2012', 'honors_received' => 'Cum Laude']);
    foreach (range(1, 7) as $i) {
        PdsWorkExperience::create(['user_id' => $user->id, 'date_from' => (2010 + $i).'-01-01', 'position_title' => "Job {$i}"]);
    }
    foreach (range(1, 11) as $i) {
        PdsTraining::create(['user_id' => $user->id, 'title' => "Training {$i}", 'date_from' => '2024-01-01']);
    }
    PdsOtherInfo::create(['user_id' => $user->id, 'special_skills' => ['A', 'B', 'C', 'D', 'E', 'F'], 'non_academic_distinctions' => ['N/A'], 'organization_memberships' => []]);

    $html = summaryHtml($user);

    expect($html)->not->toContain('>N/A<')
        ->toContain('Cum Laude')
        ->toContain('+ 3 earlier jobs in the PDS')   // 7 jobs, 4 shown
        ->toContain('+ 3 more in the PDS')           // 11 trainings, 8 shown
        ->toContain('(+2 more)')                      // 6 skills, 4 shown
        ->and(substr_count($html, 'Training '))->toBe(8)
        ->and(substr_count($html, 'Job '))->toBe(4);
});

it('escapes what people typed', function () {
    $user = pdsUser();
    $user->update(['first_name' => '<script>alert(1)</script>']);

    expect(summaryHtml($user))->not->toContain('<script>alert(1)</script>')->toContain('&lt;script&gt;');
});

it('renders for an applicant who has filled in nothing, and says what they apply as', function () {
    $applicant = pdsUser('applicant');
    ApplicantProfile::create(['user_id' => $applicant->id, 'applicant_type' => 'past_employee', 'present_position' => 'Administrative Aide']);

    $html = summaryHtml($applicant);

    expect($html)->toContain('Past DA employee')->toContain('Administrative Aide')
        ->toContain('No education entered yet.')->toContain('No work experience entered yet.')
        ->toContain('No references entered yet.');
});

it('adds the on-screen page outline only for the local preview', function () {
    $user = pdsUser();

    expect(summaryHtml($user, true))->toContain('box-shadow: 0 0 6mm')
        ->and(summaryHtml($user))->not->toContain('box-shadow: 0 0 6mm');
});
