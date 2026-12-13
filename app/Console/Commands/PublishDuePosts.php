<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\Memo;
use App\Services\AnnouncementService;
use App\Services\MemoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishDuePosts extends Command
{
    protected $signature = 'posts:publish-due';

    protected $description = 'Publish the memos and announcements whose scheduled time has come';

    public function handle(MemoService $memos, AnnouncementService $announcements): void
    {
        // Each post on its own: one that fails is logged and tried again next minute, and the rest still go out.
        foreach (Memo::where('status', Memo::STATUS_DRAFT)->where('publish_at', '<=', now())->get() as $memo) {
            try {
                // The publisher is whoever set the time, even if someone else has edited the memo since.
                $by = $memo->events()->where('action', 'scheduled')->latest('id')->first()?->user;
                $memos->publish($memo, $by, scheduled: true);
            } catch (Throwable $e) {
                Log::error("Scheduled memo {$memo->id} was not published: ".$e->getMessage());
            }
        }

        foreach (Announcement::where('publish_at', '<=', now())->get() as $announcement) {
            try {
                $announcements->publish($announcement, scheduled: true);
            } catch (Throwable $e) {
                Log::error("Scheduled announcement {$announcement->id} was not published: ".$e->getMessage());
            }
        }
    }
}
