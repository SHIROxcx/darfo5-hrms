<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email copy of a leave decision. Kept apart from LeaveRequestReviewedNotification because that one writes the bell row
 * at once, while email is queued.
 */
class LeaveRequestReviewedEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private readonly string $result;

    private readonly string $leaveType;

    private readonly string $dates;

    private readonly ?string $remarks;

    private readonly ?string $disapprovalReason;

    public function __construct(LeaveRequest $leaveRequest)
    {
        $start = $leaveRequest->start_date->format('F j, Y');
        $end = $leaveRequest->end_date->format('F j, Y');

        $this->result = $leaveRequest->status === 'approved' ? 'approved' : 'denied';
        $this->leaveType = $leaveRequest->leaveType->name;
        $this->dates = $start === $end ? $start : "{$start} to {$end}";
        $this->remarks = $leaveRequest->remarks;
        $this->disapprovalReason = $leaveRequest->disapproval_reason;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = "Your {$this->leaveType} request was {$this->result}";

        $mail = (new MailMessage)
            ->subject($title)
            ->greeting("Hello, {$notifiable->first_name}!")
            ->line("{$title}.")
            ->line("Dates: {$this->dates}");

        if (filled($this->remarks)) {
            $mail->line("Remarks: {$this->remarks}");
        }

        if (filled($this->disapprovalReason)) {
            $mail->line("Reason for disapproval: {$this->disapprovalReason}");
        }

        return $mail
            ->action('View My Leave', url('/my-leave'))
            ->salutation('DA RFO 5 - HRIS');
    }
}
