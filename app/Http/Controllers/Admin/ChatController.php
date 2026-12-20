<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** HR's side of the chat: the inbox of every employee's chat, and one open chat. HR staff (admin, superadmin) share it. */
class ChatController extends Controller
{
    public function index(Request $request, ChatService $chat): Response
    {
        return $this->page($request, $chat, null);
    }

    public function show(Request $request, User $employee, ChatService $chat): Response
    {
        abort_unless($chat->hasChat($employee), 404);

        $chat->markReadOnView($request, $employee, $request->user());

        return $this->page($request, $chat, $employee);
    }

    public function store(StoreChatMessageRequest $request, User $employee, ChatService $chat): RedirectResponse
    {
        abort_unless($chat->hasChat($employee), 404);

        $chat->send($employee, $request->user(), $request->validated('body'));

        return redirect()->route('admin.chat.show', $employee);
    }

    private function page(Request $request, ChatService $chat, ?User $employee): Response
    {
        // What the search box holds, trimmed; ?q[]= typed into the address counts as nothing.
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $threads = $chat->inbox($q ?: null);

        return Inertia::render('Admin/Chat/Index', [
            'threads' => $threads->items(),
            'pagination' => ['page' => $threads->currentPage(), 'lastPage' => $threads->lastPage(), 'total' => $threads->total()],
            'q' => $q,
            // Employees and applicants who match the search but have no chat yet.
            ...($q !== '' ? $chat->findPeople($q) : ['people' => []]),
            'active' => $employee ? [
                'employee' => [
                    'id' => $employee->id,
                    'name' => trim($employee->first_name.' '.$employee->last_name),
                    'photo' => $employee->photo,
                    'applicant' => $employee->hasRole('applicant'),
                    'position' => $employee->employeeProfile?->position,
                    'division' => $employee->employeeProfile?->division,
                ],
                ...$chat->messagesFor($employee, $chat->limitFrom($request)),
            ] : null,
        ]);
    }
}
