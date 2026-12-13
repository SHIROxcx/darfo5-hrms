<?php

namespace App\Http\Controllers;

use App\Events\AnnouncementDeleted;
use App\Events\AnnouncementUpdated;
use App\Models\Announcement;
use App\Models\Memo;
use App\Models\RecordEvent;
use App\Services\AnnouncementService;
use App\Support\AnnouncementFiles;
use App\Support\FileTitle;
use App\Support\PublishTime;
use App\Support\UploadMessages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Announcements: HR uploads a file and employees see it. The title is the file's name unless HR types one, and the date and
 * category are filled in by the system. HR can choose a time for it to go out and a date to have it removed.
 */
class AnnouncementController extends Controller
{
    public const FILE_TYPES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,zip';

    public const MAX_FILE_KB = 10240;

    public function __construct(private AnnouncementService $announcements) {}

    /** The rules shared by posting and editing. `$existing` is the announcement being edited. */
    private static function rules(Request $request, ?Announcement $existing = null): array
    {
        // Only an announcement that has not gone out can have a time.
        $canWait = ! $existing || $existing->isScheduled();

        // The day it goes out, if it is waiting for one: the time sent now, else the one it already has.
        $time = $request->has('publish_at') ? $request->input('publish_at') : PublishTime::local($existing?->publish_at);
        $publishDay = $canWait && is_string($time) && $time !== '' ? substr($time, 0, 10) : null;

        return [
            'file' => ['bail', $existing ? 'nullable' : 'required', 'file', 'mimes:'.self::FILE_TYPES, 'max:'.self::MAX_FILE_KB],
            'title' => ['nullable', 'string', 'max:'.FileTitle::MAX_LENGTH],
            'publish_at' => $canWait ? PublishTime::rules() : ['exclude'],
            'auto_delete' => ['nullable', 'boolean'],
            'delete_after' => [
                'bail', 'nullable', 'date', 'required_if:auto_delete,true', 'after:'.now(config('memos.timezone'))->toDateString(),
                function (string $attribute, mixed $value, Closure $fail) use ($publishDay) {
                    if ($publishDay && Carbon::parse($value)->toDateString() <= $publishDay) {
                        $fail('The auto-delete date must be after the publish date.');
                    }
                },
            ],
        ];
    }

    /**
     * What the admin reads when the file is refused. The form shows these as they are, so they have to make sense on their
     * own: Laravel's default ("The file field must not be greater than 10240 kilobytes.") does not.
     */
    private static function messages(): array
    {
        return [
            'file.required' => 'Attach the announcement file.',
            'file.file' => 'The announcement file must be a valid file.',
            'file.uploaded' => UploadMessages::failed(intdiv(self::MAX_FILE_KB, 1024)),
            'file.max' => 'The file is too large (maximum '.intdiv(self::MAX_FILE_KB, 1024).' MB).',
            'file.mimes' => 'That file type is not allowed. Attach a PDF, Word, Excel, PowerPoint, image or ZIP file.',
            'title.max' => 'The title can be up to '.FileTitle::MAX_LENGTH.' characters.',
            'publish_at.date_format' => 'Choose a date and a time.',
            'delete_after.required_if' => 'Please specify the delete-after date.',
            'delete_after.after' => 'The auto-delete date must be a future date — today or a past date is not allowed.',
        ];
    }

    // The page employees read. The same account check as memos.

