<?php

use App\Broadcasting\MemoChannel;
use App\Events\NewUserRegistered;
use App\Models\ApplicantProfile;
use App\Models\EmailVerificationOtp;
use App\Models\EmployeeProfile;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

// People applying for a position: a public sign-up, no HR approval, and a lock that keeps them out of every employee page.

// What RestrictApplicants lets an applicant open. Kept here on purpose: widening that list must break this test.
const APPLICANT_ROUTES = [
    'dashboard', 'logout', 'applicant.*', 'public.jobs.apply', 'chat.*', 'pds.*', 'notifications.*', 'verification.*', 'session.*', 'profile.edit', 'profile.update',
    'user-password.*', 'appearance.edit', 'two-factor.*', 'password.confirm*',
];
const APPLICANT_PATHS = ['api/locations/*', 'api/eligibilities', 'otp/*', 'settings'];

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
});

function applicantInput(array $overrides = []): array
{
    return array_merge([
        'account_type' => 'applicant', 'applicant_type' => 'new',
        'first_name' => 'Juan', 'middle_name' => '', 'last_name' => 'Dela Cruz', 'name_ext' => '',
        'email' => 'juan.applicant@example.com', 'mobile_number' => '09171234567',
        'password' => 'Str0ng!Passw0rd#2026', 'password_confirmation' => 'Str0ng!Passw0rd#2026',
    ], $overrides);
}

function anApplicant(array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_approved' => true, 'email_verified_at' => now()], $attributes));
    $user->assignRole('applicant');

    return $user;
}

test('the one sign-up page opens for a signed-out visitor, with the lists the past-employee questions use', function () {
    $this->get(route('register'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('auth/register')
        ->has('divisions')
        ->has('positions')
        ->has('captchaEnabled'));
});

test('the old apply address leads to the sign-up page opened on New applicant, and is for signed-out visitors only', function () {
    $this->get(route('apply'))->assertRedirect('/register?type=new');

    $this->actingAs(anApplicant())->get(route('apply'))->assertRedirect();
});

test('an applicant sign-up creates an approved account with the applicant role and no employee profile', function () {
    $this->post(route('register.store'), applicantInput())->assertSessionHasNoErrors();

    $user = User::where('email', 'juan.applicant@example.com')->firstOrFail();

    expect($user->hasRole('applicant'))->toBeTrue()
        ->and($user->hasRole('employee'))->toBeFalse()
        ->and($user->is_approved)->toBeTrue()
        ->and(EmployeeProfile::where('user_id', $user->id)->exists())->toBeFalse()
        ->and(PdsPersonalInfo::where('user_id', $user->id)->value('mobile_number'))->toBe('09171234567')
        ->and($user->hasVerifiedEmail())->toBeFalse();
});

test('a new applicant\'s type is kept, with no further answers', function () {
    $this->post(route('register.store'), applicantInput())->assertSessionHasNoErrors();

    expect(User::where('email', 'juan.applicant@example.com')->firstOrFail()->applicantProfile->applicant_type)->toBe(ApplicantProfile::TYPE_NEW);
});

test('an applicant sign-up is checked like an employee one', function (array $overrides, string $field) {
    $this->post(route('register.store'), applicantInput($overrides))->assertSessionHasErrors($field);

    expect(User::where('email', 'juan.applicant@example.com')->exists())->toBeFalse();
})->with([
    'no surname' => [['last_name' => ''], 'last_name'],
    'bad mobile' => [['mobile_number' => '12345'], 'mobile_number'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'weak password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'no applicant type' => [['applicant_type' => ''], 'applicant_type'],
    'unknown applicant type' => [['applicant_type' => 'boss'], 'applicant_type'],
]);

test('an email that is already registered cannot apply again', function () {
    anApplicant(['email' => 'juan.applicant@example.com']);

    $this->post(route('register.store'), applicantInput())->assertSessionHasErrors('email');
});

test('an applicant lands on the job board and can open their own PDS', function () {
    $this->actingAs(anApplicant());

    $this->get(route('dashboard'))->assertRedirect(route('applicant.jobs.index'));
    $this->get(route('applicant.jobs.index'))->assertOk()->assertInertia(fn ($page) => $page->component('Applicant/Jobs/Index'));
    $this->get(route('pds.index'))->assertOk();
    $this->get(route('profile.edit'))->assertOk();
});

test('an applicant can log out, and keep a session alive', function () {
    $this->actingAs(anApplicant());

    $this->postJson('/session/keep-alive')->assertSuccessful();
    $this->post('/logout')->assertRedirect();
    $this->assertGuest();
});

test('an applicant can save their PDS personal information without an employee number', function () {
    $applicant = anApplicant();

    $this->actingAs($applicant)->post('/pds/save/personal', pdsSectionPayload('personal'))->assertSessionHasNoErrors();

    expect(PdsPersonalInfo::where('user_id', $applicant->id)->value('birth_place'))->toBe('Naga City');
});

test('an applicant is refused every employee and HR page', function (string $method, string $uri) {
    $this->actingAs(anApplicant());

    $this->call($method, $uri)->assertForbidden();
})->with([
    ['GET', '/my-leave'], ['GET', '/my-leave/apply'], ['POST', '/my-leave'], ['GET', '/my-id'], ['POST', '/my-id'],
    ['GET', '/memos'], ['GET', '/memos/1'], ['GET', '/announcements/1'], ['POST', '/announcements'],
    ['GET', '/profile'], ['GET', '/profile/1'], ['POST', '/profile/personal'],
    ['GET', '/service-records/pdf/preview'], ['GET', '/admin/employees'], ['GET', '/admin/applicants'], ['GET', '/admin/applicants/1'], ['GET', '/admin/applicants/1/documents/1'],
    ['GET', '/admin/leave'], ['GET', '/superadmin/users'], ['DELETE', '/settings/profile'],
]);

test('every sign-in page that is not on the applicant list is closed to an applicant', function () {
    $closed = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods())
            && ! str_contains($route->uri(), '{')
            && collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'auth')))
        ->reject(fn ($route) => Str::is(APPLICANT_ROUTES, (string) $route->getName()) || Str::is(APPLICANT_PATHS, $route->uri()));

    expect($closed)->not->toBeEmpty();

    $this->actingAs(anApplicant());

    $open = $closed
        ->filter(fn ($route) => $this->get('/'.$route->uri())->status() !== 403)
        ->map(fn ($route) => '/'.$route->uri())
        ->values()
        ->all();

    expect($open)->toBe([]);
});

