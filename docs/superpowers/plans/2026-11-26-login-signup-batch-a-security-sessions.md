# Login, sign-up and session overhaul — Batch A (security and sessions) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Employees who lose access are signed out at once, sign-up and Forgot password are rate-limited by email, the login page shows session messages, an idle-timeout warning appears before a session ends, and HR admin and superadmin must use an authenticator app (one env switch).

**Architecture:** Three small middleware in `bootstrap/app.php`'s `web` group (`EnsureAccountIsActive`, `ThrottleAuthForms`, `RequireTwoFactorForAdmins`); a `SessionController` with two auth-only routes for the idle warning; one React component mounted in `AppLayout`; two new shared Inertia props (`flash.error`, `sessionLifetime`).

**Tech Stack:** Laravel 12, Fortify, Inertia + React 19, shadcn `Dialog`, axios (already configured in `app.tsx`), Pest.

**Spec:** `docs/superpowers/specs/2026-11-26-login-signup-overhaul-design.md` (Batch A). One change to the spec: **B6 (session-expired message) moves into this batch as Task 4**, because the idle warning needs it. Batches B to E get their own plans later.

## Global Constraints
- **Do not commit anything.** The requester commits all work (this batch, later batches, and the earlier uncommitted files) together later. No commit steps below.
- No migration in this batch. Ask before any `php artisan migrate` anyway.
- Never edit `resources/js/routes/**`, `resources/js/actions/**`, `resources/js/wayfinder/` (gitignored, generated). After adding routes run `php artisan wayfinder:generate`, then import from `@/routes/...`.
- Roles are enforced on the server. HR admin and superadmin are **never** blocked by `is_approved` or an inactive profile.
- A person who has **not verified their email** is never touched by Task 1 (they are signed in only to verify).
- Rate limits are keyed by the **email** first, with a loose per-IP ceiling of **60 per hour**; never by IP alone (the office may share one IP).
- 2FA switch: env `REQUIRE_ADMIN_2FA`, config `fortify.require_two_factor_for_admins`, default **true**, **false** in `phpunit.xml`.
- Idle copy, exactly: title "Are you still there?", body "For your security you will be signed out in {m:ss} because there has been no activity.", buttons "Stay signed in" and "Log out now"; login notice "You were signed out because you were inactive. Please log in again."
- Before any UI task run `ui-consistency:finding-patterns`, after it `ui-consistency:verifying`. Run `architecture-guard` before creating files and `hrms-authz-check` on the two new routes.
- Done when `composer test`, `composer lint`, `npm run types` and `npm run lint` pass. Baseline today: `AccountStatusTest` has 4 failing tests that Task 1 fixes.

## Review Focus
1. Two browser tabs: idle in one while active in the other must **not** sign the person out (Task 5, manual check, shared `localStorage` timestamp).
2. An HR admin in the middle of 2FA setup must still reach password confirmation, the QR code, the secret key, the recovery codes and `/logout` (Task 6 test).
3. The same email typed as `A@Example.com`, ` a@example.com ` counts as one email; a non-string `email` (an array) must not cause a 500 (Task 2 tests).
4. Many different emails from one IP (a shared office address) must all pass under the ceiling (Task 2 test).
5. A revoked employee's JSON request gets 401, not a redirect; an HR admin with `is_approved = false` keeps working (existing tests, Task 1).

Accepted trade-off: because the limit is per email, someone can use up another person's tries (15 minutes for reset, 1 hour for sign-up). Low impact; say so if it matters.

