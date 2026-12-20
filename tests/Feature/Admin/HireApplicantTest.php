<?php

use App\Models\ApplicantProfile;
use App\Models\EmployeeProfile;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// HR hires an applicant: the account becomes an employee account, and nothing the person filled in is lost.

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
});

function hireUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(['is_approved' => true, 'email_verified_at' => now(), ...$attributes]);
    $user->assignRole($role);

    return $user;
}

function hireTarget(array $attributes = []): User
{
    $user = hireUser('applicant', $attributes);
    ApplicantProfile::create(['user_id' => $user->id, 'applicant_type' => 'new']);
    PdsPersonalInfo::create(['user_id' => $user->id, 'mobile_number' => '09171234567']);

    return $user;
}

function hireBody(array $overrides = []): array
{
    return array_merge([
        'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'Regional Agricultural Engineering Division',
        'section' => 'Planning Unit', 'salary_grade' => 11, 'date_hired' => '2027-01-04', 'employee_number' => 'DA5-0001',
    ], $overrides);
}

it('keeps guests, employees and applicants away from hiring', function () {
    $target = hireTarget();

    $this->post(route('admin.applicants.hire', $target), hireBody())->assertRedirect(route('login'));
    $this->actingAs(hireUser('employee'))->post(route('admin.applicants.hire', $target), hireBody())->assertForbidden();
    $this->actingAs(hireTarget())->post(route('admin.applicants.hire', $target), hireBody())->assertForbidden();

    expect($target->fresh()->hasRole('applicant'))->toBeTrue()
        ->and(EmployeeProfile::count())->toBe(0);
});

it('turns the applicant into an employee and keeps everything they filled in', function () {
    $hr = hireUser('admin');
    $target = hireTarget();
    $job = JobPosting::create(['title' => 'Agriculturist I', 'slots' => 1, 'status' => 'open']);
    JobApplication::create(['job_posting_id' => $job->id, 'user_id' => $target->id]);

    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody())->assertRedirect();

    $target = $target->fresh();
    expect($target->hasRole('employee'))->toBeTrue()
        ->and($target->hasRole('applicant'))->toBeFalse()
        ->and($target->is_approved)->toBeTrue()
        ->and($target->employeeProfile)->toMatchArray([
            'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'Regional Agricultural Engineering Division',
            'section' => 'Planning Unit', 'salary_grade' => '11', 'employee_number' => 'DA5-0001', 'is_active' => true,
        ])
        ->and($target->employeeProfile->date_hired->toDateString())->toBe('2027-01-04')
        ->and($target->pdsPersonalInfo->agency_employee_no)->toBe('DA5-0001')
        ->and($target->pdsPersonalInfo->mobile_number)->toBe('09171234567')
        ->and($target->applicantProfile)->not->toBeNull()
        ->and(JobApplication::where('user_id', $target->id)->count())->toBe(1);
});

it('lets the new employee in to employee pages and out of applicant pages', function () {
    $target = hireTarget();
    $this->actingAs(hireUser('admin'))->post(route('admin.applicants.hire', $target), hireBody());

    $employee = $target->fresh();
    $this->actingAs($employee)->get(route('applicant.application.edit'))->assertForbidden();
    $this->actingAs($employee)->get(route('pds.index'))->assertOk();
    $this->actingAs($employee)->get(route('dashboard'))->assertOk();
});

it('shows the new employee in the Employees list and not in the Applicants list', function () {
    $target = hireTarget(['first_name' => 'Hired', 'last_name' => 'Person']);
    $stays = hireTarget(['first_name' => 'Still', 'last_name' => 'Waiting']);
    $hr = hireUser('admin');

    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody());

    $this->actingAs($hr)->get(route('admin.applicants.index'))->assertInertia(fn (Assert $page) => $page
        ->has('applicants.data', 1)
        ->where('applicants.data.0.id', $stays->id));
    expect(User::role('employee')->whereKey($target->id)->exists())->toBeTrue();
});

