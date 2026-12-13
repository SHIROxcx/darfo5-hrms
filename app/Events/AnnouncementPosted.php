<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnnouncementPosted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $announcement;

    public function __construct(array $announcement)
    {
        $this->announcement = $announcement;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('memos'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'AnnouncementPosted';
    }

    public function broadcastWith(): array
    {
        return ['announcement' => $this->announcement];
    }
}
