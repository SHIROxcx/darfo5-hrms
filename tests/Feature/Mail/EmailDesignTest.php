<?php

use App\Events\NewUserRegistered;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;

// The shared look of the HRIS emails, and the one-click link in the verification-code email.

/** The last email handed to the (in-memory) mailer. */
function lastEmail(): Email
{
    return app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
}

/** Someone who has just signed up and asked for their code. */
function signedUpAndSentCode(): User
{
    $user = User::factory()->unverified()->create(['is_approved' => false, 'first_name' => 'Maria']);
    test()->actingAs($user)->post('/otp/send', ['email' => $user->email])->assertOk();
    Auth::forgetGuards(); // the link is clicked by someone who is not signed in here

    return $user;
}

/** The "Verify my email" address inside the last email. */
function verifyLink(): string
{
    preg_match('#href="([^"]*/email/verify/[^"]*)"#', (string) lastEmail()->getHtmlBody(), $found);

    return html_entity_decode($found[1] ?? '');
}

test('emails carry the HRIS name and the logo inside the message, never the app setting name', function () {
    config(['app.name' => 'Some Other App']);

    User::factory()->create(['first_name' => 'Maria'])->notifyNow(new AccountApprovedNotification, ['mail']);

    $email = lastEmail();
    $logo = collect($email->getAttachments())->first(fn ($part) => $part->getDisposition() === 'inline');

    expect($email->getHtmlBody())->toContain('DA RFO 5')->toContain('cid:')->not->toContain('Some Other App')
        ->and($email->getTextBody())->toContain('DA RFO 5')->not->toContain('Some Other App')
        ->and($logo)->not->toBeNull()
        ->and(strlen($logo->getBody()))->toBeLessThan(80 * 1024);
});

test('the code email shows the code and a link that verifies the email, once', function () {
    Event::fake([NewUserRegistered::class]);
    $user = signedUpAndSentCode();
    $code = EmailVerificationOtp::where('email', $user->email)->whereNull('used_at')->value('otp');

    expect(lastEmail()->getHtmlBody())->toContain($code)->toContain('Verify my email');

    $this->get(verifyLink())->assertRedirect('/pending-approval');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(EmailVerificationOtp::where('email', $user->email)->whereNull('used_at')->count())->toBe(0);
    Event::assertDispatchedTimes(NewUserRegistered::class, 1);

    // Clicking it again does no harm and announces nobody twice.
    $this->get(verifyLink())->assertRedirect('/pending-approval');
    Event::assertDispatchedTimes(NewUserRegistered::class, 1);
});

test('the link of an account HR has already approved goes to the login page', function () {
    $user = signedUpAndSentCode();
    $user->forceFill(['is_approved' => true, 'email_verified_at' => now()])->save();

    $this->get(verifyLink())->assertRedirect(route('login'))->assertSessionHas('status');
});

test('a link that is changed or older than an hour is refused', function () {
    $user = signedUpAndSentCode();
    $link = verifyLink();

    $this->get($link.'x')->assertForbidden();

    $this->travel(61)->minutes();
    $this->get($link)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the password reset email is in plain words with a button to the reset page', function () {
    Notification::fake();
    $user = User::factory()->create(['first_name' => 'Maria']);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $mail = $notification->toMail($user);

        return $mail->subject === 'Reset your HRIS password' && $mail->greeting === 'Hello, Maria!'
            && str_contains($mail->actionUrl, '/reset-password/') && $mail->salutation === 'DA RFO 5 - HRIS';
    });
});
