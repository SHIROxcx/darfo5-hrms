<?php

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Notifications\ChatMessageNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// The HR <-> employee chat: one chat per employee or applicant, shared by all HR staff.

function chatUser(string $role, array $attributes = []): User
{
    foreach (['admin', 'superadmin', 'employee', 'applicant'] as $name) {
        Role::findOrCreate($name);
    }

    $user = User::factory()->create(['is_approved' => true, 'email_verified_at' => now(), ...$attributes]);
    $user->assignRole($role);

    return $user;
}

function chatSay(User $employee, User $from, string $body): ChatMessage
{
    return app(App\Services\ChatService::class)->send($employee, $from, $body);
}

function chatBell(User $user): int
{
    return $user->notifications()->where('type', ChatMessageNotification::class)->count();
}

it('turns away guests and the wrong side', function () {
    $employee = chatUser('employee');
    $hr = chatUser('admin');
    $applicant = chatUser('applicant');

    $this->get(route('chat.show'))->assertRedirect(route('login'));
    $this->get(route('admin.chat.index'))->assertRedirect(route('login'));

    // An applicant has their own chat with HR, but never HR's inbox, nor anyone else's chat.
    foreach ([
        ['get', route('admin.chat.index')], ['get', route('admin.chat.show', $employee)],
        ['post', route('admin.chat.store', $employee)],
    ] as [$method, $url]) {
        $this->actingAs($applicant)->{$method}($url, ['body' => 'hi'])->assertForbidden();
    }

    // HR has no chat of their own, and an employee cannot open HR's inbox or another employee's chat.
    $this->actingAs($hr)->get(route('chat.show'))->assertForbidden();
    $this->actingAs($hr)->post(route('chat.store'), ['body' => 'hi'])->assertForbidden();
    $this->actingAs($employee)->get(route('admin.chat.index'))->assertForbidden();
    $this->actingAs($employee)->get(route('admin.chat.show', $employee))->assertForbidden();
    $this->actingAs($employee)->post(route('admin.chat.store', $employee), ['body' => 'hi'])->assertForbidden();

    expect(ChatMessage::count())->toBe(0);
});

it('lets an employee write to HR, tells every HR account once, and keeps the text off the live push', function () {
    Event::fake([ChatMessageSent::class]);
    $employee = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Reyes']);
    $hrA = chatUser('admin');
    $hrB = chatUser('superadmin');

    $this->actingAs($employee)->post(route('chat.store'), ['body' => '  Good morning  '])->assertRedirect(route('chat.show'));
    $this->actingAs($employee)->post(route('chat.store'), ['body' => 'Are you there?'])->assertRedirect(route('chat.show'));

    $thread = ChatThread::where('employee_id', $employee->id)->firstOrFail();
    expect($thread->messages()->pluck('body')->all())->toBe(['Good morning', 'Are you there?'])
        ->and($thread->last_preview)->toBe('Are you there?')
        ->and($thread->last_from_employee)->toBeTrue()
        ->and($thread->hrHasUnread())->toBeTrue()
        ->and($thread->employeeHasUnread())->toBeFalse();

    // One bell entry per HR account for the whole unread run, none for the sender.
    expect(chatBell($hrA))->toBe(1)->and(chatBell($hrB))->toBe(1)->and(chatBell($employee))->toBe(0);
    expect($hrA->notifications()->first()->data)->toBe(['message' => 'Ana Reyes sent a message to HR.', 'url' => route('admin.chat.show', $employee, false)]);

    Event::assertDispatchedTimes(ChatMessageSent::class, 2);
    Event::assertDispatched(ChatMessageSent::class, fn ($e) => $e->employeeId === $employee->id
        && $e->payload['from'] === 'employee' && $e->payload['new_unread'] === true
        && ! str_contains(json_encode($e->payload), 'Good morning'));
    Event::assertDispatched(ChatMessageSent::class, fn ($e) => $e->payload['new_unread'] === false);
});

it('lets HR answer, names the staff member, and tells only that employee', function () {
    $employee = chatUser('employee');
    $other = chatUser('employee');
    $hr = chatUser('admin', ['first_name' => 'Maria', 'last_name' => 'Santos']);

    $this->actingAs($hr)->post(route('admin.chat.store', $employee), ['body' => 'Please submit your PDS.'])
        ->assertRedirect(route('admin.chat.show', $employee));

    expect(chatBell($employee))->toBe(1)->and(chatBell($other))->toBe(0)->and(chatBell($hr))->toBe(0);
    expect($employee->notifications()->first()->data)->toBe(['message' => 'You have a new message from HR.', 'url' => '/messages']);

    $this->actingAs($employee)->get(route('chat.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Employee/Chat/Index')
        ->has('messages', 1)
        ->where('messages.0.from', 'hr')
        ->where('messages.0.sender_name', 'Maria Santos')
        ->where('messages.0.body', 'Please submit your PDS.')
        ->where('hasMore', false));

    // Another employee's page never shows this chat.
    $this->actingAs($other)->get(route('chat.show'))->assertInertia(fn (Assert $page) => $page->has('messages', 0));
});

