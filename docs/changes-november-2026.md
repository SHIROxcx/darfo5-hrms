# DARFO5 HRMS: changes from 18 to 29 November 2026

| | |
|---|---|
| Prepared | 29 November 2026 |
| Repository | `darfo5ict/darfo5-hrms`, branch `main` |
| Version on GitHub | `ec64a98` (25 November 2026), checked against GitHub on 29 November |
| Starting point | `3e030f3` (29 October 2026), the last commit before this work |
| Author of the changes | Jomel |

> **This is a snapshot of 29 November, taken before Part B was committed.** Added on 30 November and not covered below: the `module-docs` skill; Work Experience Sheet fixes (dates print as entered, blank dates stay blank, a job stays on one page); and the official row counts on PDS continuation sheets C6, C8 and C11.

The work is in two parts:

| Part | Where it is | Size |
|---|---|---|
| **A. Already on GitHub** | 9 commits, 18 to 25 November | 200 files, 14,315 lines added, 2,066 removed |
| **B. Not on GitHub yet** | Uncommitted on branch `fix/pds-security-hardening`, on the development PC | 41 files changed and 37 new files (this document included). 7 of the new files are held back, see [section 7](#7-open-items) |

---

## 1. Summary

| Area | What is different now | Part |
|---|---|---|
| Personal Data Sheet | Revised 2026 CS Form 212, checks on the server, uploads stored privately, fixed printed pages | A |
| Memos | New module: HR uploads and publishes memos, employees read them and are notified | A, preview in B |
| Announcements | One uploaded file each, history page, private file storage | A |
| Sign-in security | Security code on sign-in and sign-up, optional Google reCAPTCHA, rate limits | A and B |
| Sessions | Removed employees are signed out, idle warning, clear "signed out" messages | B |
| Two-factor sign-in | Required for HR admin and superadmin | B |
| Sign-up and email check | Searchable pickers, "Verify my email" button, safer code handling | B |
| Emails | One green HRIS design with the logo; test tools for real Gmail | A and B |
| Look of the system | Accessible green theme and a more readable font | A |
| Delivery | Automatic checks on GitHub, manual deploy button, database backup, deploy script fixes | A and B |
| Package security | 68 known warnings in PHP packages reduced to 0 | B |

---

## 2. Part A: already on GitHub

### A1. Environment example corrected (`83ca8b4`, 18 Nov)
`.env.example` now defaults to MySQL and Reverb, and lists every `REVERB_*` and `VITE_REVERB_*` key.

### A2. Project guides (`df39ddd`, 18 Nov)
Nine project skills under `.claude/skills/`, a plan and usage guide (`skills.md`, `skills-guide.md`) and `hr-policy-questions.md`, the leave, DTR and SPMS rules HR still has to confirm.

### A3. Personal Data Sheet, 2026 update (`85f80df`, 23 Nov, 86 files)
- PDS sections and the printed PDS and Work Experience Sheet follow the revised 2026 CS Form 212, with continuation pages for long lists.
- Every PDS save is checked on the server (`PdsRules`: length and format limits). The forms show the same limits in plain words.
- Passport photo, signature and certificates moved to the **private disk** and are served by `PdsFileController` after an access check.
- Clear messages when PHP refuses an upload or a save fails. A section is marked saved only when it really saved.
- References photo and signature layout fixed; reusable signature pad added.
- Tests for sign-in and sign-up input and for PDS limits, formats, uploads and printed wording.

### A4. Memos module (`77cd2e4`, 23 Nov, 79 files)
- HR (admin and superadmin) get a Memos tab; employees get a read-only one.
- Drafts, publish, withdraw with a reason, and restore.
- On publish: a bell notice, a queued email and a live update on the private `memos` channel.
- Employees see published memos only. Files are served from the memo record alone, so a request cannot name a file path.
- A history log (`record_events`) for memos and announcements. Announcements are soft-deleted, have a history page, and their files moved to the private disk.
- The written-memo, signatory and numbering features in this commit were **removed again** in A7.

### A5. Checks and deployment (`a5e0c6c`, 23 Nov)
- `ci.yml`: on pull requests and pushes to `main`, installs, builds, type-checks and runs all tests (these can fail the run). Code style and security advisories only warn.
- `deploy.yml`: a manual "Deploy to production" button for a runner on the office server. It checks the commit passed, backs up the database, then runs `deploy.ps1`.
- `backup-database.ps1` keeps the newest 14 database copies. Guide: `docs/ci-cd.md`.
- Fixed `npm run types` and a queue worker crash in `composer dev`. Five outdated starter tests are marked as skipped.
- **The one-time server setup for the deploy button is not done yet.**

### A6. Security code and email tools (`cb4d490`, 23 Nov)
- A self-hosted picture code on sign-in and on the last step of sign-up. No outside service.
- Only a hash of the answer is kept; each picture works once and expires after 5 minutes. The code is checked before anything else, so the other fields cannot be used to probe accounts.
- `php artisan mail:test <address>` sends a test email and explains failures in plain words.
- `MAIL_ALWAYS_TO` sends every email to one test inbox. Guide: `docs/email-gmail-setup.md`.

### A7. Upload-only memos and announcements (`eb36ae3`, 24 Nov)
- A memo is only an uploaded file. Its subject is the file name and its date is the day it is published.
- Written memos, signatories, generated memo PDFs and numbering were removed.
- An announcement is one uploaded file; title, date and category are automatic. Auto-delete stays.
- The migration refuses to run if any memo was written inside the system.

### A8. Theme (`348e802`, 25 Nov)
Accessible greens and grays and the Atkinson Hyperlegible font. This is the foundation only; later redesign phases are not started.

### A9. Reference files (`ec64a98`, 25 Nov)
`AGENTS.md`, the 2026 PDS reference forms under `Files/`, and a `.gitignore` entry.

---

## 3. Part B: not on GitHub yet

### B1. People who lose access
- An employee who is revoked, not approved or inactive is signed out on their **next request**, and the sign-in page says why (`EnsureAccountIsActive`). Before, they stayed signed in until the session ended.
- HR admin and superadmin are never blocked by this check, so revoking an HR account removes its sessions at once.
- A person still verifying their email is not affected.

### B2. Idle time and expired sessions
- A warning appears 5 minutes before the session ends, with **Stay signed in** and **Log out now**.
- Activity is shared between browser tabs. The page contacts the server while the person is active and once more after their last click or key press.
- With no activity, the person is signed out and told why.
- A form sent after the session expired now reaches the sign-in page with "Your session has expired". Before, that message handler never ran.

### B3. Two-factor sign-in for HR admin and superadmin
- Until an authenticator app is set up, they can only reach the setup page, password confirmation and logout.
- Controlled by `REQUIRE_ADMIN_2FA` (on by default).

### B4. Limits on repeated tries

| Action | Limit |
|---|---|
| Sign-up | 5 per hour per email; 300 per hour per network address |
| Forgot password | 3 per 15 minutes per email; 100 per hour per network address |
| Security-code picture | 120 per minute per address (was 30) |
| Email code, sending | 3 per 5 minutes per email |
| Email code, checking | 5 per 10 minutes per user |
| "Verify my email" link | 20 per minute |

Limits count by email first because the whole office may share one network address.

### B5. Security check on sign-in and sign-up
- The picture is harder for programs to read: touching, tilted, bent letters. An answer faster than 2 seconds is refused, and a hidden trap field catches bots.
- Optional **Google reCAPTCHA** (`CAPTCHA_DRIVER=recaptcha`). Without both keys the picture is used. If Google cannot be reached, sign-in is refused until the driver is switched back.

### B6. Email verification
- The code is checked only against the **signed-in person's own email**. Before, the request could name another email address.
- The code email has a **Verify my email** button (60 minutes; the code lasts 10). Code and button share one routine, so HR is told about a new sign-up once.
- Reloading the code page keeps the code that still works. **Resend code** sends one email (it sent two).
- A code is saved only after its email has been sent.
- If the live-update server is down, verification still completes.

### B7. Sign-up page
- Searchable pickers with a clear button for division, section and position; positions show their salary grade.
- Choosing another division clears the section.

### B8. Memos
The file (PDF or picture) shows on the page itself, beside the list for employees and on both memo pages. Word files are download only.

### B9. Emails
One green HRIS design for all emails, with the logo sent inside the message (`EmbedEmailLogo`) because the server address is internal. The password-reset email is rewritten in plain words.

### B10. Other fixes
- The local-only service record preview now allows only the owner or HR.
- The superadmin menu item **Roles & Permissions**, which led to a missing page, was removed. Roles are changed in User Management.
- New database tables are always created as InnoDB (`config/database.php`).
- `deploy.ps1` clears cached routes before building, which had broken a deploy.
- `docs/ci-cd.md` gained server checks and a corrected rollback procedure.

### B11. Package security update
Only `composer.lock` changed. Known advisories went from **68 to 0**. The packages still support PHP 8.2 and later.

| Package | Before | After |
|---|---|---|
| laravel/framework | 12.52.0 | 12.74.0 |
| guzzlehttp/guzzle | 7.10.0 | 7.17.0 |
| league/commonmark | 2.8.0 | 2.10.10 |
| symfony/http-foundation | 7.4.5 | 7.4.25 |
| dompdf/dompdf | 3.1.5 | 3.1.6 |

### B12. Presentation sample data
`php artisan db:seed --class=PresentationDemoSeeder` fills one demo employee (`permanent1`) and sample records for a presentation. It **replaces that employee's PDS**, sends no email and refuses to run in production.

---

## 4. Database changes

| Migration | Commit | Effect |
|---|---|---|
| `add_monthly_salary_to_pds_work_experience_table` | A3 | New salary column |
| `move_pds_files_to_private_disk` | A3 | Moves uploaded PDS files |
| `change_announcement_body_to_text` | A4 | Longer announcement text |
| `create_record_events_table` | A4 | History log |
| `add_deleted_at_to_announcements_table` | A4 | Soft delete |
| `create_signatories_table`, `create_memos_table`, `create_memo_signatories_table` | A4 | Memo tables |
| `make_memos_upload_only` | A7 | Drops the signatory tables and written-memo columns |
| `make_announcement_body_optional` | A7 | Announcement text optional |

**Part B adds no migrations.**

---

## 5. New settings in `.env`

| Setting | Live server | Developer PC | Part |
|---|---|---|---|
| `DB_*`, `BROADCAST_CONNECTION`, `REVERB_*`, `VITE_REVERB_*` | real values | see `.env.example` | A |
| `CAPTCHA_ENABLED` | `true` | `true` (tests switch it off) | A |
| `MAIL_ALWAYS_TO` | **empty** | your own test inbox | A |
| `CAPTCHA_DRIVER` | `picture`, or `recaptcha` | same | B |
| `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY` | only for `recaptcha` | test keys protect nothing | B |
| `REQUIRE_ADMIN_2FA` | `true` | `false` if wanted | B |

Run `php artisan config:clear` after changing them.

---

## 6. Testing

### Automated, 29 November

| Run | Result |
|---|---|
| Copy of exactly what would be committed (the 7 held-back files left out) | **947 passed, 0 failed**, 5 skipped |
| Whole development folder | 953 passed, 52 failed (all in the 7 held-back files), 5 skipped |
| Frontend build and type check | Passed |
| Package security check | No advisories |
| Passwords and keys in the changes | None found |

The PHP tests ran before the last menu change, which changed no PHP; build and type check passed after it. Test files grew from 15 (starting point) to 48 (GitHub) and 65 (development PC, held-back files included).

### In a browser, 29 November
Done on a separate copy with sample data. Some steps switched off the security code or the two-factor rule, and shortened the idle time.

Worked: sign-in with the picture code, sign-up through HR approval, revoking access, two-factor setup and sign-in, idle warning and sign-out, publishing a memo, filing and approving leave, the PDS, Work Experience Sheet, service record, leave form and ID card PDFs, employees being refused admin pages and the other records tried, and every superadmin menu link.

### Not tested
The Google reCAPTCHA box in a browser, live pop-up notifications, real email delivery, `deploy.ps1`, the GitHub check on this version, the live server, and heavy use by many people. No full security audit was done.

---

## 7. Open items

### Held-back tests: protections that are not built
These 7 files fail on purpose until the fixes exist. **Leave them out of the commit**, or the GitHub check fails.

| Test file (under `tests/Feature/`) | Missing protection |
|---|---|
| `Admin/EmployeeActionsGuardTest.php` | HR must not change, revoke or delete HR, superadmin or their own account; deleting an employee must remove their files |
| `Admin/CompanyInfoTest.php` | Refuse repeated employee numbers, unknown employment types and over-long text |
| `Pds/PdsSaveSafetyTest.php` | A failed save must keep existing entries and remove stored files; clearing a section must not crash |
| `Pds/PdsOneRowPerEmployeeTest.php` | The database must allow one personal record per employee |
| `Pds/ProfilePersonalFormTest.php` | The profile form must refuse what the PDS refuses |
| `Pds/PdfLimitsTest.php` | Limit how often and how many PDFs are generated |
| `Auth/RegistrationAtomicTest.php` | A half-finished sign-up must not leave an account |

### Planned in the sign-up design, not built
Hashed email codes and a friendly message when sending fails; clean-up of never-verified accounts; guarding the pending-approval page; a review step without repeated name lines; server checks that division, section and position match; blocking a second account with the same name; positions per division. (The status line at the top of the design document is out of date.)

### Other
- The employee dashboard's Daily Time Record and Property Equipment tables are fixed sample rows.
- The development `.env` still names the app "ICT INVENTORY", which shows in browser tabs.
- The project has older code-style warnings.
- Live email: the office Gmail sender was refused (error 535) on 26 November and a temporary sender was set up. Switching back is open.

---

## 8. Putting Part B on the live server

Deployment notes say the server was updated to `ec64a98` on 25 November 2026; this was not re-checked.

**Before**
1. Commit without the 7 held-back files, push, and confirm the GitHub check passes.
2. Back up the database, `storage/app` and `.env`.
3. Tell every HR admin and superadmin to install an authenticator app. They must set it up at their next click and should save the recovery codes.
4. Check the server clock (authenticator codes depend on it) and that PHP's `gd` extension is on.
5. Set the settings in section 5. `APP_URL` must be the address people open, or email buttons break.

**Deploy:** run the deploy script as described in `docs/ci-cd.md`. It downloads the updated packages, so the server needs internet access at that point.

**After:** check sign-in, one PDF, one email and a live notification. Then run `SELECT ip_address, COUNT(*) FROM sessions GROUP BY ip_address;`. One address for everyone suggests a proxy that needs configuring.

More detail: [login-and-session-security.md](login-and-session-security.md).

---

## Appendix: files in Part B

### Server code
| File | Change |
|---|---|
| `app/Http/Middleware/EnsureAccountIsActive.php` (new) | Signs out employees who lost access |
| `app/Http/Middleware/RequireTwoFactorForAdmins.php` (new) | Forces two-factor setup |
| `app/Http/Middleware/ThrottleAuthForms.php` (new) | Sign-up and password limits |
| `app/Http/Controllers/SessionController.php` (new) | Keep-alive and idle sign-out |
| `app/Listeners/EmbedEmailLogo.php` (new) | Logo inside emails |
| `app/Http/Controllers/OtpController.php` | Safer code sending and checking, verify link |
| `app/Http/Controllers/Admin/EmployeeController.php` | Revoke removes sessions of HR accounts only |
| `app/Http/Controllers/SuperAdmin/UserController.php` | Same |
| `app/Http/Controllers/MemoController.php` | File details for the preview |
| `app/Http/Controllers/Settings/TwoFactorAuthenticationController.php` | Says when setup is required |
| `app/Http/Middleware/HandleInertiaRequests.php` | Shares messages and session length with pages |
| `app/Support/Captcha.php`, `app/Concerns/CaptchaValidationRules.php` | Harder picture, reCAPTCHA, trap field |
| `app/Models/User.php` | Shared email confirmation; two-factor rule |
| `app/Providers/AppServiceProvider.php` | Password-reset email |
| `app/Providers/FortifyServiceProvider.php` | reCAPTCHA key for the pages |
| `app/Events/NewUserRegistered.php` | Survives a live-update server outage |
| `app/Mail/OtpMail.php` | Carries the verify link |
| `routes/web.php` | New routes, limits, preview access |
| `bootstrap/app.php` | Registers the new checks; fixes the expired-session message |

### Screens
| File | Change |
|---|---|
| `resources/js/components/idle-timeout-warning.tsx` (new) | Idle warning |
| `resources/js/components/recaptcha-box.tsx` (new) | reCAPTCHA box |
| `resources/js/components/memo-file-preview.tsx` (new) | Memo preview |
| `resources/js/components/captcha-field.tsx` | Picks picture or reCAPTCHA |
| `resources/js/components/combobox.tsx` | Clear button, hints, accessibility |
| `resources/js/components/app-sidebar.tsx` | Removed the dead menu item |
| `resources/js/layouts/app-layout.tsx` | Mounts the idle warning |
| `resources/js/pages/auth/login.tsx` | Messages, security check |
| `resources/js/pages/auth/register.tsx` | New pickers |
| `resources/js/pages/auth/verify-email.tsx` | Resend and reload behaviour |
| `resources/js/pages/settings/two-factor.tsx` | "Required" notice |
| `resources/js/pages/Memos/Index.tsx`, `resources/js/pages/Memos/Show.tsx`, `resources/js/pages/Admin/Memos/Show.tsx` | Preview |
| `resources/js/types/memo.ts` | Preview fields |

### Emails
`resources/views/emails/otp.blade.php`, new files `resources/views/vendor/mail/html/header.blade.php`, `resources/views/vendor/mail/html/footer.blade.php`, `resources/views/vendor/mail/html/layout.blade.php`, `resources/views/vendor/mail/html/themes/hris.css`, `resources/views/vendor/mail/text/header.blade.php`, `resources/views/vendor/mail/text/footer.blade.php`, and `public/images/email-logo.png`.

### Settings, tools and documents
| File | Change |
|---|---|
| `config/captcha.php`, `config/database.php`, `config/fortify.php`, `config/mail.php` | New options |
| `.env.example`, `phpunit.xml` | New settings; tests pin them |
| `composer.lock` | Security update |
| `deploy.ps1`, `docs/ci-cd.md` | Deploy fixes |
| `database/seeders/PresentationDemoSeeder.php` (new) | Sample data |
| `DOCUMENTATION.md`, `.claude/skills/hrms-authz-check/SKILL.md` | Updated to match |
| `docs/login-and-session-security.md` (new) | Plain-language security guide |
| `docs/superpowers/specs/2026-11-26-login-signup-overhaul-design.md` (new) | Design |
| `docs/superpowers/plans/2026-11-26-login-signup-batch-a-security-sessions.md` (new) | Plan |
| `docs/changes-november-2026.md` (new) | This document |

### Tests

| File (under `tests/Feature/`) | Covers |
|---|---|
| `Auth/AccountStatusTest.php` (new) | Losing access, revoke |
| `Auth/AdminTwoFactorRequiredTest.php` (new) | Two-factor rule |
| `Auth/AuthFormThrottleTest.php` (new) | Sign-up and password limits |
| `Auth/OtpSendTest.php`, `Auth/OtpVerifyTest.php` (new) | Email codes |
| `Auth/SessionActivityTest.php`, `Auth/SessionNoticeTest.php` (new) | Idle time and messages |
| `Auth/CaptchaTest.php` | Security check |
| `Memos/MemoAccessTest.php` | Preview access |
| `Mail/EmailDesignTest.php` (new) | Email design and verify link |
| `LocalPreviewAccessTest.php` (new) | Service record preview |
| `PresentationDemoSeederTest.php` (new) | Sample data |
| The 7 files in section 7 (new) | Held back |

---

## Repeating this comparison

```
git fetch origin
git log 3e030f3..origin/main --stat      # Part A
git diff origin/main --stat              # Part B, changed files
git status --untracked-files=all         # Part B, new files
```
