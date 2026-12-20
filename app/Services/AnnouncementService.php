<?php

namespace App\Services;

use App\Events\AnnouncementPosted;
use App\Models\Announcement;
use App\Models\RecordEvent;
use App\Models\User;
use App\Notifications\AnnouncementEmailNotification;
use App\Notifications\AnnouncementNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Telling people about an announcement, right away or when its scheduled time comes. */
class AnnouncementService
{
    /** An announcement as the screens and the live push receive it. */
    public static function payload(Announcement $a): array
    {
        // Build public URLs for the file(s). Announcements written before this change can hold several.
        $attachments = collect($a->attachments ?? [])->map(fn ($path) => [
            'path' => $path,
            'url' => Storage::url($path),
            'name' => basename($path),
        ])->values()->toArray();

        return [
            'id' => $a->id,
            'title' => $a->title,
            'body' => $a->body,
            'date' => Carbon::parse($a->date)->format('M d, Y'),
            'tag' => $a->tag,
            'tagColor' => Announcement::tagColor($a->tag),
            'attachments' => $attachments,
            'auto_delete' => $a->auto_delete,
            'delete_after' => $a->delete_after ? Carbon::parse($a->delete_after)->format('M d, Y') : null,
        ];
    }

    /**
     * Publish a waiting announcement and tell people. False when it is no longer waiting, or, with `$scheduled` (the minute
     * job), when its time has been moved later since the job picked it up.
     */
    public function publish(Announcement $announcement, ?User $by = null, bool $scheduled = false): bool
    {
        $published = DB::transaction(function () use ($announcement, $by, $scheduled) {
            $locked = Announcement::lockForUpdate()->find($announcement->id);
            if (! $locked?->isScheduled() || ($scheduled && $locked->publish_at->gt(now()))) {
                return null;
            }

            // Dated with the day it goes out, in the office's time zone.
            $locked->update(['publish_at' => null, 'date' => now(config('memos.timezone'))->toDateString()]);
            RecordEvent::record($locked, 'published', [], $by);

            return $locked;
        });

        if (! $published) {
            return false;
        }

        $this->announce($published);

        return true;
    }

    /** The live push, then the bell row and the email to every fully onboarded account except the poster. */
    public function announce(Announcement $announcement): void
    {
        $payload = self::payload($announcement);

        // Reverb being down, or one bad address, must not turn a saved announcement into an error for the poster.
        try {
            broadcast(new AnnouncementPosted($payload));
        } catch (Throwable $e) {
            Log::warning('Announcement broadcast failed: '.$e->getMessage());
        }

        $bell = new AnnouncementNotification(
            announcementId: $announcement->id,
            title: $announcement->title,
            body: $announcement->body,
            date: $payload['date'],
            tag: $announcement->tag,
            tagColor: $payload['tagColor'],
        );
        $email = new AnnouncementEmailNotification(title: $announcement->title, body: $announcement->body, date: $payload['date'], announcementId: $announcement->id);

        try {
            User::where('is_approved', true)
                ->whereNotNull('email_verified_at')
                ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'applicant'))
                ->where('id', '!=', $announcement->created_by)
                ->select(['id', 'first_name', 'email'])
                ->chunkById(100, fn ($users) => $users->each(function (User $recipient) use ($bell, $email) {
                    $recipient->notify($bell);
                    $recipient->notify($email);
                }));
        } catch (Throwable $e) {
            Log::error("Announcement {$announcement->id} was published, but telling employees failed: ".$e->getMessage());
        }
    }
}