test('a signed-in applicant opening a public page is treated like anyone else, not shown Forbidden', function () {
    $this->actingAs(anApplicant());

    $this->get('/')->assertOk();
    $this->get('/login')->assertRedirect();
    $this->get('/apply')->assertRedirect();
    $this->get('/register')->assertRedirect();
    $this->get('/forgot-password')->assertRedirect();
});

test('an applicant cannot listen for memos', function () {
    expect((new MemoChannel)->join(anApplicant()))->toBeFalse();
});

test('HR is not alerted when an applicant verifies their email, but is for an employee', function () {
    Event::fake([NewUserRegistered::class]);

    anApplicant(['email_verified_at' => null])->confirmEmail();
    Event::assertNotDispatched(NewUserRegistered::class);

    $employee = User::factory()->create(['email_verified_at' => null]);
    $employee->assignRole('employee');
    $employee->confirmEmail();
    Event::assertDispatched(NewUserRegistered::class);
});

test('after the email code an applicant is sent to log in, an employee to the waiting page', function () {
    $applicant = anApplicant(['email_verified_at' => null]);
    EmailVerificationOtp::create(['email' => $applicant->email, 'otp' => '123456', 'expires_at' => now()->addMinutes(10)]);

    $this->actingAs($applicant)->postJson('/otp/verify', ['otp' => '123456'])
        ->assertOk()->assertJson(['redirect' => '/login']);

    $employee = User::factory()->create(['is_approved' => false, 'email_verified_at' => null]);
    $employee->assignRole('employee');
    EmailVerificationOtp::create(['email' => $employee->email, 'otp' => '654321', 'expires_at' => now()->addMinutes(10)]);

    $this->actingAs($employee)->postJson('/otp/verify', ['otp' => '654321'])
        ->assertOk()->assertJson(['redirect' => '/pending-approval']);
});

test('HR sees only applicants, newest first, and can search them', function () {
    $hr = memoAdmin();
    anApplicant(['name' => 'Ana Reyes', 'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@example.com']);
    anApplicant(['name' => 'Ben Santos', 'first_name' => 'Ben', 'last_name' => 'Santos', 'email' => 'ben@example.com']);
    $employee = User::factory()->create(['name' => 'Eve Employee']);
    $employee->assignRole('employee');

    $this->actingAs($hr)->get(route('admin.applicants.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/Applicants/Index')->has('applicants.data', 2));

    $this->actingAs($hr)->get(route('admin.applicants.index', ['search' => 'santos']))
        ->assertInertia(fn ($page) => $page->has('applicants.data', 1)->where('applicants.data.0.email', 'ben@example.com'));
});

test('HR sees each applicant\'s type and can filter by it', function () {
    $hr = memoAdmin();
    $ana = anApplicant(['first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@example.com']);
    $ben = anApplicant(['first_name' => 'Ben', 'last_name' => 'Santos', 'email' => 'ben@example.com']);
    anApplicant(['first_name' => 'Cai', 'last_name' => 'Lim', 'email' => 'cai@example.com']); // no profile row: type not set
    $ana->applicantProfile()->create(['applicant_type' => 'new']);
    $ben->applicantProfile()->create(['applicant_type' => 'past_employee']);

    $this->actingAs($hr)->get(route('admin.applicants.index'))
        ->assertInertia(function ($page) {
            // Same-second sign-ups have no fixed order, so compare by email.
            $types = collect($page->toArray()['props']['applicants']['data'])->pluck('type', 'email')->all();

            expect($types)->toEqual(['ana@example.com' => 'new', 'ben@example.com' => 'past_employee', 'cai@example.com' => null]);
        });

    $this->actingAs($hr)->get(route('admin.applicants.index', ['type' => 'past_employee']))
        ->assertInertia(fn ($page) => $page->has('applicants.data', 1)
            ->where('applicants.data.0.email', 'ben@example.com')
            ->where('filters.type', 'past_employee'));

    // A made-up type is ignored, not an error: the full list comes back.
    $this->actingAs($hr)->get(route('admin.applicants.index', ['type' => 'boss']))
        ->assertInertia(fn ($page) => $page->has('applicants.data', 3)->where('filters.type', ''));
});

test('only HR may open the applicants list', function () {
    $this->actingAs(pdsUser('employee'))->get(route('admin.applicants.index'))->assertForbidden();
    $this->actingAs(memoAdmin('superadmin'))->get(route('admin.applicants.index'))->assertForbidden();
});
