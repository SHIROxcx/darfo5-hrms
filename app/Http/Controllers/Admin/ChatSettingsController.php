<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Settings > Chat Email Alerts: HR's one switch for the unread-message emails to employees. */
class ChatSettingsController extends Controller
{
    public function edit(ChatService $chat): Response
    {
        return Inertia::render('Admin/ChatSettings/Index', ['emailAlerts' => $chat->emailAlertsOn()]);
    }

    public function update(Request $request, ChatService $chat): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);

        $chat->setEmailAlerts($request->boolean('enabled'));

        return back();
    }
}
