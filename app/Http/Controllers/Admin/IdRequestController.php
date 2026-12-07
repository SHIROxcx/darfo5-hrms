<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IdRequest;
use App\Services\IdRequestService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class IdRequestController extends Controller
{
    public function __construct(private IdRequestService $requests) {}

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), IdRequest::STATUSES, true)
            ? $request->query('status')
            : IdRequest::PENDING;

        $rows = IdRequest::with('user.employeeProfile')
            ->where('status', $status)
            // Waiting ones oldest first, so nobody is skipped; the others newest first.
            ->orderBy('requested_at', $status === IdRequest::PENDING ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        // One more query for every employee on this page, so a row can open its whole record without a second request.
        $histories = IdRequest::whereIn('user_id', $rows->pluck('user_id')->unique())
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('user_id');

        $rows = $rows->through(fn (IdRequest $idRequest) => [
            'id' => $idRequest->id,
            'name' => $idRequest->user->full_name,
            'employee_number' => $idRequest->user->employeeProfile?->employee_number,
            'public_token' => $idRequest->user->public_token,
            'status' => $idRequest->status,
            'reason' => $idRequest->reason,
            'employee_note' => $idRequest->employee_note,
            'hr_note' => $idRequest->hr_note,
            'requested_at' => $idRequest->requested_at->toDateString(),
            'history' => $histories->get($idRequest->user_id, collect())
                ->map(fn (IdRequest $row) => $row->historyRow())
                ->values(),
        ]);

        $totals = IdRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Admin/IdRequests/Index', [
            'requests' => $rows,
            'status' => $status,
            'counts' => collect(IdRequest::STATUSES)->mapWithKeys(fn (string $name) => [$name => (int) ($totals[$name] ?? 0)]),
        ]);
    }

    public function update(Request $request, IdRequest $idRequest)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([IdRequest::READY, IdRequest::RETURNED, IdRequest::CLAIMED])],
            'note' => ['nullable', 'required_if:status,'.IdRequest::RETURNED, 'string', 'max:500'],
        ], [
            'note.required_if' => 'Write a note so the employee knows what to correct.',
        ]);

        $this->requests->updateStatus($idRequest, $data['status'], $data['note'] ?? null, $request->user());

        return back()->with('success', 'ID request updated.');
    }
}
