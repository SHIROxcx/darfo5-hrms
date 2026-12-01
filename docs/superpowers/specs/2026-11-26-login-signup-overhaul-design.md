# Login, sign-up and session overhaul — design

Status: **approved with changes 2026-11-26** (the requester answered every call in section 2; changes are marked "changed 2026-11-26"). Nothing built yet. Five batches (A to E), each built, tested and reviewed on its own. Batch A first.

## 1. Intent and why
The requester tested the login and account-creation pages and found problems (division cannot be reselected, positions are a 1,110-item list that is not filtered by division, no email arrived, an unverified login does not lead to the code page, the review step repeats the name, the emails look like Laravel's default). An audit of login, sign-up and sessions then found more: employees who lose access stay signed in, sign-up and Forgot password have no rate limit, dev mail can reach real staff, and several rough edges in verification. This document is the agreed list of fixes.

## 2. Decisions the requester made (2026-11-26)
- A position can be used in **several divisions**; HR adds or removes positions per division, and sign-up shows only the chosen division's positions.
- Start of the position links: **only the (division, position) pairs current employees already have**; HR assigns the rest; sign-up has a "show all positions" fallback so nobody is blocked.
- Do all of audit items 1 to 8 (sign-out on lost access, rate limits, dev mail safety, unverified-account cleanup job, session-expired message, unverified login goes to the code page, friendly OTP failures, `/pending-approval`).
- **2FA with an authenticator app** for HR admin and superadmin, behind **one switch** so it can be removed later. Plus an **idle-timeout warning**.
- Verification **link** in the OTP email, and a **redesigned email** look.
- **Rate limits (changed 2026-11-26):** the office is self-hosted and people may all arrive from one IP address, so limits must not rely on the IP alone (see A2).
- **Unverified-account cleanup:** yes, delete accounts never verified within 7 days.
- **Verification link 60 minutes** and **`/pending-approval` only right after verifying:** accepted.
- **Same name (changed 2026-11-26):** **block** sign-up when the same name already exists, like the existing "this email is already registered" block. No HR badge (see C4).
- **Git:** do not commit anything now. Earlier uncommitted work and these features are committed **together later**, when the requester says so. Work stays on the current branch.
- Everything else (details below) is left to the builder or marked "my call" for the requester to correct.

## 3. Goals / non-goals / anti-goals
**Goals:** every item in section 5 works and has a Pest test; no one is locked out of sign-up; the app keeps the existing patterns (Fortify, Inertia, shadcn, reference-data pages).
**Non-goals (not now):** captcha on Forgot password; "change my email" on the verify page; a command or screen for a superadmin to reset someone's 2FA; email-code 2FA; per-division sign-up rules beyond the position filter; making employee division/section/position real foreign keys (they stay name strings in `employee_profiles`).
**Anti-goals (failure even if it works):** an employee still able to use the system after HR revokes them; HR or superadmin locked out by the 2FA rule with no way back; a typo or Gmail failure leaving a person unable to sign up; the sign-up page refusing someone whose position is simply not linked yet; any rule enforced only in the browser; dev testing emailing real staff.

## 4. Constraints
Laravel 12, Inertia + React 19, Tailwind v4, shadcn/radix, Pest. Follow the project skills: `architecture-guard`, `hrms-authz-check`, `admin-module`, `notify-employee`, `ui-consistency` (run finding-patterns before UI work). Never edit Wayfinder files (`resources/js/routes|actions|wayfinder`). **Ask before `php artisan migrate`** (two small migrations: B3 and D1). Roles enforced on the server. **Nothing is committed until the requester says so.** The current branch (`fix/pds-security-hardening`) holds 14 uncommitted files from earlier work; the requester decided (2026-11-26) to commit them **later, together with these features**, so work continues on this branch with everything uncommitted.

## 5. What changes

### Batch A — security and sessions
- **A1 Sign out employees who lose access.** A middleware on the authenticated web routes: an employee (not admin or superadmin) who is revoked, pending, or whose profile is inactive is logged out, session invalidated, redirected to `/login` (JSON requests get 401). Must **not** touch people who have not verified their email yet (they are signed in only to verify) and must leave `/logout` working. Done when the 4 failing tests in `tests/Feature/Auth/AccountStatusTest.php` pass and the other 5 still pass.
- **A2 Rate limits** on `POST /register` and `POST /forgot-password` (vendor routes, so by a small middleware or limiter). **Changed 2026-11-26:** keyed mainly by the **email being used**, because many people may share one IP (or the server may see only a proxy's IP): forgot-password 3 per 15 minutes per email; register 5 per hour per email; plus a loose per-IP ceiling that only stops floods (changed while building Batch A, because the office shares one address and sign-up day would hit 60: 300 per hour for sign-up, 100 per hour for password reset). Test that the next try with the same email is refused and that a different email from the same IP still works. Related, to check: the captcha picture route is limited to 30 a minute **per IP** (`routes/web.php`); if everyone shares an IP the office could hit it at the same moment (for example at 8 am), so raise it or key it differently. The app configures no trusted proxies (`bootstrap/app.php`); if the live server sits behind a proxy (the address in the live APP_URL differing from the server's own address suggests one), configure `trustProxies` so `request()->ip()` is the real address. The requester can see what the server records with `SELECT ip_address, COUNT(*) FROM sessions GROUP BY ip_address;` on `hris_production`.
- **A3 Dev mail safety.** Add `MAIL_ALWAYS_TO=<requester's own test address>` to the local `.env` (not committed; the requester gives the address, never the employee emails or the context email). Confirm `.env.example` documents it.
- **A4 Idle-timeout warning.** Client-side idle timer from real user activity (mouse, keys, scroll, click). Warn a few minutes before `SESSION_LIFETIME` (shared to the page as a prop), with "Stay signed in" (a light authenticated request) and "Log out". On timeout, log out and land on `/login` with the B6 message. The builder must check whether background polling (notifications, Reverb) keeps the server session alive; if so the client enforces the logout.
- **A5 2FA for HR admin and superadmin.** One env switch (my call: `REQUIRE_ADMIN_2FA`, default on). When on, an admin or superadmin without a confirmed authenticator is sent to the existing `/settings/two-factor` page and can reach only that page, its Fortify endpoints, password confirmation and `/logout`; JSON gets 403. Existing admins are forced to set it up at their next login. Show the recovery codes clearly at setup. Switch off = nothing changes.

### Batch B — sign-in and verification
- **B1** An unverified person who logs in with the right password is signed in and taken to `/email/verify` (the code page). The sentinel `redirect_to_verify` and its error text go away. The verified check stays before the approval checks.
- **B2 Verification link** in the OTP email: a signed URL (my call: valid 60 minutes, the code stays 10). One shared place verifies the email for both the code and the link (marks open codes used, fires `Verified` once). Fix the link route so it no longer announces the new user twice. Clicking the link of an already-verified or already-approved account must not error.
- **B3 OTP robustness.** Catch a failed send, log it, and return JSON with a plain message ("We couldn't send the email right now. Try again in a few minutes, or contact the HR office.") instead of a 500. Store codes **hashed** (sha256); a migration widens `email_verification_otps.otp` from 6 to 64 characters (old codes just expire).
- **B4 Cleanup job.** A daily scheduled command deletes accounts that never verified within 7 days (my call; `--days` option). Only users whose only role is `employee`; also their leftover OTP rows. Check that deleting a user removes its profile and PDS rows (reuse the admin destroy logic if cascades are not enough). Pest test. The live server needs a scheduler task for this and for the existing scheduled jobs; **not checked yet**.
- **B5 `/pending-approval`** shows only right after verifying (my call: the OTP success and the link redirect to a short-lived signed URL; any other visit goes to `/login`).
- **B6 Session-expired message.** *Moved to Batch A as Task 4 (A6) on 2026-11-26, because the idle warning needs it.* Share a `flash` prop through `HandleInertiaRequests`, show it on the login page, delete the dead block at `login.tsx:33-37`.

### Batch C — sign-up page
- **C1** *Built 2026-11-27* with the existing `components/combobox.tsx` (position is not cleared on a division change until Batch D links them). One searchable picker (shadcn Command + Popover, check `ComboboxOption`/`SelectOption` first) for division, section and position: type to search, full list when opened, a ✕ to clear, keyboard accessible. Only values from the list are accepted (no typed free text). Choosing a division clears section and position.
- **C2** Review step shows **Full Name once** (it already contains the extension); remove the First, Middle, Last and Ext rows.
- **C3 Server validation.** `division` must exist; `section_unit` must exist **and belong to that division**; `position` must exist; `salary_grade` is taken from the position row, not from the browser. The position is **not** required to be linked to the division (the "show all" fallback must work).
- **C4 Same-name block (changed 2026-11-26).** In `CreateNewUser`, right after the captcha and with the other checks (so it cannot be probed without solving the picture), refuse sign-up when another account has the **same first, middle, last name and extension**, compared ignoring case and extra spaces (a blank middle name equals a blank one). Only accounts whose **email is verified** count, so a person who mistyped their email and left an unverified account behind can sign up again at once. The message says: this name is already registered; if it is you, log in or contact HR; if you are a different person with the same name, add your middle name or extension, or contact HR. A real namesake with an identical full name has to go through HR (see risks). No HR badge, no new column; the error shows under the name fields on step 2.

### Batch D — positions per division
- **D1** Table `division_position` (division_id, position_id, unique pair, cascade on delete) and `Division::positions()` / `Position::divisions()`. The migration seeds it from the distinct (division, position) pairs in `employee_profiles`, matched by name; unmatched pairs are skipped and counted. Ask before migrating.
- **D2 HR panel** on the Divisions & Sections page (same roles as today: admin and superadmin): list a division's positions, search, add an existing position, create a new one and link it, ✕ remove (removing only affects future sign-ups; the existing "cannot delete a position held by employees" rule stays). A list of **unassigned positions** so gaps are visible.
- **D3 Sign-up** loads the chosen division's positions only; the "My position isn't listed, show all" box loads every position. Public `/divisions` and `/positions` get a throttle and stop returning more than the page needs.

### Batch E — email redesign
*Built 2026-11-27, together with B2 (the verification link).*
- **E1** One green theme with the DA header, plain words and one clear button: publish the mail views, add a theme, set it in `config/mail.php`. Covers the OTP (code panel + "Verify my email" button), approval, password reset (customise Fortify's reset mail), memo and announcement emails.
- **E2** The logo goes **inline (CID)** because the server's address is internal and outside inboxes cannot load a hosted image. The builder checks it also renders in the preview/test path.

## 6. Approaches considered
- **Positions:** (A, chosen) explicit link table, division shows only linked positions; (B) a position with no links shows everywhere, no setup but removing the last link silently widens it; (C) one division per position, ruled out by the requester.
- **2FA:** (1, chosen) authenticator app, already built, forced for admins; (2) email code at every login, ruled out because a Gmail failure (it happened on the server) would lock every admin out.
- **Rollout of position links:** (1, chosen) seed from current employees plus the show-all fallback; (2) link every position to every division, nothing changes on day one but HR must trim 1,000+ per division.

## 7. Left to the builder
Names of classes, routes and the env switch; exact copy of messages; where in the layout the idle warning lives; how the throttle is attached to Fortify's routes; test layout.

## 8. Risks to watch
- Blocking a same name also blocks a real namesake whose full name (including middle name and extension) is identical to a verified account's. They must contact HR; there is no HR override screen yet. Say so if one is wanted.
- If the only superadmin loses their phone and recovery codes, getting back in is a database edit (a reset command is a non-goal for now).
- An email scanner that opens the verification link will verify the address (accepted).
- The approval email is queued: it only goes out if the queue worker runs on the server. The 535 Gmail refusal on the server is separate and still open.
