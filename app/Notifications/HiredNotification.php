<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells an applicant HR has accepted (hired) them: a bell entry and an email. For nonpermanent posts it points to the requirements list. */
class HiredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $position, private bool $hasRequirements) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'message' => "You are hired as {$this->position}."
                .($this->hasRequirements ? ' Open your profile to see the requirements and upload them.' : ''),
            'url' => '/profile',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('You have been accepted - DA RFO 5 HRIS')
            ->greeting("Congratulations, {$notifiable->first_name}!")
            ->line("HR has accepted you as {$this->position} at DA Regional Field Office 5.")
            ->line('Your account is now an employee account. Log in with the same email and password you used as an applicant.');

        if ($this->hasRequirements) {
            $mail->line('Your profile now lists the requirements for new hires. Scan each one and upload it on the Requirements tab.');
        }

        return $mail
            ->action('Open my profile', url('/profile'))
            ->salutation('DA RFO 5 - HRIS');
    }
}
