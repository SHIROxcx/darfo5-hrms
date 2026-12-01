<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs an employee out on their next request when HR has revoked, un-approved or deactivated them, so access does not
 * outlive the change until the session (or a "Remember me" cookie) happens to expire. Login already checks the same rules.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Not signed in; still verifying their email (they are signed in only to do that); or HR / superadmin, who are
        // never blocked by the approval flag.
        if (! $user || ! $user->hasVerifiedEmail() || $user->hasRole(['superadmin', 'admin'])) {
            return $next($request);
        }

        // shortcut: one extra query per request for employeeProfile; cache it if profiling ever shows it.
        $profile = $user->employeeProfile;

        // A missing profile is not "inactive": only an explicit is_active === false blocks (same rule as login).
        if ($user->is_approved && (! $profile || $profile->is_active)) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        // Flashed after invalidate(), and for background (JSON) requests too, so the login page that follows says why.
        $request->session()->flash('error', 'You were signed out because your account is no longer active. Please contact the HR Administrator.');

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return redirect()->route('login');
    }
}
