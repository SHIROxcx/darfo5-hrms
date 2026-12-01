<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until an HR admin or superadmin has set up an authenticator app, the only things they can use are the setup page and
 * the calls it makes, password confirmation (Fortify asks for it first) and logout. See User::mustSetUpTwoFactor().
 */
class RequireTwoFactorForAdmins
{
    private const ALLOWED_ROUTES = [
        'two-factor.show', 'two-factor.enable', 'two-factor.confirm', 'two-factor.qr-code', 'two-factor.secret-key',
        'two-factor.recovery-codes', 'two-factor.regenerate-recovery-codes',
        'password.confirm', 'password.confirm.store', 'password.confirmation',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->mustSetUpTwoFactor() || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Two-factor authentication must be turned on for this account first.'], 403);
        }

        return redirect()->route('two-factor.show');
    }
}
