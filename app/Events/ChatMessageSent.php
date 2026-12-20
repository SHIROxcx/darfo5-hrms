<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A chat message was sent. Goes to the employee's own channel and to HR's channel; both are private and already
 * authorized in routes/channels.php, so the chat needs no channel of its own.
 *
 * The payload never carries the message text: open chat pages reload their messages from the server, which also checks
 * who may read them. `new_unread` is true when the person on the other side had nothing unread before this message
 * (the same moment the bell entry is created). `for_employee` / `for_hr` is the bell text and link for each side.
 */
class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $payload;

    public function __construct(
        public int $employeeId,
        string $employeeName,
        string $from,
        bool $newUnread,
        string $employeeUrl,
        string $hrUrl,
    ) {
        $this->payload = [
            'employee_id' => $employeeId,
            'from' => $from,
            'new_unread' => $newUnread,
            'for_employee' => ['message' => 'You have a new message from HR.', 'url' => $employeeUrl],
            'for_hr' => ['message' => "{$employeeName} sent a message to HR.", 'url' => $hrUrl],
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.'.$this->employeeId),
            new PrivateChannel('admin.notifications'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat-message';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
