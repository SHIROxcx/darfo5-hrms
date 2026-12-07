<?php

namespace App\Notifications;

use App\Models\IdRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email to the employee when their ID is ready for pickup, or was sent back for a correction. */
class IdRequestEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private readonly bool $ready;

    private readonly ?string $note;

    public function __construct(IdRequest $idRequest)
    {
        $this->ready = $idRequest->status === IdRequest::READY;
        $this->note = $idRequest->hr_note;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->ready ? 'Your ID is ready for pickup' : 'Your ID request needs a correction')
            ->greeting("Hello, {$notifiable->first_name}!")
            ->line($this->ready
                ? 'Your employee ID is printed. Please claim it from HR in person.'
                : 'HR sent your ID request back. Correct the details, then send it again.');

        if (filled($this->note)) {
            $mail->line("Note from HR: {$this->note}");
        }

        return $mail
            ->action('View My ID', url('/my-id'))
            ->salutation('DA RFO 5 - HRIS');
    }
}
