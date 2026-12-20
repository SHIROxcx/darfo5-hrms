<?php

namespace App\Services;

use App\Events\ChatMessageSent;
use App\Models\AppSetting;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\User;
use App\Notifications\ChatMessageNotification;
use App\Notifications\ChatUnreadEmailNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * The HR <-> employee chat: one thread per employee (or applicant), shared by every HR staff member (admin and superadmin).
 * `employee_id` is the id of the person HR talks with, whether employee or applicant; it keeps the same chat when an applicant is hired.
 * Who may use it is decided by the routes (see routes/web.php); this class only does the work.
 */
class ChatService
{
    public const MAX_LENGTH = 2000;

    /** The `app_settings` key of the switch HR uses to turn the unread-message emails on or off. */
    public const EMAIL_SETTING = 'chat.email_unread';

    /** How long an HR message may stay unread before the employee is emailed (a burst of messages becomes one email). */
    public const EMAIL_AFTER_MINUTES = 10;

    private const PAGE_SIZE = 50;

    private const MAX_PAGE = 500;

    public function employeeUrl(): string
    {
        return route('chat.show', absolute: false);
    }

    public function hrUrl(int $employeeId): string
    {
        return route('admin.chat.show', $employeeId, false);
    }

    public function emailAlertsOn(): bool
    {
        return AppSetting::flag(self::EMAIL_SETTING);
    }

    public function setEmailAlerts(bool $on): void
    {
        AppSetting::setFlag(self::EMAIL_SETTING, $on);
    }

    /**
     * Emails each employee who still has unread HR messages ("You have 3 unread messages from HR"), once per unread run:
     * not again until they have read the chat. Only when HR switched alerts on, only for messages older than
     * EMAIL_AFTER_MINUTES (so an employee who reads them live is never emailed), and only for people who can sign in.
     * Run by the scheduler (`chat:email-unread`). Returns how many emails were queued.
     */
    public function emailUnread(): int
    {
        if (! $this->emailAlertsOn()) {
            return 0;
        }

        $sent = 0;

        ChatThread::query()
            ->unreadForEmployee()
            ->whereColumn('employee_emailed_id', '<=', 'employee_read_id')
            ->where('last_message_at', '<=', now()->subMinutes(self::EMAIL_AFTER_MINUTES))
            ->with('employee.employeeProfile')
            ->chunkById(100, function ($threads) use (&$sent) {
                foreach ($threads as $thread) {
                    $employee = $thread->employee;

                    if (! $employee || ! $employee->is_approved || $employee->email_verified_at === null
                        || $employee->employeeProfile?->is_active === false) {
                        continue;
                    }

                    // Claim the chat first, so two runs at the same moment cannot both send.
                    $claimed = ChatThread::whereKey($thread->id)
                        ->whereColumn('employee_emailed_id', '<=', 'employee_read_id')
                        ->update(['employee_emailed_id' => $thread->last_hr_message_id]);

                    if (! $claimed) {
                        continue;
                    }

                    // HR's messages after the last one the employee read (a deleted staff account's have no sender).
                    $unread = ChatMessage::where('chat_thread_id', $thread->id)
                        ->where('id', '>', $thread->employee_read_id)
                        ->where(fn ($q) => $q->whereNull('sender_id')->orWhere('sender_id', '!=', $thread->employee_id))
                        ->count();

                    $employee->notify(new ChatUnreadEmailNotification(max($unread, 1)));
                    $sent++;
                }
            });

        return $sent;
    }

    /** Employees and applicants have a chat with HR; HR staff do not (they are the other side). */
    public function hasChat(User $user): bool
    {
        return $user->hasAnyRole(['employee', 'applicant']);
    }

