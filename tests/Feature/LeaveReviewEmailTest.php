<?php

use App\Events\LeaveCalendarUpdated;
use App\Events\LeaveRequestReviewed;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Notifications\LeaveRequestReviewedEmailNotification;
use App\Services\LeaveService;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(LeaveTypeSeeder::class);
    Notification::fake();
    Event::fake([LeaveCalendarUpdated::class, LeaveRequestReviewed::class]);

    $this->employee = User::factory()->create(['first_name' => 'Juan']);
    $this->admin = User::factory()->create();
});

function leaveAwaitingReview(User $user, string $code, array $attributes = []): LeaveRequest
{
    return LeaveRequest::create($attributes + [
        'user_id' => $user->id,
        'leave_type_id' => LeaveType::where('code', $code)->value('id'),
        'form_type' => LeaveRequest::FORM_SIMPLE,
        'start_date' => '2026-12-07',
        'end_date' => '2026-12-09',
        'days_requested' => 3,
        'reason' => 'Rest',
        'status' => 'pending',
    ]);
}

test('approving a leave queues an email to the employee with the type, dates, result and remarks', function () {
    app(LeaveService::class)->approveRequest(leaveAwaitingReview($this->employee, 'WL'), $this->admin, 'Please turn over your tasks.');

    Notification::assertSentTo($this->employee, LeaveRequestReviewedEmailNotification::class);
    Notification::assertNotSentTo($this->admin, LeaveRequestReviewedEmailNotification::class);

    $notification = Notification::sent($this->employee, LeaveRequestReviewedEmailNotification::class)->sole();
    $mail = $notification->toMail($this->employee);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->via($this->employee))->toBe(['mail'])
        ->and($mail->subject)->toBe('Your Wellness Leave request was approved')
        ->and($mail->greeting)->toBe('Hello, Juan!')
        ->and($mail->introLines)->toBe([
            'Your Wellness Leave request was approved.',
            'Dates: December 7, 2026 to December 9, 2026',
            'Remarks: Please turn over your tasks.',
        ])
        ->and($mail->actionUrl)->toBe(url('/my-leave'));
});

test('denying a CSC Form 6 leave emails the reason for disapproval', function () {
    $request = leaveAwaitingReview($this->employee, 'VL', [
        'form_type' => LeaveRequest::FORM_CSC6,
        'end_date' => '2026-12-07',
        'days_requested' => 1,
    ]);

    app(LeaveService::class)->denyRequest($request, $this->admin, null, ['disapproval_reason' => 'No reliever that day.']);

    Notification::assertSentTo($this->employee, LeaveRequestReviewedEmailNotification::class);

    $mail = Notification::sent($this->employee, LeaveRequestReviewedEmailNotification::class)->sole()->toMail($this->employee);

    expect($mail->subject)->toBe('Your Vacation Leave request was denied')
        ->and($mail->introLines)->toBe([
            'Your Vacation Leave request was denied.',
            'Dates: December 7, 2026',
            'Reason for disapproval: No reliever that day.',
        ]);
});
