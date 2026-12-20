<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "You have 3 unread messages from HR." Says how many and links to Messages; the messages themselves are read in the
 * HRIS, never in the email (a mailbox can be shared or read on a lock screen). Queued, so the queue worker must run.
 */
class ChatUnreadEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $count) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $messages = $this->count === 1 ? '1 unread message' : "{$this->count} unread messages";

        return (new MailMessage)
            ->subject("You have {$messages} from HR")
            ->greeting("Hello, {$notifiable->first_name}!")
            ->line("You have {$messages} from HR in the HRIS.")
            ->line('Open Messages to read and reply.')
            ->action('Open Messages', url('/messages'))
            ->salutation('DA RFO 5 - HRIS');
    }
}
