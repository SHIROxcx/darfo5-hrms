<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// HR admin and superadmin must turn on an authenticator app before they can use anything else.
// One switch (REQUIRE_ADMIN_2FA, config fortify.require_two_factor_for_admins) turns the rule off; phpunit.xml has it off
// so the other tests' admins are not stopped, and these tests turn it on.

beforeEach(fn () => config(['fortify.require_two_factor_for_admins' => true]));

/** An admin (or superadmin) whose authenticator app is already confirmed. */
function adminWithTwoFactor(string $role = 'admin'): User
{
    $user = memoAdmin($role);
    $user->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $user;
}

test('an admin or superadmin without two-factor is sent to set it up', function (string $role, string $url) {
    $this->actingAs(memoAdmin($role))->get($url)->assertRedirect(route('two-factor.show'));
})->with([['admin', '/admin/employees'], ['superadmin', '/superadmin/users']]);

test('the setup steps stay reachable while it is required', function () {
    $this->actingAs(memoAdmin())->withSession(['auth.password_confirmed_at' => time()]);

    $this->get(route('two-factor.show'))->assertOk();
    $this->get(route('password.confirm'))->assertOk();
    $this->postJson(route('two-factor.enable'))->assertOk();
    $this->getJson(route('two-factor.qr-code'))->assertOk();
    $this->getJson(route('two-factor.secret-key'))->assertOk();
    $this->getJson(route('two-factor.recovery-codes'))->assertOk();
});

test('the setup page tells an admin that it is required, and tells an employee nothing', function () {
    $this->actingAs(memoAdmin())->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('two-factor.show'))
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', true));

    $this->actingAs(pdsUser())->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('two-factor.show'))
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', false));
});

test('an admin with two-factor confirmed works normally', function () {
    $this->actingAs(adminWithTwoFactor())->get('/admin/employees')->assertOk();
});

test('employees are never asked for two-factor', function () {
    $this->actingAs(pdsUser())->getJson('/notifications')->assertOk();
});

test('a request that wants JSON gets 403, not a redirect', function () {
    $this->actingAs(memoAdmin())->getJson('/admin/employees')->assertForbidden();
});

test('logging out still works', function () {
    $this->actingAs(memoAdmin())->post('/logout')->assertRedirect();

    $this->assertGuest();
});

test('with the switch off nothing changes', function () {
    config(['fortify.require_two_factor_for_admins' => false]);

    $this->actingAs(memoAdmin())->get('/admin/employees')->assertOk();
});
