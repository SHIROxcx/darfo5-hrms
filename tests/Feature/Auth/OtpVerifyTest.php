<?php

use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Exceptions;

// The email code proves that the signed-in person owns the mailbox. It is checked against that person's own email
// (never an email sent in the request), and only a few wrong guesses are allowed.

function otpFor(User $user, string $code = '123456'): void
{
    EmailVerificationOtp::create(['email' => $user->email, 'otp' => $code, 'expires_at' => now()->addMinutes(10)]);
}

test('the right code verifies the signed-in person\'s own email', function () {
    $user = User::factory()->unverified()->create();
    otpFor($user);

    $this->actingAs($user)->postJson('/otp/verify', ['otp' => '123456'])->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('a code cannot be used to verify someone else\'s email', function () {
    $attacker = User::factory()->unverified()->create();
    $victim = User::factory()->unverified()->create();
    otpFor($victim);

    $this->actingAs($attacker)->postJson('/otp/verify', ['email' => $victim->email, 'otp' => '123456'])->assertUnprocessable();

    expect($victim->fresh()->hasVerifiedEmail())->toBeFalse()
        ->and($attacker->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('after five wrong codes even the right code is refused for a while', function () {
    $user = User::factory()->unverified()->create();
    otpFor($user);

    foreach (range(1, 5) as $guess) {
        $this->actingAs($user)->postJson('/otp/verify', ['otp' => '00000'.$guess])->assertUnprocessable();
    }

    $this->actingAs($user)->postJson('/otp/verify', ['otp' => '123456'])->assertStatus(429);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the right code still works when the live update server is unreachable', function () {
    config()->set([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'key',
        'broadcasting.connections.reverb.secret' => 'secret',
        'broadcasting.connections.reverb.app_id' => '1',
        'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'http', 'useTLS' => false],
    ]);
    Exceptions::fake();
    $user = User::factory()->unverified()->create();
    otpFor($user);

    $this->actingAs($user)->postJson('/otp/verify', ['email' => $user->email, 'otp' => '123456'])->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Exceptions::assertReported(BroadcastException::class);
});