    public function show(Announcement $announcement): Response
    {
        Gate::authorize('viewAny', Memo::class);
        abort_if($announcement->isScheduled(), 404);

        return Inertia::render('Announcements/Show', [
            'announcement' => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'date' => Carbon::parse($announcement->date)->toDateString(),
                'body' => $announcement->body,
                'files' => collect($announcement->attachments ?? [])
                    ->map(fn (string $path) => ['name' => basename($path), 'url' => Storage::url($path)])
                    ->values()->all(),
            ],
        ]);
    }

    /** HR's screen for changing one: the same screen a memo draft is changed on. */
    public function edit(Announcement $announcement): Response
    {
        $path = $announcement->attachments[0] ?? null;

        return Inertia::render('Admin/Memos/Edit', [
            'post' => [
                'type' => 'announcement',
                'id' => $announcement->id,
                'title' => $announcement->title,
                'file_name' => $path ? basename($path) : null,
                'file_url' => $path ? Storage::url($path) : null,
                'publish_at' => PublishTime::local($announcement->publish_at),
                'status' => $announcement->isScheduled() ? 'scheduled' : 'published',
                'auto_delete' => (bool) $announcement->auto_delete,
                'delete_after' => $announcement->delete_after ? Carbon::parse($announcement->delete_after)->toDateString() : null,
            ],
        ]);
    }

    // Store

    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['admin', 'superadmin'])) {
            abort(403);
        }

        $validated = $request->validate(self::rules($request), self::messages());
        $file = $request->file('file');
        $title = trim((string) ($validated['title'] ?? ''));
        $publishAt = PublishTime::parse($validated['publish_at'] ?? null);

        $announcement = Announcement::create([
            'title' => $title !== '' ? $title : FileTitle::from($file, 'Announcement'),
            'body' => null,
            // Today's date in the office's time zone (the app itself runs in UTC, which is a day behind in the early morning).
            'date' => now(config('memos.timezone'))->toDateString(),
            'tag' => 'General',
            'created_by' => $user->id,
            'attachments' => [AnnouncementFiles::store($file)],
            'auto_delete' => $validated['auto_delete'] ?? false,
            'delete_after' => ($validated['auto_delete'] ?? false) ? $validated['delete_after'] : null,
            'publish_at' => $publishAt,
        ]);

        RecordEvent::record($announcement, 'created', ['title' => $announcement->title], $user);

        if (! $publishAt) {
            $this->announcements->announce($announcement);
        }

        return redirect()->route('admin.memos.index')->with('success', $publishAt ? 'Announcement scheduled.' : 'Announcement posted successfully.');
    }

    // Update

    public function update(Request $request, Announcement $announcement)
    {
        if (! $request->user()->hasAnyRole(['admin', 'superadmin'])) {
            abort(403);
        }

        $validated = $request->validate(self::rules($request, $announcement), self::messages());

        // The row is held until the change is saved: the minute job must not publish it between the check and the write.
        [$announcement, $waiting, $publishNow, $replaced] = DB::transaction(function () use ($request, $announcement, $validated) {
            $announcement = Announcement::lockForUpdate()->findOrFail($announcement->id);
            $waiting = $announcement->isScheduled();

            // HR's screen showed it waiting, but it has gone out since.
            if (! $waiting && $request->filled('publish_at')) {
                throw ValidationException::withMessages(['form' => 'This announcement has already gone out, so your changes were not saved.']);
            }

            $changes = [
                'auto_delete' => $validated['auto_delete'] ?? false,
                'delete_after' => ($validated['auto_delete'] ?? false) ? $validated['delete_after'] : null,
            ];

            // A new file replaces the old one (or ones, for an announcement written before this change), and the title follows it.
            $replaced = [];
            if ($file = $request->file('file')) {
                $replaced = $announcement->attachments ?? [];
                $changes['attachments'] = [AnnouncementFiles::store($file)];
                $changes['title'] = FileTitle::from($file, 'Announcement');
            }
            if (($title = trim((string) ($validated['title'] ?? ''))) !== '') {
                $changes['title'] = $title;
            }

            // An empty time on a waiting announcement means "now".
            $publishNow = false;
            if ($waiting && $request->has('publish_at')) {
                $publishAt = PublishTime::parse($validated['publish_at'] ?? null);
                $publishNow = $publishAt === null;
                if ($publishAt) {
                    $changes['publish_at'] = $publishAt;
                }
            }

            $announcement->update($changes);

            return [$announcement, $waiting, $publishNow, $replaced];
        });

        // The old files go only once the new one is saved.
        foreach ($replaced as $path) {
            Storage::disk('public')->delete($path);
        }

        // What this edit changed, for the history (updated_at always moves, so it does not count).
        $changed = array_keys(Arr::except($announcement->getChanges(), ['updated_at']));
        if ($changed !== []) {
            RecordEvent::record($announcement, 'updated', ['changed' => $changed], $request->user());
        }

        if ($publishNow) {
            $this->announcements->publish($announcement, $request->user());

            return back()->with('success', 'Announcement posted successfully.');
        }

        // A waiting announcement is nobody else's business yet.
        if (! $waiting) {
            self::broadcastSafely(new AnnouncementUpdated(AnnouncementService::payload($announcement)));
        }

        return back()->with('success', 'Announcement updated.');
    }

    // Destroy

    public function destroy(Request $request, Announcement $announcement)
    {
        if (! $request->user()->hasAnyRole(['admin', 'superadmin'])) {
            abort(403);
        }

        // The record is kept: removing an announcement archives it (see the announcement history page). Its files are kept too,
        // but moved off the public disk, which anyone with the address can read.
        $id = $announcement->id;

        // The row is held while it is removed, so "waiting" is what it is now and the minute job cannot publish it halfway.
        $waiting = DB::transaction(function () use ($request, $id) {
            $announcement = Announcement::lockForUpdate()->findOrFail($id);
            AnnouncementFiles::archive($announcement);

            // Delete all notifications referencing this announcement
            DB::table('notifications')
                ->whereJsonContains('data->announcement_id', $id)
                ->delete();

            RecordEvent::record($announcement, 'deleted', [], $request->user());
            $announcement->delete();

            return $announcement->isScheduled();
        });

        if (! $waiting) {
            self::broadcastSafely(new AnnouncementDeleted($id));
        }

        // Not back(): from its own edit screen that would point at what was just removed.
        return redirect()->route('admin.memos.index')->with('success', 'Announcement deleted.');
    }

    /**
     * Broadcasting is a best-effort real-time nicety (Reverb), not the source
     * of truth — the database write it follows has already succeeded by the
     * time this runs. If Reverb is unreachable, log it and move on instead of
     * turning a successful create/update/delete into a 500 for the admin.
     */
    private static function broadcastSafely(object $event): void
    {
        try {
            broadcast($event);
        } catch (\Throwable $e) {
            \Log::warning('Announcement broadcast failed: '.$e->getMessage());
        }
    }
}
