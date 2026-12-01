<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** The two calls the idle-timeout warning makes (resources/js/components/idle-timeout-warning.tsx). */
class SessionController extends Controller
{
    /** The page pings this while the person is active; the request itself is what renews the session. */
    public function keepAlive(): Response
    {
        return response()->noContent();
    }

    /** The warning ran out: sign the person out and say why on the login page. */
    public function idleLogout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Flashed after invalidate(), or the new session would not carry it.
        return redirect()->route('login')->with('error', 'You were signed out because you were inactive. Please log in again.');
    }
}
