<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** The bell row for an ID request, to HR or to the employee. Not queued: it must exist before the live push arrives. */
class IdRequestNotification extends Notification
{
    public function __construct(private readonly string $message, private readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** The drawer reads exactly these two keys. */
    public function toDatabase(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
