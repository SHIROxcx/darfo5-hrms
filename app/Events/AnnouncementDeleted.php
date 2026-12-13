<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnnouncementDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly int $id) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('memos')];
    }

    public function broadcastAs(): string
    {
        return 'AnnouncementDeleted';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->id];
    }
}
