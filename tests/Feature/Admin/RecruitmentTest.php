<?php

use App\Models\ApplicantPosition;
use App\Models\ApplicantProfile;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PdsEligibility;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use App\Services\PdsPdfService;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// HR's Recruitment overview (the numbers) and the preview of an applicant's PDS.

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
});

function recUser(string $role): User
{
    $user = User::factory()->create(['is_approved' => true, 'email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

/** An applicant, with the PDS answers the numbers are made from (leave them out to leave the PDS unfilled). */
function recApplicant(string $type, array $pds = [], array $profile = []): User
{
    $user = recUser('applicant');
    ApplicantProfile::create(['user_id' => $user->id, 'applicant_type' => $type, ...$profile]);
    PdsPersonalInfo::create(['user_id' => $user->id, 'mobile_number' => '09171234567', ...$pds]);

    return $user;
}

it('keeps guests, employees and applicants out of the overview and the PDS preview', function () {
    $target = recApplicant('new');

    $this->get(route('admin.recruitment.index'))->assertRedirect(route('login'));
    $this->get(route('admin.applicants.pds', $target))->assertRedirect(route('login'));

    foreach (['employee', 'applicant'] as $role) {
        $this->actingAs(recUser($role))->get(route('admin.recruitment.index'))->assertForbidden();
        $this->actingAs(recUser($role))->get(route('admin.applicants.pds', $target))->assertForbidden();
    }
});

it('counts applicants by type, sex, age, eligibility and wanted position, and says who has not filled the PDS in', function () {
    $a = recApplicant('new', ['sex' => 'Female', 'date_of_birth' => now()->subYears(30)->toDateString()]);
    $b = recApplicant('past_employee', ['sex' => 'Male', 'date_of_birth' => now()->subYears(22)->toDateString()], ['employment_status' => 'COS']);
    recApplicant('past_employee', [], ['employment_status' => 'Permanent']);
    recUser('employee'); // an employee is not an applicant

    foreach ([[$a, 'Career Service Professional'], [$b, 'Career Service Professional'], [$b, 'CPA']] as [$user, $name]) {
        PdsEligibility::create(['user_id' => $user->id, 'career_service' => $name]);
    }
    ApplicantPosition::create(['user_id' => $b->id, 'kind' => 'desired', 'position' => 'Agriculturist I', 'sort_order' => 0]);

    $this->actingAs(recUser('admin'))->get(route('admin.recruitment.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Recruitment/Index')
        ->where('stats.totals.applicants', 3)
        ->where('stats.totals.pds_filled', 2)
        ->where('stats.by_type', [['label' => 'New applicant', 'count' => 1], ['label' => 'Past employee', 'count' => 2]])
        ->where('stats.past_status', [['label' => 'COS', 'count' => 1], ['label' => 'Permanent', 'count' => 1]])
        ->where('stats.sex', [['label' => 'Female', 'count' => 1], ['label' => 'Male', 'count' => 1], ['label' => 'Not filled in yet', 'count' => 1]])
        ->where('stats.age.0', ['label' => 'Under 25', 'count' => 1])
        ->where('stats.age.1', ['label' => '25 to 34', 'count' => 1])
        ->where('stats.age.5', ['label' => 'Not filled in yet', 'count' => 1])
        ->where('stats.eligibility.with_any', 2)
        ->where('stats.eligibility.without', 1)
        ->where('stats.eligibility.top.0', ['label' => 'Career Service Professional', 'count' => 2])
        ->where('stats.wanted', [['label' => 'Agriculturist I', 'count' => 1]]));
});

it('counts jobs and applications, per job and by status', function () {
    $open = JobPosting::create(['title' => 'Agriculturist I', 'slots' => 1, 'status' => 'open']);
    JobPosting::create(['title' => 'Old job', 'slots' => 1, 'status' => 'closed']);
    JobApplication::create(['job_posting_id' => $open->id, 'user_id' => recApplicant('new')->id]);
    JobApplication::create(['job_posting_id' => $open->id, 'user_id' => recApplicant('new')->id, 'status' => 'shortlisted']);

    $this->actingAs(recUser('admin'))->get(route('admin.recruitment.index'))->assertInertia(fn (Assert $page) => $page
        ->where('stats.totals.jobs_open', 1)
        ->where('stats.totals.jobs_closed', 1)
        ->where('stats.totals.applications', 2)
        ->where('stats.totals.applications_this_week', 2)
        ->where('stats.totals.shortlisted', 1)
        ->where('stats.per_job.1.title', 'Agriculturist I')
        ->where('stats.per_job.1.applications', 2)
        ->where('stats.per_job.1.received', 1)
        ->where('stats.per_job.1.shortlisted', 1)
        ->where('stats.per_job.0.applications', 0));
});

it('shows only totals: no name or email is in the overview data', function () {
    $applicant = recApplicant('new', ['sex' => 'Female']);

    $json = json_encode($this->actingAs(recUser('admin'))->get(route('admin.recruitment.index'))->viewData('page')['props']['stats']);

    expect($json)->not->toContain($applicant->email)->not->toContain($applicant->name);
});

it('shows HR the PDS of an applicant as an inline PDF', function () {
    $this->mock(PdsPdfService::class, fn ($mock) => $mock->shouldReceive('buildPdf')->once()->andReturn('%PDF-1.4'));

    $this->actingAs(recUser('admin'))->get(route('admin.applicants.pds', recApplicant('new')))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="pds-preview.pdf"');
});

it('opens no PDS preview for an employee or an HR account (404), and throttles the preview', function () {
    $hr = recUser('admin');

    $this->actingAs($hr)->get(route('admin.applicants.pds', recUser('employee')))->assertNotFound();
    $this->actingAs($hr)->get(route('admin.applicants.pds', recUser('admin')))->assertNotFound();
    expect(Route::getRoutes()->getByName('admin.applicants.pds')->gatherMiddleware())->toContain('throttle:20,1');
});

it('lists the jobs an applicant applied to on the HR applicant page', function () {
    $job = JobPosting::create(['title' => 'Agriculturist I', 'slots' => 1, 'status' => 'open']);
    $target = recApplicant('new');
    JobApplication::create(['job_posting_id' => $job->id, 'user_id' => $target->id, 'status' => 'shortlisted']);

    $this->actingAs(recUser('admin'))->get(route('admin.applicants.show', $target))->assertInertia(fn (Assert $page) => $page
        ->has('job_applications', 1)
        ->where('job_applications.0.title', 'Agriculturist I')
        ->where('job_applications.0.status', 'shortlisted'));
});
