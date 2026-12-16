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
        NewUserRegistered::dispatch($event->user);
    }
}
