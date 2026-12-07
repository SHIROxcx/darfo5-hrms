<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An ID request was sent or moved on. It goes only to the private channels of the people concerned (HR, or the one
 * employee) and carries just the {message, url} the notification drawer reads.
 */
class IdRequestUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /** @param  list<int>  $userIds */
    public function __construct(
        public readonly array $userIds,
        private readonly string $message,
        private readonly string $url,
    ) {}

    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel("user.{$id}"), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return 'id-request-updated';
    }

    public function broadcastWith(): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
