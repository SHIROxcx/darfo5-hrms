<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

class OtpController extends Controller
{
    public function send(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'exists:users,email']]);

        $user = auth()->user();
        $email = $user->email;
        $key = 'otp-send:'.$email;

        // The code page asks again every time it is opened or reloaded: a code that still works is left alone, and does
        // not count towards the limit. Only the "Resend code" button replaces it.
        if (! $request->boolean('resend') && EmailVerificationOtp::where('email', $email)->whereNull('used_at')->where('expires_at', '>', now())->exists()) {
            return response()->json(['message' => 'OTP sent successfully.']);
        }

        // Rate limit: max 3 sends per 5 minutes
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'message' => "Too many attempts. Please wait {$seconds} seconds.",
            ], 429);
        }

        RateLimiter::hit($key, 300); // 5 minutes

        // Invalidate previous OTPs for this email
        EmailVerificationOtp::where('email', $email)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user = User::where('email', $email)->first();

        // The same proof as the code, in one click. Signed, so it cannot be altered, and it stops working after an hour.
        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        Mail::to($email)->send(new OtpMail($otp, $user->first_name, $verifyUrl));

        // Saved only once the email has gone: a saved code that never arrived would stop the next page load sending one.
        EmailVerificationOtp::create([
            'email' => $email,
            'otp' => $otp,
            'expires_at' => now()->addMinutes(10),
        ]);

        return response()->json(['message' => 'OTP sent successfully.']);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        // Only the signed-in person's own email can be verified, never an email sent in the request.
        $user = $request->user();
        $key = 'otp-verify:'.$user->id;

        // Rate limit: max 5 tries per 10 minutes, counted before the check so parallel guesses can't slip past
        if (RateLimiter::hit($key, 600) > 5) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'message' => "Too many attempts. Please wait {$seconds} seconds.",
            ], 429);
        }

        $record = EmailVerificationOtp::where('email', $user->email)
            ->where('otp', $request->otp)
            ->whereNull('used_at')
            ->latest()
            ->first();

        if (! $record || ! $record->isValid()) {
            return response()->json([
                'message' => 'Invalid or expired OTP. Please request a new code.',
            ], 422);
        }

        RateLimiter::clear($key);

        // Marks the email verified and uses up the open codes (the one just typed included).
        $user->confirmEmail();

        // Log the user out so they can't bypass the pending approval page
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Same as the "Verify my email" link: an account that needs no approval (an applicant) goes to log in.
        if ($user->is_approved) {
            $request->session()->flash('status', 'Your email is verified. You can log in.');
        }

        return response()->json([
            'message' => 'Email verified successfully.',
            'redirect' => $user->is_approved ? '/login' : '/pending-approval',
        ]);
    }
}
