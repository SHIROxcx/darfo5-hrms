<?php

namespace App\Services;

use App\Events\IdRequestUpdated;
use App\Models\IdRequest;
use App\Models\User;
use App\Notifications\IdRequestEmailNotification;
use App\Notifications\IdRequestNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

class IdRequestService
{
    public function __construct(private IdCardService $cards) {}

    /** The employee asks for an ID, or sends a returned request again. */
    public function submit(User $user, string $reason, ?string $note = null): IdRequest
    {
        $missing = $this->cards->missing($this->cards->card($user));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'request' => 'Add these first: '.implode(', ', array_column($missing, 'label')).'.',
            ]);
        }

        $idRequest = DB::transaction(function () use ($user, $reason, $note) {
            // Locked so a double click cannot make two requests.
            User::whereKey($user->id)->lockForUpdate()->first();

            $latest = IdRequest::where('user_id', $user->id)->latest('id')->first();

            if ($latest && ! in_array($latest->status, [IdRequest::RETURNED, IdRequest::CLAIMED], true)) {
                throw ValidationException::withMessages(['request' => 'You already have an ID request in progress.']);
            }

            $waiting = [
                'status' => IdRequest::PENDING, 'reason' => $reason, 'employee_note' => $note,
                'hr_note' => null, 'handled_by' => null, 'handled_at' => null,
                'requested_at' => now(),
            ];

            if ($latest?->status === IdRequest::RETURNED) {
                $latest->update($waiting);

                return $latest;
            }

            return IdRequest::create($waiting + ['user_id' => $user->id]);
        });

        $this->tell(User::role('admin')->get(), "{$user->full_name} asked for an ID.", '/admin/id-requests');

        return $idRequest;
    }

    /** HR moves a request on: ready for pickup, sent back with a note, or claimed. */
    public function updateStatus(IdRequest $idRequest, string $status, ?string $note, User $hr): void
    {
        $idRequest = DB::transaction(function () use ($idRequest, $status, $note, $hr) {
            $current = IdRequest::whereKey($idRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($status, IdRequest::NEXT_STEPS[$current->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'This request has already moved on. Reload the page.']);
            }

            $current->update([
                'status' => $status,
                // "Claimed" has no note of its own, so the pickup note stays on the record.
                'hr_note' => $status === IdRequest::CLAIMED ? $current->hr_note : $note,
                'handled_by' => $hr->id,
                'handled_at' => now(),
            ]);

            return $current;
        });

        // Whoever claims an ID is standing at the counter: nothing to tell them.
        if ($status === IdRequest::CLAIMED) {
            return;
        }

        $message = $status === IdRequest::READY ? 'Your ID is ready for pickup.' : 'Your ID request needs a correction.';

        $this->tell(collect([$idRequest->user]), $message, '/my-id');
        $idRequest->user->notify(new IdRequestEmailNotification($idRequest));
    }

    /** The bell row now, then the live push. Reverb being down must never fail the request itself. */
    private function tell(Collection $users, string $message, string $url): void
    {
        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, new IdRequestNotification($message, $url));

        try {
            IdRequestUpdated::dispatch($users->pluck('id')->all(), $message, $url);
        } catch (Throwable $e) {
            Log::warning('ID request broadcast failed: '.$e->getMessage());
        }
    }
}