it('marks a chat read for the side that opens it, and clears that person\'s bell entry', function () {
    $employee = chatUser('employee');
    $hrA = chatUser('admin');
    $hrB = chatUser('admin');

    chatSay($employee, $employee, 'Hello HR');
    chatSay($employee, $hrA, 'Hello back');

    $thread = ChatThread::firstOrFail();
    // Answering counts as having read what came before.
    expect($thread->hrHasUnread())->toBeFalse()->and($thread->employeeHasUnread())->toBeTrue();

    $this->actingAs($employee)->get(route('chat.show'))->assertOk();
    expect($thread->fresh()->employeeHasUnread())->toBeFalse()
        ->and($employee->unreadNotifications()->count())->toBe(0);

    chatSay($employee, $employee, 'One more thing');
    expect($thread->fresh()->hrHasUnread())->toBeTrue()->and($hrB->unreadNotifications()->count())->toBe(1);

    // The inbox does not mark anything read; opening the chat does, for all of HR, and clears the opener's bell entry.
    $this->actingAs($hrB)->get(route('admin.chat.index'))->assertOk();
    expect($thread->fresh()->hrHasUnread())->toBeTrue();

    $this->actingAs($hrB)->get(route('admin.chat.show', $employee))->assertOk();
    expect($thread->fresh()->hrHasUnread())->toBeFalse()->and($hrB->unreadNotifications()->count())->toBe(0);
});

it('does not count a pre-loaded page as read', function () {
    $employee = chatUser('employee');
    $hr = chatUser('admin');
    chatSay($employee, $hr, 'Hi');

    $this->actingAs($employee)->get(route('chat.show'), ['Purpose' => 'prefetch'])->assertOk();
    expect(ChatThread::firstOrFail()->employeeHasUnread())->toBeTrue();

    $this->actingAs($employee)->get(route('chat.show'))->assertOk();
    expect(ChatThread::firstOrFail()->employeeHasUnread())->toBeFalse();
});

it('does not give the same HR account a second bell entry while one is still unread', function () {
    $employee = chatUser('employee');
    $hrA = chatUser('admin');
    $hrB = chatUser('admin');

    chatSay($employee, $employee, 'First');
    // HR A opens it (read for everyone); the employee writes again. HR B never opened the first bell entry.
    $this->actingAs($hrA)->get(route('admin.chat.show', $employee));
    chatSay($employee, $employee, 'Second');

    expect(chatBell($hrA))->toBe(2)->and(chatBell($hrB))->toBe(1)
        ->and($hrB->unreadNotifications()->count())->toBe(1);
});

it('shares how many chats are waiting: HR counts chats, an employee 0 or 1', function () {
    $a = chatUser('employee');
    $b = chatUser('employee');
    $hr = chatUser('admin');
    chatSay($a, $a, 'one');
    chatSay($b, $b, 'two');
    chatSay($b, $b, 'three');
    chatSay($a, $hr, 'reply to a');

    $this->actingAs($hr)->get(route('admin.chat.index'))->assertInertia(fn (Assert $page) => $page->where('unreadChatCount', 1));
    $this->actingAs($a)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('unreadChatCount', 1));
    $this->actingAs($b)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('unreadChatCount', 0));
});

it('refuses empty, blank and over-long messages', function () {
    $employee = chatUser('employee');
    $hr = chatUser('admin');

    foreach (['', '   ', str_repeat('a', 2001)] as $body) {
        $this->actingAs($employee)->post(route('chat.store'), ['body' => $body])->assertSessionHasErrors('body');
        $this->actingAs($hr)->post(route('admin.chat.store', $employee), ['body' => $body])->assertSessionHasErrors('body');
    }

    $this->actingAs($employee)->post(route('chat.store'), ['body' => str_repeat('a', 2000)])->assertSessionDoesntHaveErrors();
    expect(ChatMessage::count())->toBe(1);
});

it('allows 10 messages a minute and then slows the sender down', function () {
    $employee = chatUser('employee');
    chatUser('admin');

    foreach (range(1, 10) as $i) {
        $this->actingAs($employee)->post(route('chat.store'), ['body' => "m{$i}"])->assertRedirect();
    }

    $this->actingAs($employee)->post(route('chat.store'), ['body' => 'too many'])->assertStatus(429);
    expect(ChatMessage::count())->toBe(10);
});

