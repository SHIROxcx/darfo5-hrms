<?php

use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// HR posts job openings; applicants see the open ones and apply; HR sees who applied and moves each one along.

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
});

function userWithRole(string $role): User
{
    $user = User::factory()->create(['is_approved' => true, 'email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

function jobBody(array $overrides = []): array
{
    return array_merge([
        'title' => 'Agriculturist I', 'division' => 'Regional Agricultural Engineering Division', 'unit' => 'Planning Unit',
        'salary_grade' => 11, 'slots' => 2, 'closes_on' => '', 'description' => 'Helps farmers.', 'qualifications' => 'Bachelor degree.',
    ], $overrides);
}

function openJob(array $overrides = []): JobPosting
{
    return JobPosting::create(array_merge(['title' => 'Administrative Aide III', 'slots' => 1, 'status' => 'open'], $overrides));
}

// ---- Who can open what -------------------------------------------------------------------------------------------

it('sends a guest to the login page', function () {
    $job = openJob();

    $this->get(route('admin.jobs.index'))->assertRedirect(route('login'));
    $this->post(route('admin.jobs.store'), jobBody())->assertRedirect(route('login'));
    $this->get(route('applicant.jobs.index'))->assertRedirect(route('login'));
    $this->post(route('applicant.jobs.apply', $job))->assertRedirect(route('login'));
});

it('keeps employees and applicants out of the HR job screens', function (string $role) {
    $job = openJob();
    $user = userWithRole($role);

    $this->actingAs($user)->get(route('admin.jobs.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.jobs.store'), jobBody())->assertForbidden();
    $this->actingAs($user)->get(route('admin.jobs.show', $job))->assertForbidden();
    $this->actingAs($user)->put(route('admin.jobs.update', $job), jobBody())->assertForbidden();
    $this->actingAs($user)->delete(route('admin.jobs.destroy', $job))->assertForbidden();

    expect(JobPosting::count())->toBe(1);
})->with(['employee', 'applicant']);

it('keeps HR and employees out of the applicant job screens', function (string $role) {
    $job = openJob();
    $user = userWithRole($role);

    $this->actingAs($user)->get(route('applicant.jobs.index'))->assertForbidden();
    $this->actingAs($user)->post(route('applicant.jobs.apply', $job))->assertForbidden();

    expect(JobApplication::count())->toBe(0);
})->with(['admin', 'employee']);

// ---- HR posts and edits ------------------------------------------------------------------------------------------

it('lets HR post a job, which opens at once and records who posted it', function () {
    $hr = userWithRole('admin');

    $this->actingAs($hr)->post(route('admin.jobs.store'), jobBody())->assertRedirect();

    $job = JobPosting::firstOrFail();
    expect($job->title)->toBe('Agriculturist I')
        ->and($job->status)->toBe('open')
        ->and($job->slots)->toBe(2)
        ->and($job->salary_grade)->toBe(11)
        ->and($job->closes_on)->toBeNull()
        ->and($job->created_by)->toBe($hr->id);
});

it('ignores a status sent with a new job', function () {
    $this->actingAs(userWithRole('admin'))->post(route('admin.jobs.store'), jobBody(['status' => 'closed']));

    expect(JobPosting::firstOrFail()->status)->toBe('open');
});

it('rejects a job with no position, no slots or a bad salary grade', function () {
    $hr = userWithRole('admin');

    $this->actingAs($hr)->post(route('admin.jobs.store'), jobBody(['title' => '']))->assertSessionHasErrors('title');
    $this->actingAs($hr)->post(route('admin.jobs.store'), jobBody(['slots' => 0]))->assertSessionHasErrors('slots');
    $this->actingAs($hr)->post(route('admin.jobs.store'), jobBody(['salary_grade' => 40]))->assertSessionHasErrors('salary_grade');

    expect(JobPosting::count())->toBe(0);
});

it('lets HR edit, close and reopen a job', function () {
    $hr = userWithRole('admin');
    $job = openJob();

    $this->actingAs($hr)->put(route('admin.jobs.update', $job), jobBody(['title' => 'Agriculturist II']))->assertRedirect();
    expect($job->refresh()->title)->toBe('Agriculturist II')->and($job->status)->toBe('open');

    $this->actingAs($hr)->put(route('admin.jobs.update', $job), jobBody(['status' => 'closed']));
    expect($job->refresh()->status)->toBe('closed');

    $this->actingAs($hr)->put(route('admin.jobs.update', $job), jobBody(['status' => 'open']));
    expect($job->refresh()->status)->toBe('open');

    $this->actingAs($hr)->put(route('admin.jobs.update', $job), jobBody(['status' => 'archived']))->assertSessionHasErrors('status');
});

it('deletes a job nobody applied to, and keeps one that has applications', function () {
    $hr = userWithRole('admin');
    $empty = openJob(['title' => 'Empty']);
    $busy = openJob(['title' => 'Busy']);
    JobApplication::create(['job_posting_id' => $busy->id, 'user_id' => userWithRole('applicant')->id]);

    $this->actingAs($hr)->delete(route('admin.jobs.destroy', $empty))->assertRedirect();
    $this->actingAs($hr)->delete(route('admin.jobs.destroy', $busy))->assertSessionHasErrors('delete');

    expect(JobPosting::pluck('title')->all())->toBe(['Busy']);
});

it('lists the postings with their applicant counts for HR', function () {
    $job = openJob(['title' => 'Counted']);
    JobApplication::create(['job_posting_id' => $job->id, 'user_id' => userWithRole('applicant')->id]);

    $this->actingAs(userWithRole('admin'))->get(route('admin.jobs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Jobs/Index')
            ->has('postings', 1)
            ->where('postings.0.title', 'Counted')
            ->where('postings.0.applications_count', 1)
            ->where('postings.0.accepting', true));
});

// ---- What an applicant sees and does -----------------------------------------------------------------------------

it('shows an applicant only the jobs that take applications', function () {
    openJob(['title' => 'Open now']);
    openJob(['title' => 'Open until the end of today', 'closes_on' => now('Asia/Manila')->startOfDay()]);
    openJob(['title' => 'Closed by HR', 'status' => 'closed']);
    openJob(['title' => 'Past its date', 'closes_on' => now('Asia/Manila')->startOfDay()->subDay()]);

    $this->actingAs(userWithRole('applicant'))->get(route('applicant.jobs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Applicant/Jobs/Index')
            ->has('postings', 2)
            ->where('postings.0.my_status', null));
});

it('lets an applicant apply once and see their status', function () {
    $applicant = userWithRole('applicant');
    $job = openJob();

    $this->actingAs($applicant)->post(route('applicant.jobs.apply', $job))->assertRedirect();
    $this->actingAs($applicant)->post(route('applicant.jobs.apply', $job))->assertRedirect();

    expect(JobApplication::where('user_id', $applicant->id)->count())->toBe(1)
        ->and(JobApplication::first()->status)->toBe('received');

    $this->actingAs($applicant)->get(route('applicant.jobs.index'))
        ->assertInertia(fn (Assert $page) => $page->where('postings.0.my_status', 'received'));
});

it('refuses an application to a closed job or one past its closing date', function () {
    $applicant = userWithRole('applicant');

    foreach ([openJob(['status' => 'closed']), openJob(['closes_on' => now('Asia/Manila')->startOfDay()->subDay()])] as $job) {
        $this->actingAs($applicant)->post(route('applicant.jobs.apply', $job))->assertSessionHasErrors('apply');
    }

    expect(JobApplication::count())->toBe(0);
});

it('keeps a closed job in the list of someone who already applied to it', function () {
    $applicant = userWithRole('applicant');
    $job = openJob();
    $this->actingAs($applicant)->post(route('applicant.jobs.apply', $job));
    $job->update(['status' => 'closed']);

    $this->actingAs($applicant)->get(route('applicant.jobs.index'))
        ->assertInertia(fn (Assert $page) => $page->has('postings', 1)->where('postings.0.accepting', false)->where('postings.0.my_status', 'received'));
});

it('lets an applicant withdraw only their own application and only before HR moves it', function () {
    $applicant = userWithRole('applicant');
    $other = userWithRole('applicant');
    $job = openJob();
    $mine = JobApplication::create(['job_posting_id' => $job->id, 'user_id' => $applicant->id]);
    $theirs = JobApplication::create(['job_posting_id' => $job->id, 'user_id' => $other->id]);

    $this->actingAs($applicant)->delete(route('applicant.jobs.withdraw', $job))->assertRedirect();
    expect(JobApplication::find($mine->id))->toBeNull()->and(JobApplication::find($theirs->id))->not->toBeNull();

    $theirs->update(['status' => 'shortlisted']);
    $this->actingAs($other)->delete(route('applicant.jobs.withdraw', $job));
    expect(JobApplication::find($theirs->id))->not->toBeNull();
});

it('opens an applicant on the job board when they sign in', function () {
    $this->actingAs(userWithRole('applicant'))->get(route('dashboard'))->assertRedirect(route('applicant.jobs.index'));
});

it('saves the duties of a job and shows all three text parts on the details page', function () {
    $this->actingAs(userWithRole('admin'))->post(route('admin.jobs.store'), jobBody(['duties' => "Support designs: help draft designs\nTest hardware"]))->assertSessionHasNoErrors();
    $job = JobPosting::firstOrFail();

    $this->actingAs(userWithRole('applicant'))->get(route('applicant.jobs.show', $job))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Applicant/Jobs/Show')
        ->where('job.title', 'Agriculturist I')
        ->where('job.description', 'Helps farmers.')
        ->where('job.duties', "Support designs: help draft designs\nTest hardware")
        ->where('job.qualifications', 'Bachelor degree.')
        ->where('job.accepting', true)
        ->where('job.my_status', null));
});

it('opens the details of an open job, and of a closed one only for someone who applied', function () {
    $open = openJob();
    $closed = openJob(['status' => 'closed']);
    $applicant = userWithRole('applicant');
    $stranger = userWithRole('applicant');
    JobApplication::create(['job_posting_id' => $closed->id, 'user_id' => $applicant->id]);

    $this->actingAs($applicant)->get(route('applicant.jobs.show', $open))->assertOk();
    $this->actingAs($applicant)->get(route('applicant.jobs.show', $closed))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('job.accepting', false)->where('job.my_status', 'received'));
    $this->actingAs($stranger)->get(route('applicant.jobs.show', $closed))->assertNotFound();
});

it('keeps guests, HR and employees out of the applicant job details', function () {
    $job = openJob();

    $this->get(route('applicant.jobs.show', $job))->assertRedirect(route('login'));
    $this->actingAs(userWithRole('admin'))->get(route('applicant.jobs.show', $job))->assertForbidden();
    $this->actingAs(userWithRole('employee'))->get(route('applicant.jobs.show', $job))->assertForbidden();
});

// ---- HR sees the applicants --------------------------------------------------------------------------------------

it('shows HR who applied and lets HR move each application along', function () {
    $hr = userWithRole('admin');
    $job = openJob();
    $application = JobApplication::create(['job_posting_id' => $job->id, 'user_id' => userWithRole('applicant')->id]);

    $this->actingAs($hr)->get(route('admin.jobs.show', $job))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Jobs/Show')
            ->where('applications.total', 1)
            ->where('applications.data.0.status', 'received'));

    $this->actingAs($hr)->put(route('admin.jobs.applications.update', [$job, $application]), ['status' => 'shortlisted'])->assertRedirect();
    expect($application->refresh()->status)->toBe('shortlisted');

    $this->actingAs($hr)->put(route('admin.jobs.applications.update', [$job, $application]), ['status' => 'hired'])->assertSessionHasErrors('status');
});

it('refuses to change an application through another job', function () {
    $hr = userWithRole('admin');
    $application = JobApplication::create(['job_posting_id' => openJob()->id, 'user_id' => userWithRole('applicant')->id]);

    $this->actingAs($hr)->put(route('admin.jobs.applications.update', [openJob(['title' => 'Another']), $application]), ['status' => 'shortlisted'])
        ->assertNotFound();

    expect($application->refresh()->status)->toBe('received');
});

it('removes the applications when the opening or the account is deleted', function () {
    $applicant = userWithRole('applicant');
    $job = openJob();
    JobApplication::create(['job_posting_id' => $job->id, 'user_id' => $applicant->id]);

    $applicant->delete();

    expect(JobApplication::count())->toBe(0);
});
