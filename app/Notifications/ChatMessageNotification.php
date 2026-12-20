<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Bell entry for a chat message. Sent once per "unread run": ChatService only sends it when the person had no unread
 * message in that chat before, so a long back-and-forth does not fill the bell.
 *
 * Deliberately NOT queued, like the leave notifications: the row must exist before the live push reaches the browser.
 */
class ChatMessageNotification extends Notification
{
    public function __construct(protected string $message, protected string $url) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