it('stops one account at 200 messages a day, even when each minute stays under its limit', function () {
    $applicant = chatUser('applicant');
    chatUser('admin');

    foreach (range(1, 200) as $i) {
        // a fresh minute each time, so only the daily counter is being tested
        RateLimiter::clear(sha1((string) $applicant->id));
        $this->actingAs($applicant)->post(route('chat.store'), ['body' => "m{$i}"])->assertRedirect();
    }

    RateLimiter::clear(sha1((string) $applicant->id));
    $this->actingAs($applicant)->post(route('chat.store'), ['body' => 'one too many'])->assertStatus(429);
    expect(ChatMessage::count())->toBe(200);
});

it('keeps the message when the live server is down', function () {
    $employee = chatUser('employee');
    chatUser('admin');
    Event::listen(ChatMessageSent::class, fn () => throw new RuntimeException('Reverb is down'));

    $this->actingAs($employee)->post(route('chat.store'), ['body' => 'Still saved'])->assertRedirect(route('chat.show'));

    expect(ChatMessage::where('body', 'Still saved')->exists())->toBeTrue();
});

it('shows HR an inbox, newest first, with unread flags, search and only the fields it needs', function () {
    $hr = chatUser('superadmin');
    $ana = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Reyes']);
    $ben = chatUser('employee', ['first_name' => 'Ben', 'last_name' => 'Cruz']);
    chatUser('employee', ['first_name' => 'Nobody', 'last_name' => 'Chatted']);

    chatSay($ana, $ana, 'From Ana');
    $this->travel(5)->minutes();
    chatSay($ben, $ben, 'From Ben');
    chatSay($ben, $hr, 'Reply to Ben');

    $this->actingAs($hr)->get(route('admin.chat.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Chat/Index')
        ->has('threads', 2)
        ->where('threads.0.employee_id', $ben->id)
        ->where('threads.0.preview', 'Reply to Ben')
        ->where('threads.0.last_from_employee', false)
        ->where('threads.0.unread', false)
        ->where('threads.1.employee_id', $ana->id)
        ->where('threads.1.unread', true)
        ->where('threads.0', fn ($row) => collect($row)->keys()->sort()->values()->all() === collect([
            'employee_id', 'name', 'photo', 'applicant', 'preview', 'last_from_employee', 'last_message_at', 'unread',
        ])->sort()->values()->all())
        ->where('active', null));

    $this->actingAs($hr)->get(route('admin.chat.index', ['q' => 'reye']))->assertInertia(fn (Assert $page) => $page
        ->has('threads', 1)->where('threads.0.employee_id', $ana->id)->where('q', 'reye'));
});

