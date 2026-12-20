<?php

namespace App\Console\Commands;

use App\Services\ChatService;
use Illuminate\Console\Command;

class EmailUnreadChats extends Command
{
    protected $signature = 'chat:email-unread';

    protected $description = 'Email employees who still have unread HR messages (only when HR has switched email alerts on)';

    public function handle(ChatService $chat): void
    {
        $sent = $chat->emailUnread();

        if ($sent > 0) {
            $this->info("Queued {$sent} chat email(s).");
        }
    }
}
