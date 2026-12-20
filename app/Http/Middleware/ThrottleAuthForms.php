<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits Fortify's sign-up and "Forgot password" forms (vendor routes, so they cannot carry a `throttle:` of their own).
 *
 * The limit is per EMAIL first, because the office may share one IP address and an IP-only limit would lock everybody out
 * together; the per-IP number is only a loose ceiling against floods. Tries are counted before the form is processed.
 */
class ThrottleAuthForms
{
    /**
     * route name => [tries per email, email window in seconds, tries per IP, IP window in seconds].
     * The IP numbers are high on purpose: a whole office can arrive from one address (sign-up day, for example). The sign-up
     * ceiling counts every try, mistyped ones too, so 1000 people on one office connection need well over 1000.
     */
    private const LIMITS = [
        'register.store' => [5, 3600, 2000, 3600],
        'password.email' => [3, 900, 100, 3600],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()?->getName();

        if (! $request->isMethod('post') || ! isset(self::LIMITS[$route])) {
            return $next($request);
        }

        [$emailMax, $emailWindow, $ipMax, $ipWindow] = self::LIMITS[$route];

        // The browser can send anything here (a list, a huge string): only short text is counted, ignoring case.
        $email = $request->input('email');
        if (is_string($email)) {
            $this->count("{$route}|email|".sha1(Str::lower(trim(mb_substr($email, 0, 255)))), $emailMax, $emailWindow, 'Too many tries for this email address.');
        }

        $this->count("{$route}|ip|{$request->ip()}", $ipMax, $ipWindow, 'Too many tries from this computer.');

        return $next($request);
    }

    private function count(string $key, int $max, int $windowSeconds, string $what): void
    {
        if (RateLimiter::hit($key, $windowSeconds) > $max) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            $unit = $minutes === 1 ? 'minute' : 'minutes';

            throw ValidationException::withMessages(['email' => "{$what} Please wait {$minutes} {$unit} and try again."]);
        }
    }
}
