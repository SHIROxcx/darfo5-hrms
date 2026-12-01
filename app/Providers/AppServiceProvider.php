<?php

namespace App\Providers;

use App\Listeners\NotifyAdminsOnVerification;
use App\Events\NewUserRegistered;  
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Event;  

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    protected $listen = [
        Verified::class => [
            NotifyAdminsOnVerification::class,
        ],
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePasswordResetEmail();
    }

    /** The "Forgot password" email in plain words, with the same shape as the other HRIS emails. */
    protected function configurePasswordResetEmail(): void
    {
        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)
            ->subject('Reset your HRIS password')
            ->greeting("Hello, {$user->first_name}!")
            ->line('We received a request to reset the password of your HRIS account.')
            ->action('Reset password', url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)))
            ->line('This link works for '.config('auth.passwords.users.expire').' minutes.')
            ->line('If you did not ask for this, ignore this email. Your password stays the same.')
            ->salutation('DA RFO 5 - HRIS'));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }
}