    private function isHr(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'superadmin']);
    }

    /** How many chats are waiting for this person: HR counts chats with an unread employee message, an employee 0 or 1. */
    public function unreadCountFor(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        if ($this->isHr($user)) {
            return ChatThread::unreadForHr()->count();
        }

        return $this->hasChat($user)
            ? ChatThread::where('employee_id', $user->id)->unreadForEmployee()->count()
            : 0;
    }

    /**
     * Saves a message and tells the other side: a bell entry (only if they had nothing unread in this chat) and a live
     * push. The message is saved even when the live server is down.
     *
     * @param  User  $sender  the employee, or the HR staff member answering them
     */
    public function send(User $employee, User $sender, string $body): ChatMessage
    {
        $fromEmployee = $sender->is($employee);

        [$message, $newUnread] = DB::transaction(function () use ($employee, $sender, $body, $fromEmployee) {
            $thread = ChatThread::createOrFirst(['employee_id' => $employee->id]);
            // One send at a time per chat, so "was it unread before this message?" cannot be answered twice.
            $thread = ChatThread::whereKey($thread->id)->lockForUpdate()->firstOrFail();

            $newUnread = ! ($fromEmployee ? $thread->hrHasUnread() : $thread->employeeHasUnread());

            $message = $thread->messages()->create(['sender_id' => $sender->id, 'body' => $body]);

            $thread->forceFill([
                'last_message_at' => $message->created_at,
                'last_preview' => Str::limit(preg_replace('/\s+/', ' ', $body), 150),
                'last_from_employee' => $fromEmployee,
                // Answering a chat means its owner has seen what came before.
                ...($fromEmployee
                    ? ['last_employee_message_id' => $message->id, 'employee_read_id' => $thread->last_hr_message_id]
                    : ['last_hr_message_id' => $message->id, 'hr_read_id' => $thread->last_employee_message_id]),
            ])->save();

            return [$message, $newUnread];
        });

        $this->tellOtherSide($employee, $fromEmployee, $newUnread);

        return $message;
    }

    private function tellOtherSide(User $employee, bool $fromEmployee, bool $newUnread): void
    {
        $name = trim($employee->first_name.' '.$employee->last_name) ?: $employee->email;
        $employeeUrl = $this->employeeUrl();
        $hrUrl = $this->hrUrl($employee->id);

        if ($newUnread) {
            if ($fromEmployee) {
                // HR staff who still have an older unread bell entry for this chat do not get a second one.
                $alreadyNotified = DatabaseNotification::where('type', ChatMessageNotification::class)
                    ->where('data->url', $hrUrl)->whereNull('read_at')->pluck('notifiable_id');

                Notification::send(
                    User::role(['admin', 'superadmin'])->whereNotIn('id', $alreadyNotified)->get(),
                    new ChatMessageNotification("{$name} sent a message to HR.", $hrUrl),
                );
            } else {
                $employee->notify(new ChatMessageNotification('You have a new message from HR.', $employeeUrl));
            }
        }

        // The message is already saved: a live server that is down only means the other side sees it after a reload.
        try {
            ChatMessageSent::dispatch($employee->id, $name, $fromEmployee ? 'employee' : 'hr', $newUnread, $employeeUrl, $hrUrl);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Marks this chat read for one side (the employee, or HR as a whole) and clears the viewer's bell entry for it.
     * A browser pre-loading a page (Purpose: prefetch) is not a person reading it, so that does nothing.
     */
    public function markReadOnView(Request $request, User $employee, User $viewer): void
    {
        if ($request->header('Purpose') === 'prefetch') {
            return;
        }

        $column = $viewer->is($employee) ? ['employee_read_id', 'last_hr_message_id'] : ['hr_read_id', 'last_employee_message_id'];

        ChatThread::where('employee_id', $employee->id)->update([$column[0] => DB::raw($column[1])]);

        $viewer->unreadNotifications()
            ->where('type', ChatMessageNotification::class)
            ->where('data->url', $viewer->is($employee) ? $this->employeeUrl() : $this->hrUrl($employee->id))
            ->update(['read_at' => now()]);
    }

    /** How many messages to show: the newest 50, or more when the person asks for earlier ones. */
    public function limitFrom(Request $request): int
    {
        return max(self::PAGE_SIZE, min((int) $request->query('limit', self::PAGE_SIZE), self::MAX_PAGE));
    }

    /**
     * The newest $limit messages of an employee's chat, oldest first, and whether there are earlier ones.
     *
     * @return array{messages: list<array<string, mixed>>, hasMore: bool, limit: int}
     */
    public function messagesFor(User $employee, int $limit): array
    {
        $thread = ChatThread::where('employee_id', $employee->id)->first();

        $rows = $thread
            ? $thread->messages()->with('sender:id,first_name,last_name')->latest('id')->limit($limit + 1)->get()
            : collect();

        return [
            'messages' => $rows->take($limit)->reverse()->values()->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'from' => $m->sender_id === $employee->id ? 'employee' : 'hr',
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender_id === $employee->id ? null : (trim($m->sender?->first_name.' '.$m->sender?->last_name) ?: 'HR'),
                'body' => $m->body,
                'created_at' => $m->created_at->toIso8601String(),
            ])->all(),
            'hasMore' => $rows->count() > $limit,
            'limit' => $limit,
        ];
    }

    /** Every word typed must be in the first, middle or last name, so "ana reyes" finds Ana Reyes. */
    private function matchName(Builder $query, string $search): void
    {
        foreach (array_slice(array_filter(preg_split('/\s+/', trim($search))), 0, 4) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($w) => $w->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)->orWhere('middle_name', 'like', $like));
        }
    }

    /**
     * People matching a name typed in HR's search who have no chat yet, so HR can start one without opening a profile:
     * employees (up to 10) and applicants (up to 10). Someone who cannot sign in yet (waiting for approval, email not
     * verified, revoked, inactive) is listed too, with a note saying so, so a search never looks as if the person does
     * not exist.
     *
     * @return array{people: list<array<string, mixed>>}
     */
    public function findPeople(string $search): array
    {
        $employees = User::role('employee')
            ->whereNotExists(fn ($q) => $q->from('chat_threads')->whereColumn('chat_threads.employee_id', 'users.id'))
            ->tap(fn ($q) => $this->matchName($q, $search))
            ->with('employeeProfile:user_id,employee_number,position,division,is_active')
            ->orderByDesc('is_approved')->orderBy('last_name')->orderBy('first_name')->limit(10)->get();

        $applicants = User::role('applicant')
            ->whereNotExists(fn ($q) => $q->from('chat_threads')->whereColumn('chat_threads.employee_id', 'users.id'))
            ->tap(fn ($q) => $this->matchName($q, $search))
            ->orderBy('last_name')->orderBy('first_name')->limit(10)->get();

        return [
            'people' => $employees->map(fn (User $u) => [
                'id' => $u->id,
                'name' => trim($u->first_name.' '.$u->last_name),
                'photo' => $u->photo,
                'applicant' => false,
                // What HR checks to be sure it is the right person; the Profile button on the chat confirms the rest.
                'detail' => implode(' · ', array_filter([$u->employeeProfile?->employee_number, $u->employeeProfile?->position, $u->employeeProfile?->division])) ?: 'No position recorded',
                // Why they cannot read a message yet (null when they can). The chat still opens: they see it once they can sign in.
                'note' => match (true) {
                    $u->email_verified_at === null => 'Has not verified their email yet',
                    $u->isRevoked() => 'Access was revoked',
                    ! $u->is_approved => 'Waiting for approval',
                    $u->employeeProfile?->is_active === false => 'Account is inactive',
                    default => null,
                },
            ])->concat($applicants->map(fn (User $u) => [
                'id' => $u->id,
                'name' => trim($u->first_name.' '.$u->last_name),
                'photo' => $u->photo,
                'applicant' => true,
                // An applicant has no number or position yet; the email tells two people with one name apart.
                'detail' => 'Applicant · '.$u->email,
                'note' => match (true) {
                    $u->email_verified_at === null => 'Has not verified their email yet',
                    $u->isRevoked() => 'Access was revoked',
                    default => null,
                },
            ]))->all(),
        ];
    }

    /** HR's list of chats, newest first, optionally narrowed by the employee's name. */
    public function inbox(?string $search): LengthAwarePaginator
    {
        return ChatThread::query()
            ->with('employee:id,first_name,last_name,photo', 'employee.roles:id,name')
            ->when($search, fn ($q) => $q->whereHas('employee', fn ($u) => $this->matchName($u, $search)))
            ->orderByDesc('last_message_at')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (ChatThread $t) => [
                'employee_id' => $t->employee_id,
                'name' => trim($t->employee->first_name.' '.$t->employee->last_name),
                'photo' => $t->employee->photo,
                'applicant' => $t->employee->roles->contains('name', 'applicant'),
                'preview' => $t->last_preview,
                'last_from_employee' => $t->last_from_employee,
                'last_message_at' => $t->last_message_at?->toIso8601String(),
                'unread' => $t->hrHasUnread(),
            ]);
    }
}
