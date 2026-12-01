<?php

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// Access is checked at login, but a person who is already signed in (or who ticked "Remember me") must also lose
// access the moment HR revokes or deactivates them, not only when their session happens to expire.

test('an employee who loses access is signed out on their next page', function (string $reason) {
    $user = pdsUser();
    EmployeeProfile::create(['user_id' => $user->id]);

    $this->actingAs($user)->get('/notifications')->assertOk();

    match ($reason) {
        'revoked' => $user->update(['is_approved' => false, 'access_revoked_at' => now()]),
        'pending' => $user->update(['is_approved' => false]),
        'inactive' => $user->employeeProfile->update(['is_active' => false]),
    };

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
})->with(['revoked', 'pending', 'inactive']);

test('a request from an employee who lost access gets a 401 instead of a redirect when it expects JSON', function () {
    $user = pdsUser();
    $user->update(['is_approved' => false, 'access_revoked_at' => now()]);

    $this->actingAs($user)->getJson('/notifications')->assertUnauthorized();
});

test('an approved, active employee keeps working', function () {
    $user = pdsUser();
    EmployeeProfile::create(['user_id' => $user->id, 'is_active' => true]);

    $this->actingAs($user)->getJson('/notifications')->assertOk();
});

test('an employee without an employment profile is not locked out', function () {
    $this->actingAs(pdsUser())->getJson('/notifications')->assertOk();
});

test('HR and superadmin accounts are never blocked by the approval flag', function (string $role) {
    $hr = memoAdmin($role);
    $hr->update(['is_approved' => false]);

    $this->actingAs($hr)->getJson('/notifications')->assertOk();
})->with(['admin', 'superadmin']);

test('a revoked employee is told why on the login page', function () {
    $user = pdsUser();
    $user->update(['is_approved' => false, 'access_revoked_at' => now()]);

    $this->actingAs($user)->get('/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'You were signed out because your account is no longer active. Please contact the HR Administrator.');
});

test('a person who has not verified their email is not signed out by the access check', function () {
    // first_name: the factory leaves it empty and the OTP email greets the person by it.
    $user = User::factory()->unverified()->create(['is_approved' => false, 'first_name' => 'Maria']);

    $this->actingAs($user)->post('/otp/send', ['email' => $user->email])->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('someone who has not verified their email yet can still reach the verification page', function () {
    $user = User::factory()->unverified()->create(['is_approved' => false]);

    $this->actingAs($user)->get('/email/verify')->assertOk();
});

test('a background request from a revoked employee still leaves the reason for the login page', function () {
    $user = pdsUser();
    $user->update(['is_approved' => false, 'access_revoked_at' => now()]);

    $this->actingAs($user)->getJson('/notifications')->assertUnauthorized()
        ->assertSessionHas('error', 'You were signed out because your account is no longer active. Please contact the HR Administrator.');
});

// Revoking keeps an employee's session, so the access check can sign them out and say why. HR accounts are never
// checked there, so theirs are removed at once.

function openSessionFor(User $user): void
{
    DB::table('sessions')->insert(['id' => 'open-'.$user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
}

test('revoking an employee keeps their session long enough to tell them why', function (string $actor, string $url) {
    $employee = pdsUser();
    openSessionFor($employee);

    $this->actingAs(memoAdmin($actor))->post(sprintf($url, $employee->id))->assertRedirect();

    expect($employee->fresh()->access_revoked_at)->not->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $employee->id)->count())->toBe(1);
})->with([
    'from HR' => ['admin', '/admin/employees/%d/toggle-approval'],
    'from the superadmin' => ['superadmin', '/superadmin/users/%d/toggle-approval'],
]);

test('revoking an HR account removes its sessions at once', function (string $actor, string $url) {
    $hr = memoAdmin('admin');
    openSessionFor($hr);

    $this->actingAs(memoAdmin($actor))->post(sprintf($url, $hr->id))->assertRedirect();

    expect($hr->fresh()->access_revoked_at)->not->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $hr->id)->count())->toBe(0);
})->with([
    'from HR' => ['admin', '/admin/employees/%d/toggle-approval'],
    'from the superadmin' => ['superadmin', '/superadmin/users/%d/toggle-approval'],
]);