it('opens an employee\'s chat for HR, even before anyone has written', function () {
    $hr = chatUser('admin');
    $employee = chatUser('employee', ['first_name' => 'Cara', 'last_name' => 'Lim']);
    EmployeeProfile::create(['user_id' => $employee->id, 'employee_number' => 'DA-0009', 'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'ORD']);

    $this->actingAs($hr)->get(route('admin.chat.show', $employee))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Chat/Index')
        ->where('active.employee.id', $employee->id)
        ->where('active.employee.name', 'Cara Lim')
        ->where('active.employee.position', 'Agriculturist I')
        ->has('active.messages', 0)
        ->where('active.hasMore', false));

    expect(ChatThread::count())->toBe(0);
});

it('answers 404 when HR opens or writes to someone who has no chat, like another HR account', function () {
    $hr = chatUser('admin');
    $otherHr = chatUser('admin');

    foreach ([$otherHr] as $person) {
        $this->actingAs($hr)->get(route('admin.chat.show', $person))->assertNotFound();
        $this->actingAs($hr)->post(route('admin.chat.store', $person), ['body' => 'hi'])->assertNotFound();
    }

    expect(ChatMessage::count())->toBe(0);
});

it('shows the newest 50 messages and lets the person ask for earlier ones', function () {
    $employee = chatUser('employee');
    $hr = chatUser('admin');
    foreach (range(1, 60) as $i) {
        chatSay($employee, $employee, "msg {$i}");
    }

    $this->actingAs($employee)->get(route('chat.show'))->assertInertia(fn (Assert $page) => $page
        ->has('messages', 50)->where('messages.0.body', 'msg 11')->where('messages.49.body', 'msg 60')
        ->where('hasMore', true)->where('limit', 50));

    $this->actingAs($employee)->get(route('chat.show', ['limit' => 100]))->assertInertia(fn (Assert $page) => $page
        ->has('messages', 60)->where('hasMore', false)->where('limit', 100));

    // A silly limit is held between 50 and 500.
    $this->actingAs($hr)->get(route('admin.chat.show', [$employee, 'limit' => 999999]))->assertInertia(fn (Assert $page) => $page
        ->has('active.messages', 60)->where('active.limit', 500));
});

it('keeps a staff member\'s messages, as plain "HR", when their account is deleted', function () {
    $employee = chatUser('employee');
    $hr = chatUser('admin', ['first_name' => 'Gone', 'last_name' => 'Staff']);
    chatSay($employee, $hr, 'Old answer');

    $hr->delete();

    $this->actingAs($employee)->get(route('chat.show'))->assertInertia(fn (Assert $page) => $page
        ->where('messages.0.body', 'Old answer')->where('messages.0.from', 'hr')->where('messages.0.sender_name', 'HR'));
});

it('shows the Message button only to HR looking at an employee\'s profile', function () {
    $hr = chatUser('admin');
    $employee = chatUser('employee');
    $applicant = chatUser('applicant');

    $this->actingAs($hr)->get(route('profile.show.user', $employee->id))->assertInertia(fn (Assert $page) => $page->where('canMessage', true));
    $this->actingAs($hr)->get(route('profile.show.user', $applicant->id))->assertInertia(fn (Assert $page) => $page->where('canMessage', false));
    $this->actingAs($hr)->get(route('profile.show'))->assertInertia(fn (Assert $page) => $page->where('canMessage', false));
    $this->actingAs($employee)->get(route('profile.show'))->assertInertia(fn (Assert $page) => $page->where('canMessage', false));
});

it('lets HR find an employee with no chat yet by name, to start one without opening the profile', function () {
    $hr = chatUser('admin');
    $ana = chatUser('employee', ['first_name' => 'Ana', 'middle_name' => 'Dela', 'last_name' => 'Reyes']);
    EmployeeProfile::create(['user_id' => $ana->id, 'employee_number' => 'DA-0101', 'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'ORD']);
    $noProfile = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Bautista']);
    $chatted = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Chatted']);
    chatSay($chatted, $chatted, 'hello');
    $pending = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Notyet', 'is_approved' => false]);
    $unverified = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Unverified', 'is_approved' => false, 'email_verified_at' => null]);
    $revoked = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Revoked', 'is_approved' => false, 'access_revoked_at' => now()]);
    $inactive = chatUser('employee', ['first_name' => 'Ana', 'last_name' => 'Inactive']);
    EmployeeProfile::create(['user_id' => $inactive->id, 'employee_number' => 'DA-0102', 'employment_type' => 'cos', 'is_active' => false]);
    chatUser('admin', ['first_name' => 'Ana', 'last_name' => 'Staff']);
    $applicant = chatUser('applicant', ['first_name' => 'Ana', 'last_name' => 'Applicant']);

    $this->actingAs($hr)->get(route('admin.chat.index', ['q' => 'ana']))->assertOk()->assertInertia(fn (Assert $page) => $page
        // Every employee without a chat is found, the ones who can sign in first; the one with a chat is in the chat list instead.
        ->has('people', 7)
        ->where('people.0.name', 'Ana Bautista')
        ->where('people.0.detail', 'No position recorded')
        ->where('people.0.note', null)
        ->where('people.1.id', $inactive->id)->where('people.1.note', 'Account is inactive')
        ->where('people.2.id', $ana->id)
        ->where('people.2.name', 'Ana Reyes')
        ->where('people.2.detail', 'DA-0101 · Agriculturist I · ORD')
        ->where('people.2.note', null)
        // The ones who cannot sign in yet are listed with the reason, so the search never looks as if they do not exist.
        ->where('people', fn ($people) => collect($people)->pluck('note', 'id')->only([$pending->id, $unverified->id, $revoked->id])->all() == [
            $pending->id => 'Waiting for approval', $unverified->id => 'Has not verified their email yet', $revoked->id => 'Access was revoked',
        ])
        ->has('threads', 1)->where('threads.0.employee_id', $chatted->id)
        // An applicant is listed after the employees, tagged, with their email to tell two people of one name apart.
        ->where('people.6.id', $applicant->id)->where('people.6.applicant', true)->where('people.6.note', null)
        ->where('people.6.detail', 'Applicant · '.$applicant->email)
        ->where('people.0.applicant', false));

    // Words in any order, across first, middle and last name.
    $this->actingAs($hr)->get(route('admin.chat.index', ['q' => 'reyes dela ana']))->assertInertia(fn (Assert $page) => $page
        ->has('people', 1)->where('people.0.id', $ana->id)->has('threads', 0));

    // Nothing typed, nothing listed; a person's own chat page keeps the list as typed.
    $this->actingAs($hr)->get(route('admin.chat.index'))->assertInertia(fn (Assert $page) => $page->has('people', 0));
    $this->actingAs($hr)->get(route('admin.chat.show', [$ana, 'q' => 'ana']))->assertInertia(fn (Assert $page) => $page
        ->where('active.employee.id', $ana->id)->has('people', 7));

    // The chat opens for an employee who cannot sign in yet too: they see it once they can.
    $this->actingAs($hr)->post(route('admin.chat.store', $pending), ['body' => 'Please bring your ID.'])->assertRedirect();
    expect(ChatMessage::where('body', 'Please bring your ID.')->exists())->toBeTrue();
});

it('holds the list of people found to 10 employees, and survives an odd search', function () {
    $hr = chatUser('admin');
    foreach (range(1, 12) as $i) {
        chatUser('employee', ['first_name' => 'Zed', 'last_name' => 'Person'.str_pad($i, 2, '0', STR_PAD_LEFT)]);
    }

    $this->actingAs($hr)->get(route('admin.chat.index', ['q' => 'zed']))->assertInertia(fn (Assert $page) => $page
        ->has('people', 10)->where('people.0.name', 'Zed Person01'));

    // % and _ are plain letters in a search, and ?q[]= must not crash the page.
    $this->actingAs($hr)->get(route('admin.chat.index', ['q' => '%']))->assertOk()->assertInertia(fn (Assert $page) => $page->has('people', 0));
    $this->actingAs($hr)->get('/admin/messages?q[]=x')->assertOk()->assertInertia(fn (Assert $page) => $page->where('q', ''));
});

it('gives an applicant the same chat with HR: either side can write first, and the chat survives the hire', function () {
    $hr = chatUser('admin');
    $applicant = chatUser('applicant', ['first_name' => 'Ben', 'last_name' => 'Cruz']);
    $other = chatUser('applicant', ['first_name' => 'Dina', 'last_name' => 'Lopez']);

    // The applicant writes first: HR is told once, and the inbox marks the chat as an applicant's.
    $this->actingAs($applicant)->get(route('chat.show'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Employee/Chat/Index'));
    $this->actingAs($applicant)->post(route('chat.store'), ['body' => 'Is my PDS complete?'])->assertRedirect(route('chat.show'));
    expect(chatBell($hr))->toBe(1);
    $this->actingAs($hr)->get(route('admin.chat.index'))->assertInertia(fn (Assert $page) => $page
        ->where('unreadChatCount', 1)->has('threads', 1)->where('threads.0.applicant', true)->where('threads.0.name', 'Ben Cruz'));

    // HR answers from the same chat; the applicant has a bell entry and a menu count, and opening the chat clears both.
    $this->actingAs($hr)->get(route('admin.chat.show', $applicant))->assertInertia(fn (Assert $page) => $page
        ->where('active.employee.applicant', true)->has('active.messages', 1));
    $this->actingAs($hr)->post(route('admin.chat.store', $applicant), ['body' => 'Yes, thank you.'])->assertRedirect();
    expect(chatBell($applicant))->toBe(1);
    $this->actingAs($applicant)->get(route('dashboard'))->assertRedirect();
    $this->actingAs($applicant)->get(route('chat.show'))->assertInertia(fn (Assert $page) => $page
        ->has('messages', 2)->where('messages.1.from', 'hr')->where('unreadChatCount', 0));
    expect($applicant->unreadNotifications()->count())->toBe(0);

    // HR may also start a chat with an applicant who has never written, from the search.
    $this->actingAs($hr)->get(route('admin.chat.index', ['q' => 'lopez']))->assertInertia(fn (Assert $page) => $page
        ->where('people.0.id', $other->id)->where('people.0.applicant', true));
    $this->actingAs($hr)->post(route('admin.chat.store', $other), ['body' => 'Please upload your resume.'])->assertRedirect();
    expect(chatBell($other))->toBe(1);

    // Hired: the person becomes an employee and still sees the same chat.
    $applicant->syncRoles(['employee']);
    $this->actingAs($applicant)->get(route('chat.show'))->assertInertia(fn (Assert $page) => $page->has('messages', 2));
    $this->actingAs($hr)->get(route('admin.chat.index'))->assertInertia(fn (Assert $page) => $page->has('threads', 2));
    expect(ChatThread::where('employee_id', $applicant->id)->count())->toBe(1);
});