## File structure
| File | Responsibility |
|---|---|
| `app/Http/Middleware/EnsureAccountIsActive.php` (new) | Sign out employees who are pending, revoked or inactive |
| `app/Http/Middleware/ThrottleAuthForms.php` (new) | Email-keyed limits on Fortify's `register.store` and `password.email` |
| `app/Http/Middleware/RequireTwoFactorForAdmins.php` (new) | Force 2FA setup for admin and superadmin |
| `app/Http/Controllers/SessionController.php` (new) | `keepAlive`, `idleLogout` (flat in `Controllers/`, like `OtpController`) |
| `resources/js/components/idle-timeout-warning.tsx` (new) | Idle timer, countdown dialog, keep-alive pings |
| `bootstrap/app.php`, `routes/web.php`, `config/fortify.php`, `phpunit.xml`, `.env.example` | Wiring and the switch |
| `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/pages/auth/login.tsx`, `resources/js/pages/settings/two-factor.tsx`, `resources/js/layouts/app-layout.tsx`, `app/Http/Controllers/Settings/TwoFactorAuthenticationController.php` | Props and UI |

---

### Task 1: Sign out employees who lose access (A1)

**Files:**
- Create: `app/Http/Middleware/EnsureAccountIsActive.php`
- Modify: `bootstrap/app.php` (first entry of `$middleware->web(append: [...])`)
- Test: `tests/Feature/Auth/AccountStatusTest.php` (exists, uncommitted)

**Interfaces:**
- Produces: `App\Http\Middleware\EnsureAccountIsActive::handle(Request $request, Closure $next): Response`

- [ ] **Step 1: Confirm the baseline.** Run `php artisan test --filter=AccountStatusTest`. Expected: 4 failed, 5 passed.
- [ ] **Step 2: Add two tests** to `AccountStatusTest.php`:
  - `a revoked employee is told why on the login page`: a revoked `pdsUser()` does `get('/dashboard')`; assert redirect to `route('login')` and `assertSessionHas('error', 'You were signed out because your account is no longer active. Please contact the HR Administrator.')`.
  - `a person who has not verified their email is not signed out by the access check`: `User::factory()->unverified()->create(['is_approved' => false])` does `post('/otp/send', ['email' => $user->email])`; `assertOk()` and `assertAuthenticatedAs($user)`.
- [ ] **Step 3: Implement `handle`.** Pass through when there is no user, the email is unverified, or the user has role `admin` or `superadmin`. Otherwise block when `! $user->is_approved` (covers pending and revoked) or the employee profile exists with `is_active` false. Blocking = `Auth::logout()`, `$request->session()->invalidate()`, `regenerateToken()`, then `401` JSON (`['message' => 'Unauthenticated.']`) when `$request->expectsJson()`, else `redirect()->route('login')->with('error', <the message above>)`. Add `// shortcut: one extra query per request for employeeProfile; cache it if profiling ever shows it.` Register it first in the `web` append list.
- [ ] **Step 4: Run** `php artisan test --filter=AccountStatusTest`. Expected: 11 passed.

---

### Task 2: Rate limits on sign-up and Forgot password (A2)

**Files:**
- Create: `app/Http/Middleware/ThrottleAuthForms.php`
- Modify: `bootstrap/app.php` (append to `web`), `routes/web.php:46` (captcha `throttle:30,1` → `throttle:120,1`, and its comment), `tests/Feature/Auth/CaptchaTest.php:80-84` (the "30 a minute" test → 120)
- Test: `tests/Feature/Auth/AuthFormThrottleTest.php` (new)

**Interfaces:**
- Produces: `ThrottleAuthForms::handle(Request $request, Closure $next): Response`. Limits: `register.store` 5 per 3600 s per email; `password.email` 3 per 900 s per email; both 60 per 3600 s per IP.

- [ ] **Step 1: Write the failing tests** in `AuthFormThrottleTest.php` (Pest; helper `tooMany()` = the `email` session error starts with `Too many tries`):
  - `forgot password refuses the 4th try for one email, whatever its case or spaces`: an existing user `a@example.com`; post `a@example.com`, `A@Example.com`, ` a@example.com ` (all accepted), then a 4th → `tooMany()`.
  - `sign-up refuses the 6th try for one email`: post an invalid payload with the same email 5 times (validation errors, no "Too many"), the 6th → `tooMany()`.
  - `different emails from one address all pass`: 10 different emails to `/forgot-password` → none `tooMany()`.
  - `the address ceiling stops a flood`: 60 different emails pass, the 61st → `tooMany()`.
  - `an email that is not text does not crash`: `post('/forgot-password', ['email' => ['x']])` → `assertSessionHasErrors('email')`, status 302.
