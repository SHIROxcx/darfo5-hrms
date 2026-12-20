<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an applicant (someone who signed up at /apply to apply for a position) inside their own corner: their
 * application, PDS, account settings, the bell and signing in or out. Every page that needs a login (`auth`
 * middleware) and is not listed here is refused, so a page added later stays closed to applicants until it is listed. An applicant's account is approved, so the approval checks alone would let them in.
 *
 * It runs before route-model binding (see bootstrap/app.php), so a closed page answers 403 whether or not the record in
 * the address exists, and an applicant cannot use the answer to find out which memos or announcements exist.
 */
class RestrictApplicants
{
    private const ROUTES = [
        'dashboard', 'logout', 'applicant.*', 'public.jobs.apply', 'chat.*', 'pds.*', 'notifications.*', 'verification.*', 'session.*', 'profile.edit', 'profile.update',
        'user-password.*', 'appearance.edit', 'two-factor.*', 'password.confirm*',
    ];

    // Pages without a route name.
    private const PATHS = ['api/locations/*', 'api/eligibilities', 'otp/*', 'broadcasting/auth', 'settings'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('applicant')) {
            return $next($request);
        }

        // A page that needs no login (the welcome page, the login and sign-up pages) is not the lock's business: it
        // answers a signed-in applicant as it answers anyone, e.g. the login page sends them to their dashboard.
        $needsLogin = collect($request->route()?->gatherMiddleware() ?? [])
            ->contains(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'auth'));

        if (! $needsLogin || $request->routeIs(...self::ROUTES) || $request->is(...self::PATHS)) {
            return $next($request);
        }

        abort(403);
    }
}
