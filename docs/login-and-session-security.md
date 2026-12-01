# Login and session security

Plain-language guide to what changed (2026-11-27), how to set it up, and how to check it. Technical details are in
[DOCUMENTATION.md](../DOCUMENTATION.md) section 3.3.

## What people will notice

| Who | What happens |
|---|---|
| Employee who is revoked, deactivated or not yet approved | Signed out on their next click, with a message on the login page. |
| Anyone left idle | A warning appears 5 minutes before the session ends. "Stay signed in" keeps working. Doing nothing signs them out. |
| Anyone sending a form after the session ended | Taken to the login page with "Your session has expired. Please log in again." |
| HR admin and superadmin | Must set up an authenticator app (such as Google Authenticator) before they can use anything else. |
| Anyone logging in or signing up | A security picture with bent, close-set letters. Typing it needs at least 2 seconds; a new picture appears after each try. |
| Someone trying sign-up or "Forgot password" many times | "Too many tries" under the email box, with how long to wait. |

Limits: sign-up 5 tries per hour per email; password reset 3 per 15 minutes per email; email code 5 tries per 10 minutes.
There are also high per-address ceilings (300 and 100 per hour) because the office may share one IP address.

## Emails

All HRIS emails share one green design with the DA logo (inside the message). The email-code message also has a
**Verify my email** button that works for 60 minutes (the code works for 10).

The buttons in emails sent in the background (approval, memos, announcements) use `APP_URL` from `.env`. It must be the
address people really open, or those buttons lead nowhere.

## Settings (`.env`)

| Setting | Live server | Developer PC |
|---|---|---|
| `REQUIRE_ADMIN_2FA` | `true` (also the default if missing) | `false` if you do not want to set up an app for test accounts |
| `SESSION_LIFETIME` | `120` (minutes) | same |
| `MAIL_ALWAYS_TO` | **empty** | your own test address, so real employees are never emailed |
| `APP_DEBUG` | `false` | `true` |
| `SESSION_SECURE_COOKIE` | `true` (the site uses https) | leave unset |

After changing `.env` run `php artisan config:clear` (on the server the deploy script rebuilds the cache).

## Which security check: our picture, or Google reCAPTCHA

| | `CAPTCHA_DRIVER=picture` (default) | `CAPTCHA_DRIVER=recaptcha` |
|---|---|---|
| What people see | Type the letters from a picture | Tick "I'm not a robot" |
| Internet | Not needed | Needed on the person's computer **and** the server |
| Keys | None | `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` |
| Privacy | Nothing leaves the office | Google receives data about the visitor: say so in the privacy notice |

To use Google's box:

1. At <https://www.google.com/recaptcha/admin> create a key of type **reCAPTCHA v2, "I'm not a robot" checkbox**.
2. Add every address people use to open the system to the key's domain list, including `localhost` on a developer PC.
3. Put both keys in `.env` (never in a chat or in Git), set `CAPTCHA_DRIVER=recaptcha`, run `php artisan config:clear`.

Google's published **test keys** (used on the developer PC while setting up) show a red "testing purposes only" notice and
**always pass**, so they protect nothing. If Google cannot be reached, nobody can log in: set `CAPTCHA_DRIVER=picture`.
Check Google's current free monthly limit before using it on the live server.

## Before deploying to the live server

1. Tell every HR admin and superadmin to install an authenticator app. They are asked to set it up at their next click.
2. At setup, each person must press **View Recovery Codes** and save them somewhere safe. They are not shown by
   themselves, and they are the way back in if the phone is lost.
3. Make sure the server's clock is correct: authenticator codes depend on the time, and a wrong clock refuses them all.
4. Check the settings table above.
5. Check which addresses the server sees: `SELECT ip_address, COUNT(*) FROM sessions GROUP BY ip_address;`
   If every row shows one address, the server is probably behind a proxy: tell the developer, because trusted proxies
   then need to be configured.

## Someone is locked out

| Problem | What to do |
|---|---|
| Lost phone, has a recovery code | Enter the recovery code at the two-factor step. |
| Lost phone and codes, or no phone to set it up | Set `REQUIRE_ADMIN_2FA=false` and run `php artisan config:cache`. This lifts the **setup** rule only. An account that already finished setup is still asked for a code; resetting it needs a change in the database by the developer. |
| "Too many tries" | Wait the time shown. |
| Signed out with "account is no longer active" | HR checks the account is approved and the profile is active. |

## Check it in a browser

1. Sign in as an HR admin without two-factor: you land on the setup page with a yellow notice. Scan, confirm, and see
   the recovery codes. Admin pages then open.
2. Set `SESSION_LIFETIME=7`, run `php artisan config:clear`, stay idle about 2 minutes: the warning appears. Try both
   buttons, and let it run out once. Put `120` back.
3. Open two tabs, leave one idle and keep typing in the other: neither signs you out.
4. Sign in as an employee, then deactivate them from an HR account: their next click goes to the login page.
5. While on the two-factor setup page, watch the notification bell for errors.