it('needs the employee details, a real type and an unused employee number', function () {
    $hr = hireUser('admin');
    $target = hireTarget();
    EmployeeProfile::create(['user_id' => hireUser('employee')->id, 'employee_number' => 'TAKEN-1']);

    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), [])
        ->assertSessionHasErrors(['employment_type', 'position', 'division', 'date_hired']);
    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody(['employment_type' => 'volunteer']))
        ->assertSessionHasErrors('employment_type');
    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody(['salary_grade' => 40]))
        ->assertSessionHasErrors('salary_grade');
    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody(['employee_number' => 'TAKEN-1']))
        ->assertSessionHasErrors('employee_number');

    expect($target->fresh()->hasRole('applicant'))->toBeTrue()
        ->and($target->employeeProfile()->exists())->toBeFalse();
});

it('can hire without an employee number or salary grade', function () {
    $target = hireTarget();

    $this->actingAs(hireUser('admin'))->post(route('admin.applicants.hire', $target), hireBody(['employee_number' => '', 'salary_grade' => '', 'section' => '']))
        ->assertSessionHasNoErrors();

    $profile = $target->fresh()->employeeProfile;
    expect($profile->employee_number)->toBeNull()
        ->and($profile->salary_grade)->toBeNull()
        ->and($target->fresh()->hasRole('employee'))->toBeTrue();
});

it('refuses an applicant who has not confirmed their email', function () {
    $target = hireTarget(['email_verified_at' => null]);

    $this->actingAs(hireUser('admin'))->post(route('admin.applicants.hire', $target), hireBody())
        ->assertSessionHasErrors('hire');

    expect($target->fresh()->hasRole('applicant'))->toBeTrue()
        ->and($target->employeeProfile()->exists())->toBeFalse();
});

it('hires a person only once', function () {
    $hr = hireUser('admin');
    $target = hireTarget();
    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody());

    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody(['position' => 'Someone Else', 'employee_number' => 'DA5-0002']))
        ->assertSessionHasErrors('hire');

    expect(EmployeeProfile::where('user_id', $target->id)->count())->toBe(1)
        ->and($target->fresh()->employeeProfile->position)->toBe('Agriculturist I');
});

it('does not treat an ordinary employee or an HR account as an applicant', function (string $role) {
    $person = hireUser($role);

    $this->actingAs(hireUser('admin'))->post(route('admin.applicants.hire', $person), hireBody())->assertNotFound();
    $this->actingAs(hireUser('admin'))->get(route('admin.applicants.show', $person))->assertNotFound();

    expect($person->fresh()->hasRole($role))->toBeTrue();
})->with(['employee', 'admin']);

it('starts the Hire window from the job they applied to, shortlisted first', function () {
    $hr = hireUser('admin');
    $target = hireTarget();
    $first = JobPosting::create(['title' => 'Driver', 'slots' => 1, 'status' => 'open', 'salary_grade' => 4]);
    $second = JobPosting::create(['title' => 'Agriculturist I', 'slots' => 1, 'status' => 'open', 'division' => 'Planning', 'unit' => 'Unit A', 'salary_grade' => 11]);
    JobApplication::create(['job_posting_id' => $first->id, 'user_id' => $target->id]);
    JobApplication::create(['job_posting_id' => $second->id, 'user_id' => $target->id, 'status' => 'shortlisted']);

    $this->actingAs($hr)->get(route('admin.applicants.show', $target))->assertInertia(fn (Assert $page) => $page
        ->where('hired', false)
        ->has('jobs', 2)
        ->where('jobs.0.title', 'Agriculturist I')
        ->where('jobs.0.salary_grade', 11)
        ->where('jobs.1.title', 'Driver'));
});

it('keeps the application readable by HR after the hire, with no second Hire offered', function () {
    $hr = hireUser('admin');
    $target = hireTarget();
    $this->actingAs($hr)->post(route('admin.applicants.hire', $target), hireBody());

    $this->actingAs($hr)->get(route('admin.applicants.show', $target))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('hired', true)
        ->where('jobs', [])
        ->where('positions', []));
});

it('does not let the superadmin role screen make an applicant an employee', function () {
    $target = hireTarget();

    $this->actingAs(hireUser('superadmin'))->post(route('superadmin.users.role', $target), ['role' => 'employee'])
        ->assertSessionHas('error');

    expect($target->fresh()->hasRole('applicant'))->toBeTrue()
        ->and($target->employeeProfile()->exists())->toBeFalse();
});
