<?php

use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

// The code page asks for a code every time it opens. Only the "Resend code" button may replace a code that still works.

function askForCode(User $user, bool $resend = false)
{
    return test()->actingAs($user)->postJson('/otp/send', ['email' => $user->email, 'resend' => $resend]);
}

/** @return array<int, string> the codes that still work, by row id */
function openCodes(User $user): array
{
    return EmailVerificationOtp::where('email', $user->email)->whereNull('used_at')->pluck('otp', 'id')->all();
}

beforeEach(function () {
    Mail::fake();
    // first_name: the factory leaves it empty and the OTP email greets the person by it.
    $this->user = User::factory()->unverified()->create(['first_name' => 'Maria']);
});

test('opening the code page again keeps the code that was already sent', function () {
    askForCode($this->user)->assertOk();
    $first = openCodes($this->user);

    // More reloads than the send limit allows: they send nothing, so they never count towards it.
    foreach (range(1, 4) as $reload) {
        askForCode($this->user)->assertOk();
    }

    expect(openCodes($this->user))->toBe($first);
    Mail::assertSentCount(1);
});

test('"Resend code" sends a new code and the old one stops working', function () {
    askForCode($this->user)->assertOk();
    $first = openCodes($this->user);

    askForCode($this->user, resend: true)->assertOk();

    expect(openCodes($this->user))->toHaveCount(1)->not->toBe($first);
    Mail::assertSentCount(2);
});

test('a new code is sent when the old one has expired', function () {
    askForCode($this->user)->assertOk();
    $this->travel(11)->minutes();

    askForCode($this->user)->assertOk();

    Mail::assertSentCount(2);
});

test('a code whose email could not be sent does not block the next try', function () {
    Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('Mail server down'));

    askForCode($this->user)->assertServerError();

    expect(openCodes($this->user))->toBe([]);
});
