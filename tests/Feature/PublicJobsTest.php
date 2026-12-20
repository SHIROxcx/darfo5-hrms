<?php

use App\Models\JobPosting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// The job openings anyone can read without logging in, and the Apply button that sends a guest to sign in.

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
});

function publicJob(array $overrides = []): JobPosting
{
    return JobPosting::create(array_merge([
        'title' => 'Agriculturist I', 'division' => 'Planning Division', 'unit' => 'Planning Unit', 'salary_grade' => 11, 'slots' => 2,
        'description' => 'Helps farmers.', 'duties' => 'Visit farms', 'qualifications' => 'Education: Bachelor degree', 'status' => 'open',
    ], $overrides));
}

function publicUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_approved' => true, 'email_verified_at' => now()], $attributes));
    $user->assignRole($role);

    return $user;
}

it('shows the open jobs to a visitor who is not logged in, and no closed or past ones', function () {
    $open = publicJob(['title' => 'Open job']);
    publicJob(['title' => 'Closed job', 'status' => 'closed']);
    publicJob(['title' => 'Past job', 'closes_on' => now('Asia/Manila')->subDay()]);
    $today = publicJob(['title' => 'Closes today', 'closes_on' => now('Asia/Manila')->startOfDay()]);

    $this->get(route('public.jobs.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/jobs/Index')
        ->has('postings', 2)
        ->where('postings', fn ($cards) => $cards->pluck('id')->sort()->values()->all() === [$open->id, $today->id]));
});

it('sends only what an advertisement says, never HR or application data', function () {
    $job = publicJob(['created_by' => publicUser('admin')->id]);

    $this->get(route('public.jobs.index'))->assertInertia(fn (Assert $page) => $page
        ->where('postings.0', fn ($card) => array_keys($card->toArray()) === ['id', 'title', 'division', 'unit', 'salary_grade', 'slots', 'closes_on', 'accepting']));

    $this->get(route('public.jobs.show', $job))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/jobs/Show')
        ->where('job.title', 'Agriculturist I')
        ->where('job.duties', 'Visit farms')
        ->where('job.qualifications', 'Education: Bachelor degree')
        ->missing('job.created_by')
        ->missing('job.status')
        ->missing('job.my_status'));
});

it('does not find a job that is closed, past its closing day or missing', function () {
    $this->get(route('public.jobs.show', publicJob(['status' => 'closed'])))->assertNotFound();
    $this->get(route('public.jobs.show', publicJob(['closes_on' => now('Asia/Manila')->subDay()])))->assertNotFound();
    $this->get('/jobs/9999')->assertNotFound();
});

it('sends a guest who presses Apply to the login page, and brings them back to the job after they sign in', function () {
    $job = publicJob();
    $applicant = publicUser('applicant', ['password' => bcrypt('Str0ng!Passw0rd#2026')]);

    $this->get(route('public.jobs.apply', $job))->assertRedirect(route('login'));

    // The login remembers where the person was going and lands on it, which then opens the job in their own corner.
    $this->post(route('login.store'), ['email' => $applicant->email, 'password' => 'Str0ng!Passw0rd#2026'])
        ->assertRedirect(route('public.jobs.apply', $job));

    $this->get(route('public.jobs.apply', $job))->assertRedirect(route('applicant.jobs.show', $job));
});

it('lets a signed-in applicant read the public pages and use Apply, and sends staff back to the public page', function () {
    $job = publicJob();
    $applicant = publicUser('applicant');

    $this->actingAs($applicant)->get(route('public.jobs.index'))->assertOk();
    $this->actingAs($applicant)->get(route('public.jobs.show', $job))->assertOk();
    $this->actingAs($applicant)->get(route('public.jobs.apply', $job))->assertRedirect(route('applicant.jobs.show', $job));

    foreach (['employee', 'admin'] as $role) {
        $this->actingAs(publicUser($role))->get(route('public.jobs.apply', $job))->assertRedirect(route('public.jobs.show', $job));
    }
});

it('sends an applicant who has not confirmed their email to confirm it before Apply', function () {
    $this->actingAs(publicUser('applicant', ['email_verified_at' => null]))
        ->get(route('public.jobs.apply', publicJob()))
        ->assertRedirect(route('verification.notice'));
});

it('counts the closing day in Manila time, not UTC', function () {
    $job = publicJob(['closes_on' => '2026-12-31']);

    // 31 Dec 18:00 in Manila is 10:00 UTC: still open. 1 Jan 02:00 in Manila is 31 Dec 18:00 UTC: closed, though the server clock still says 31 Dec.
    $this->travelTo(Illuminate\Support\Carbon::parse('2026-12-31 10:00:00', 'UTC'));
    expect($job->isAcceptingApplications())->toBeTrue()
        ->and(JobPosting::acceptingApplications()->count())->toBe(1);

    $this->travelTo(Illuminate\Support\Carbon::parse('2026-12-31 18:00:00', 'UTC'));
    expect($job->isAcceptingApplications())->toBeFalse()
        ->and(JobPosting::acceptingApplications()->count())->toBe(0);
    $this->get(route('public.jobs.show', $job))->assertNotFound();
});
