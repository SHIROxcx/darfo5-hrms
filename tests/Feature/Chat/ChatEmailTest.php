<?php

use App\Models\AppSetting;
use App\Models\ChatThread;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Notifications\ChatUnreadEmailNotification;
use App\Services\ChatService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// Email for unread HR messages: "You have 3 unread messages from HR". HR switches it on; one email per unread run.

function mailUser(string $role, array $attributes = []): User
{
    foreach (['admin', 'superadmin', 'employee', 'applicant'] as $name) {
        Role::findOrCreate($name);
    }

    $user = User::factory()->create(['is_approved' => true, 'email_verified_at' => now(), ...$attributes]);
    $user->assignRole($role);

    return $user;
}

function mailAlertsOn(bool $on = true): void
{
    app(ChatService::class)->setEmailAlerts($on);
}

function mailRun(): int
{
    return app(ChatService::class)->emailUnread();
}

it('sends nothing while HR has the switch off, which is how it starts', function () {
    Notification::fake();
    $employee = mailUser('employee');
    $hr = mailUser('admin');
    app(ChatService::class)->send($employee, $hr, 'Hello');

    $this->travel(30)->minutes();

    expect(app(ChatService::class)->emailAlertsOn())->toBeFalse()->and(mailRun())->toBe(0);
    Notification::assertNotSentTo($employee, ChatUnreadEmailNotification::class);
});

it('emails an employee how many HR messages are unread, once, after ten minutes', function () {
    Notification::fake();
    mailAlertsOn();
    $employee = mailUser('employee');
    $other = mailUser('employee');
    $hr = mailUser('admin');
    $chat = app(ChatService::class);

    foreach (['One', 'Two', 'Three'] as $text) {
        $chat->send($employee, $hr, $text);
    }

    // Too soon: the employee may still read it live.
    $this->travel(9)->minutes();
    expect(mailRun())->toBe(0);

    $this->travel(2)->minutes();
    expect(mailRun())->toBe(1);
    Notification::assertSentTo($employee, ChatUnreadEmailNotification::class, fn ($n) => $n->count === 3);
    Notification::assertNotSentTo($other, ChatUnreadEmailNotification::class);
    Notification::assertNotSentTo($hr, ChatUnreadEmailNotification::class);

    // Still unread, even with a new message: no second email for the same unread run.
    $chat->send($employee, $hr, 'Four');
    $this->travel(20)->minutes();
    expect(mailRun())->toBe(0);
    Notification::assertSentToTimes($employee, ChatUnreadEmailNotification::class, 1);

    // Once the employee has read the chat, the next unread run gets its own email.
    $this->actingAs($employee)->get(route('chat.show'))->assertOk();
    $chat->send($employee, $hr, 'Five');
    $this->travel(11)->minutes();
    expect(mailRun())->toBe(1);
    Notification::assertSentToTimes($employee, ChatUnreadEmailNotification::class, 2);
    Notification::assertSentTo($employee, ChatUnreadEmailNotification::class, fn ($n) => $n->count === 1);
});

it('does not email an employee who has read the messages, or whose own reply came last', function () {
    Notification::fake();
    mailAlertsOn();
    $read = mailUser('employee');
    $replied = mailUser('employee');
    $hr = mailUser('admin');
    $chat = app(ChatService::class);

    $chat->send($read, $hr, 'Hello');
    $this->actingAs($read)->get(route('chat.show'));
    $chat->send($replied, $hr, 'Hello');
    $chat->send($replied, $replied, 'Thanks, noted');

    $this->travel(30)->minutes();

    expect(mailRun())->toBe(0);
    Notification::assertNotSentTo([$read, $replied], ChatUnreadEmailNotification::class);
});

it('counts only HR messages, not the employee\'s own replies in between', function () {
    Notification::fake();
    mailAlertsOn();
    $employee = mailUser('employee');
    $hr = mailUser('admin');
    $chat = app(ChatService::class);

    $chat->send($employee, $hr, 'Question');
    $chat->send($employee, $employee, 'Answer');
    $chat->send($employee, $hr, 'Follow-up');

    $this->travel(11)->minutes();
    mailRun();

    Notification::assertSentTo($employee, ChatUnreadEmailNotification::class, fn ($n) => $n->count === 1);
});