- [ ] **Step 2: Run** `php artisan test --filter=AuthFormThrottleTest`. Expected: FAIL.
- [ ] **Step 3: Implement `handle`.** Act only when `$request->isMethod('post')` and `$request->routeIs('register.store', 'password.email')`. Email key = `Str::lower(trim(mb_substr($email, 0, 255)))` only when `is_string($email)`. Count with `RateLimiter::hit($key, $decay)` (before the request is processed) and refuse when attempts exceed the limit by throwing `ValidationException::withMessages(['email' => "Too many tries for this email address. Please wait {$minutes} minutes and try again."])` (for the IP ceiling: "Too many tries from this computer. Please wait {$minutes} minutes and try again."), `$minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60))`. Register after `EnsureAccountIsActive`.
- [ ] **Step 4: Raise the captcha limit** to 120 a minute in `routes/web.php` and update the matching `CaptchaTest` loop and title.
- [ ] **Step 5: Run** `php artisan test --filter="AuthFormThrottleTest|CaptchaTest|RegistrationTest|PasswordResetTest"`. Expected: all pass.

---

### Task 3: Dev email safety (A3) — manual, no code

**Files:** local `.env` (not committed), `.env.example:66-70` (comment only).

- [ ] **Step 1:** Ask the requester for **their own** test address (not an employee's, not the address in the Claude context). They type it; never paste mail passwords anywhere.
- [ ] **Step 2:** Set `MAIL_ALWAYS_TO=<that address>` in the local `.env`, run `php artisan config:clear`.
- [ ] **Step 3: Verify without sending:** `php artisan tinker --execute="echo json_encode(config('mail.to'));"`. Expected: the address, name `Test inbox`.
- [ ] **Step 4:** With the requester's OK (it sends one real email), run `php artisan mail:test <that address>`; confirm it arrives.
- [ ] **Step 5:** Make sure `.env.example` has a comment above `MAIL_ALWAYS_TO=` saying "Local dev only. NEVER set this on the live server: it sends every email to this one address."

---

### Task 4: Session messages on the login page (A6, moved from B6)

**Files:**
- Modify: `app/Http/Middleware/HandleInertiaRequests.php` (`share()`), `resources/js/pages/auth/login.tsx:23,33-37` (delete the dead `sessionError` block), `resources/js/types/index.ts` (shared props type, if one exists)
- Test: `tests/Feature/Auth/SessionNoticeTest.php` (new)

**Interfaces:**
- Produces: shared Inertia props `flash: { error: string | null }` and `sessionLifetime: number` (minutes, from `config('session.lifetime')`).

- [ ] **Step 1: Write the failing tests:** `the login page receives the error flashed by an earlier request` (`withSession(['error' => 'Your session has expired. Please log in again.'])->get('/login')` → `assertInertia(fn ($p) => $p->where('flash.error', 'Your session has expired. Please log in again.'))`) and `the session lifetime is shared in minutes` (`config(['session.lifetime' => 90])`, `where('sessionLifetime', 90)`).
- [ ] **Step 2: Run** `php artisan test --filter=SessionNoticeTest`. Expected: FAIL.
- [ ] **Step 3: Implement** the two props in `share()` (`flash.error` read lazily from the session with `get`, not `pull`). In `login.tsx` render `flash.error` in a banner above the form using the same classes as the existing error banner; remove the dead block.
- [ ] **Step 4: Run** the tests (PASS), then `npm run types`.
- [ ] **Step 5:** The banner is checked in a browser in Task 5, Step 6 (the idle logout lands on `/login` with the notice, and it does not show again after a reload).

---

### Task 5: Idle-timeout warning (A4)

**Files:**
- Create: `app/Http/Controllers/SessionController.php`, `resources/js/components/idle-timeout-warning.tsx`
- Modify: `routes/web.php` (two routes, `auth` middleware only), `resources/js/layouts/app-layout.tsx` (mount the component beside `children`)
- Test: `tests/Feature/Auth/SessionActivityTest.php` (new)

**Interfaces:**
- Consumes: `sessionLifetime`, `flash.error` (Task 4).
- Produces: `SessionController::keepAlive(): Response` (204) and `SessionController::idleLogout(Request $request): RedirectResponse`; route names `session.keep-alive` (`POST /session/keep-alive`) and `session.idle-logout` (`POST /session/idle-logout`); component `IdleTimeoutWarning` (no props).

- [ ] **Step 1: Write the failing tests:** `keep-alive answers 204 to a signed-in person`; `keep-alive sends a guest to the login page`; `idle logout signs the person out and explains why` (`actingAs(pdsUser())->post(route('session.idle-logout'))` → redirect to `route('login')`, `assertSessionHas('error', 'You were signed out because you were inactive. Please log in again.')`, `assertGuest()`).
- [ ] **Step 2: Run** `php artisan test --filter=SessionActivityTest`. Expected: FAIL.
- [ ] **Step 3: Implement the controller.** `idleLogout`: `Auth::logout()`, `invalidate()`, `regenerateToken()`, then `redirect()->route('login')->with('error', <login notice>)` (flash **after** invalidate so it survives). Add the routes; run `php artisan wayfinder:generate`; run the `hrms-authz-check` checklist (auth only, no ids, no data returned).
- [ ] **Step 4: Implement `IdleTimeoutWarning`.** Constants `WARN_MINUTES = 5`, `PING_MINUTES = 10`, storage key `hris.lastInput`. Behaviour: (a) user input (`pointerdown`, `keydown`, `scroll`, `touchstart`) writes `Date.now()` to `localStorage`; idle time is computed from that shared value so every tab agrees; (b) while the person is active, send `axios.post(keepAlive().url)` at most once per `PING_MINUTES`, and treat Inertia's `router.on('finish')` as a ping; (c) a 15-second `setInterval` using timestamps (never counters, background tabs are throttled); when idle time reaches `sessionLifetime - min(WARN_MINUTES, sessionLifetime / 2)` minutes show the `Dialog` with the countdown; "Stay signed in" pings, records activity and closes; at zero (or "Log out now") `router.post(idleLogout().url)`; (d) clean up listeners and interval on unmount. Mount in `app-layout.tsx`.
- [ ] **Step 5: Run** the PHP tests (PASS), `npm run types`, `npm run lint`.
- [ ] **Step 6: Check in a browser** with `SESSION_LIFETIME=7` in the local `.env` and `php artisan config:clear` (restore `120` afterwards): idle 2 minutes, the dialog appears with a countdown; "Stay signed in" closes it; ignoring it signs you out to `/login` with the notice. **Two tabs:** leave tab A idle, keep typing in tab B; tab A must not show the warning or log you out.

---

### Task 6: Authenticator-app 2FA for HR admin and superadmin (A5)

**Files:**
- Create: `app/Http/Middleware/RequireTwoFactorForAdmins.php`
- Modify: `bootstrap/app.php`, `config/fortify.php` (new key `require_two_factor_for_admins` => `env('REQUIRE_ADMIN_2FA', true)`), `phpunit.xml` (`<env name="REQUIRE_ADMIN_2FA" value="false"/>`), `.env.example`, `app/Http/Controllers/Settings/TwoFactorAuthenticationController.php` (pass `twoFactorRequired: bool` to the page), `resources/js/pages/settings/two-factor.tsx` (banner)
- Test: `tests/Feature/Auth/AdminTwoFactorRequiredTest.php` (new)

**Interfaces:**
- Produces: `RequireTwoFactorForAdmins::handle(Request $request, Closure $next): Response`; config key `fortify.require_two_factor_for_admins`; Inertia prop `twoFactorRequired: boolean` on `settings/two-factor`.

- [ ] **Step 1: Write the failing tests** (a `beforeEach` sets `config(['fortify.require_two_factor_for_admins' => true])`; helper `adminWithTwoFactor()` = `memoAdmin()` plus `forceFill` of `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`):
  - `an admin or superadmin without two-factor is sent to set it up`: dataset `['admin', '/admin/employees']`, `['superadmin', '/superadmin/users']` → `assertRedirect(route('two-factor.show'))`.
  - `the setup steps stay reachable while it is required`: with `withSession(['auth.password_confirmed_at' => time()])`: `get(route('two-factor.show'))` OK, `get(route('password.confirm'))` OK, `postJson(route('two-factor.enable'))` OK, then `getJson` OK for `two-factor.qr-code`, `two-factor.secret-key`, `two-factor.recovery-codes`.
  - `an admin with two-factor confirmed works normally` (`/admin/employees` OK).
  - `employees are never asked for two-factor` (`getJson('/notifications')` OK).
  - `a request that wants JSON gets 403, not a redirect` (`getJson('/admin/employees')`).
  - `logout still works` (`post('/logout')` redirects, `assertGuest()`).
  - `with the switch off nothing changes` (config false, `/admin/employees` OK).
- [ ] **Step 2: Run** `php artisan test --filter=AdminTwoFactorRequiredTest`. Expected: FAIL.
- [ ] **Step 3: Implement `handle`.** Pass when the switch is off, there is no user, the user has neither role, or `$user->hasEnabledTwoFactorAuthentication()`. Otherwise allow only routes named `two-factor.show`, `two-factor.enable`, `two-factor.confirm`, `two-factor.qr-code`, `two-factor.secret-key`, `two-factor.recovery-codes`, `two-factor.regenerate-recovery-codes`, `password.confirm`, `password.confirm.store`, `password.confirmation`, `logout`; everything else gets `403` JSON when `expectsJson()`, else `redirect()->route('two-factor.show')`. (`two-factor.disable` is deliberately not allowed.) Add the config key, phpunit env, and `.env.example` line `REQUIRE_ADMIN_2FA=true` with a one-line comment ("set false to switch the rule off"). Register after `EnsureAccountIsActive`.
- [ ] **Step 4: Page notice.** `show()` passes `twoFactorRequired` = switch on, user is admin or superadmin, 2FA not yet enabled. `two-factor.tsx` shows a notice (existing `Alert` component) "HR and superadmin accounts must turn on two-factor authentication before continuing." when true.
- [ ] **Step 5: Run** the tests (PASS), `npm run types`, `npm run lint`.
- [ ] **Step 6: Check in a browser** as an admin (local `.env` has no switch, so it is on): you land on the setup page with the notice, can scan, confirm, and see the recovery codes; afterwards the admin pages open. Tell the requester that in dev every admin is forced to set it up at next login, and `REQUIRE_ADMIN_2FA=false` in the local `.env` turns it off there.

---

### Task 7: Whole-batch check

- [ ] **Step 1:** `composer lint`, then `composer test`. Expected: all green, including the 4 tests that failed at the start.
- [ ] **Step 2:** `npm run types` and `npm run lint`. Expected: no errors.
- [ ] **Step 3:** `git status`. Expected: only files named in this plan plus the earlier uncommitted ones; **nothing committed**.
- [ ] **Step 4:** Tell the requester what is left for them: the live server needs `REQUIRE_ADMIN_2FA` left on, `MAIL_ALWAYS_TO` **not** set, and (to settle the shared-IP question) `SELECT ip_address, COUNT(*) FROM sessions GROUP BY ip_address;` run on `hris_production`; if everyone shows one address, `trustProxies` must be configured in `bootstrap/app.php` (a separate small task, needs their answer).
