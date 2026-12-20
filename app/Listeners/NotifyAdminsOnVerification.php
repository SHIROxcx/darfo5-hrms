<?php

namespace App\Listeners;

use App\Events\NewUserRegistered;
use Illuminate\Auth\Events\Verified;

class NotifyAdminsOnVerification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Verified $event): void
    {
        // Applicants need no approval, and a thousand alerts would bury the real ones. HR finds them in the Applicants list.
        if ($event->user->hasRole('applicant')) {
            return;
        }

        NewUserRegistered::dispatch($event->user);
    }
}