it('does not email someone who cannot sign in, and does not use up their turn', function () {
    Notification::fake();
    mailAlertsOn();
    $pending = mailUser('employee', ['is_approved' => false]);
    $unverified = mailUser('employee', ['email_verified_at' => null]);
    $inactive = mailUser('employee');
    EmployeeProfile::create(['user_id' => $inactive->id, 'employee_number' => 'DA-0001', 'employment_type' => 'cos', 'is_active' => false]);
    $hr = mailUser('admin');
    foreach ([$pending, $unverified, $inactive] as $person) {
        app(ChatService::class)->send($person, $hr, 'Hello');
    }

    $this->travel(30)->minutes();
    expect(mailRun())->toBe(0);
    Notification::assertNotSentTo([$pending, $unverified, $inactive], ChatUnreadEmailNotification::class);

    // Approved later: the waiting message is emailed then.
    $pending->update(['is_approved' => true]);
    expect(mailRun())->toBe(1);
    Notification::assertSentTo($pending, ChatUnreadEmailNotification::class);
});

it('sends the email once even if the command runs twice', function () {
    Notification::fake();
    mailAlertsOn();
    $employee = mailUser('employee');
    app(ChatService::class)->send($employee, mailUser('admin'), 'Hello');
    $this->travel(11)->minutes();

    $this->artisan('chat:email-unread')->assertSuccessful();
    $this->artisan('chat:email-unread')->assertSuccessful();

    Notification::assertSentToTimes($employee, ChatUnreadEmailNotification::class, 1);
    expect(ChatThread::firstOrFail()->employee_emailed_id)->toBeGreaterThan(0);
});

it('writes a short email that says how many and never shows the message text', function () {
    $employee = mailUser('employee', ['first_name' => 'Ana']);

    $three = (new ChatUnreadEmailNotification(3))->toMail($employee);
    expect($three->subject)->toBe('You have 3 unread messages from HR')
        ->and($three->greeting)->toBe('Hello, Ana!')
        ->and($three->introLines)->toContain('You have 3 unread messages from HR in the HRIS.')
        ->and($three->actionText)->toBe('Open Messages')
        ->and($three->actionUrl)->toBe(url('/messages'))
        ->and($three->salutation)->toBe('DA RFO 5 - HRIS');

    expect((new ChatUnreadEmailNotification(1))->toMail($employee)->subject)->toBe('You have 1 unread message from HR');
    expect((new ChatUnreadEmailNotification(2))->via($employee))->toBe(['mail']);
});

it('is scheduled every five minutes', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'chat:email-unread'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('*/5 * * * *');
});

it('lets only HR switch the emails on and off', function () {
    $hr = mailUser('admin');
    $superadmin = mailUser('superadmin');
    $employee = mailUser('employee');
    $applicant = mailUser('applicant');

    $this->get(route('admin.settings.chat.edit'))->assertRedirect(route('login'));
    $this->put(route('admin.settings.chat.update'), ['enabled' => true])->assertRedirect(route('login'));
    foreach ([$employee, $applicant] as $person) {
        $this->actingAs($person)->get(route('admin.settings.chat.edit'))->assertForbidden();
        $this->actingAs($person)->put(route('admin.settings.chat.update'), ['enabled' => true])->assertForbidden();
    }
    expect(app(ChatService::class)->emailAlertsOn())->toBeFalse();

    $this->actingAs($hr)->get(route('admin.settings.chat.edit'))->assertInertia(fn (Assert $page) => $page->component('Admin/ChatSettings/Index')->where('emailAlerts', false));

    $this->actingAs($hr)->put(route('admin.settings.chat.update'), ['enabled' => true])->assertRedirect();
    expect(app(ChatService::class)->emailAlertsOn())->toBeTrue();
    $this->actingAs($superadmin)->get(route('admin.settings.chat.edit'))->assertInertia(fn (Assert $page) => $page->where('emailAlerts', true));

    $this->actingAs($superadmin)->put(route('admin.settings.chat.update'), ['enabled' => false])->assertRedirect();
    expect(app(ChatService::class)->emailAlertsOn())->toBeFalse();
    expect(AppSetting::count())->toBe(1);

    $this->actingAs($hr)->put(route('admin.settings.chat.update'), ['enabled' => 'maybe'])->assertSessionHasErrors('enabled');
    $this->actingAs($hr)->put(route('admin.settings.chat.update'))->assertSessionHasErrors('enabled');
});

it('emails an applicant too when HR wrote to them and they have not read it', function () {
    Notification::fake();
    $applicant = mailUser('applicant');
    $hr = mailUser('admin');
    mailAlertsOn();
    app(ChatService::class)->send($applicant, $hr, 'Please upload your resume.');

    $this->travel(15)->minutes();

    expect(mailRun())->toBe(1);
    Notification::assertSentTo($applicant, ChatUnreadEmailNotification::class);
});
