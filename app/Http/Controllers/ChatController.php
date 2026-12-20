<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatMessageRequest;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** An employee's or applicant's side of the chat with HR (the route allows the `employee` and `applicant` roles only). */
class ChatController extends Controller
{
    public function show(Request $request, ChatService $chat): Response
    {
        $user = $request->user();
        abort_unless($chat->hasChat($user), 403);

        $chat->markReadOnView($request, $user, $user);

        return Inertia::render('Employee/Chat/Index', $chat->messagesFor($user, $chat->limitFrom($request)));
    }

    public function store(StoreChatMessageRequest $request, ChatService $chat): RedirectResponse
    {
        $user = $request->user();
        abort_unless($chat->hasChat($user), 403);

        $chat->send($user, $user, $request->validated('body'));

        return redirect()->route('chat.show');
    }
}
