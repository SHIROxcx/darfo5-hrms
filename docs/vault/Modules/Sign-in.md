---
tags: [module, auth, security]
status: in progress
last_updated: 2026-12-08
related_files:
  - app/Providers/FortifyServiceProvider.php
  - app/Providers/AppServiceProvider.php
  - app/Actions/Fortify/CreateNewUser.php
  - app/Http/Controllers/OtpController.php
  - app/Http/Controllers/CaptchaController.php
  - app/Http/Controllers/SessionController.php
  - app/Support/Captcha.php
  - app/Mail/OtpMail.php
  - app/Http/Middleware/EnsureAccountIsActive.php
  - app/Http/Middleware/RequireTwoFactorForAdmins.php
  - app/Http/Middleware/ThrottleAuthForms.php
  - resources/js/pages/auth
  - resources/js/components/idle-timeout-warning.tsx
  - resources/js/components/captcha-field.tsx
  - config/captcha.php
  - config/fortify.php
  - docs/superpowers/specs/2026-11-26-login-signup-overhaul-design.md
  - docs/login-and-session-security.md
---

# Sign-in

Sign up, verify the email, wait for HR approval, log in. Laravel Fortify plus custom code.

## Sign-up (`/register`)
1. **Terms & Conditions**: data privacy consent (cites CSC Resolution No. 2500358). **I Agree**.
2. **Account Information**: names, suffix (Jr., Sr., I–V), agency (fixed: DA RFO 5), division → section, position (brings the salary grade), employment type, employee number (optional), email, mobile, password.
3. **Review & Submit**, with the security code.

`CreateNewUser` checks the code first (so email "already registered" cannot be probed), then creates in one transaction: `users` (not approved), `employee_profiles`, `pds_personal_info` (mobile, employee number), role `employee`.

## Email verification
- `/email/verify` sends a 6-digit code on opening. A code still valid is not replaced; only **Resend code** replaces it.
- Code: valid 10 minutes; 3 sends per 5 minutes; 5 tries per 10 minutes. Only the signed-in user's own email can be verified.
- The email also has a **Verify my email** link: signed, 60 minutes, works without signing in.
- Success signs the person out and shows `/pending-approval`; HR is told live ([[Employees]]).
- `User::sendEmailVerificationNotification()` does nothing on purpose.

## Log in (`/login`)
Order of checks:
1. security code → 2. email and password format (≤255) → 3. user and password → 4. unverified: signed in only to verify → 5. admin and superadmin pass here → 6. revoked, pending, or inactive: refused with that reason → 7. two-factor challenge if enabled.

## Security code (captcha)
- Default: own picture, 5 characters without look-alikes, single use, valid 5 minutes, answers under 2 seconds refused, hidden trap box. Stored only as a keyed hash in the session.
- Needs PHP `gd`; else a weaker SVG.
- `CAPTCHA_DRIVER=recaptcha` with both keys switches to Google. If Google cannot be reached, the check fails.
- `CAPTCHA_ENABLED=false` turns it off.

## Rate limits
| Form | Limit |
|---|---|
| Login | 5 a minute per email + IP |
| Two-factor code | 5 a minute |
| Sign-up | 5 an hour per email, 300 an hour per IP |
| Forgot password | 3 per 15 minutes per email, 100 an hour per IP |
| Captcha picture | 120 a minute per IP |

## Passwords
- Production: 12–64 characters, upper, lower, number, symbol, and not in known leaks. Other environments: at least 8.
- Reset by email link (`/forgot-password`).

## Two-factor
Authenticator app with recovery codes. **Required for admin and superadmin** (`REQUIRE_ADMIN_2FA`, default on): until set up they are sent to `/settings/two-factor`.

## Sessions
- Database driver; `SESSION_LIFETIME` default 120 minutes.
- **Are you still there?** appears 5 minutes before an idle session ends; any input stays signed in; all tabs share the clock.
- Expired page token (419) → login with "Your session has expired."
- Lost access mid-session → signed out on the next request.

## Routes
`/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/two-factor-challenge`, `/logout` (Fortify); `/captcha`, `/email/verify`, `/email/verify/{id}/{hash}`, `/otp/send`, `/otp/verify`, `/pending-approval`, `/session/keep-alive`, `/session/idle-logout`. See [[API]].

## Tables
`users`, `email_verification_otps`, `password_reset_tokens`, `sessions` ([[Database]]).

## Tests
`tests/Feature/Auth/` (captcha, sign-up input, login input, codes, two-factor, throttles, session notices). List: [[Tests]].

## Open items
- Password reset and change-password screens say **8** characters; the live server requires **12**, so a person can pass the checklist and still be refused.
- From the 2026-11-26 plan:
  - B1: unverified login still uses the `redirect_to_verify` error marker
  - B3: codes stored in plain text; a failed email send is not caught
  - B4: no clean-up of accounts that never verify
  - B5: `/pending-approval` opens for anyone
  - C3: server does not check that division, section and position exist or belong together
  - C4: no block on a second account with the same full name
  - D: positions per division (no link table); public `/divisions`, `/positions` have no sign-in and no throttle
  - Not checked: C2 (name shown once on review step)
- Email: the server was left on a temporary sender account (2026-11-26); switch to the office account.
- Seeded default accounts use a default password; change it on any real server.
