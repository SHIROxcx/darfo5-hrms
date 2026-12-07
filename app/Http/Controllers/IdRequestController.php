<?php

namespace App\Http\Controllers;

use App\Models\IdRequest;
use App\Services\IdCardService;
use App\Services\IdRequestService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** "My ID": a person checks their own card and asks HR to print it. No route takes an id, so only their own is reachable. */
class IdRequestController extends Controller
{
    public function __construct(private IdCardService $cards, private IdRequestService $requests) {}

    public function index(Request $request)
    {
        $card = $this->cards->card($request->user());
        $latest = IdRequest::where('user_id', $request->user()->id)->latest('id')->first();

        // Everything before the request shown above, so the same one never appears twice on the page.
        $history = IdRequest::where('user_id', $request->user()->id)
            ->when($latest, fn ($query) => $query->whereKeyNot($latest->id))
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (IdRequest $idRequest) => $idRequest->historyRow());

        return Inertia::render('Employee/IdCard/Index', [
            'card' => [
                'employee_number' => $card->employee_id,
                'name' => $card->name,
                'position' => $card->position,
                'office' => $card->office,
            ],
            'missing' => $this->cards->missing($card),
            'idRequest' => $latest ? [
                'status' => $latest->status,
                'reason' => $latest->reason,
                'employee_note' => $latest->employee_note,
                'hr_note' => $latest->hr_note,
                'requested_at' => $latest->requested_at->toDateString(),
            ] : null,
            'history' => $history,
        ]);
    }

    /** The card exactly as HR will print it. */
    public function preview(Request $request)
    {
        return view('id.arta-id', ['employee' => $this->cards->card($request->user())]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'confirmed' => ['accepted'],
            'reason' => ['required', Rule::in(IdRequest::REASONS)],
            'employee_note' => ['nullable', 'string', 'max:200'],
        ], [
            'confirmed.accepted' => 'Tick the box to confirm your details are correct.',
            'reason.required' => 'Tell HR why you need an ID.',
            'reason.in' => 'Choose one of the reasons listed.',
        ]);

        $this->requests->submit($request->user(), $data['reason'], $data['employee_note'] ?? null);

        return back()->with('success', 'Your ID request was sent.');
    }
}
