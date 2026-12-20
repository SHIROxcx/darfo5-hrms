---
tags: [roles, security]
status: current
last_updated: 2026-12-18
related_files:
  - database/seeders/RoleAndPermissionSeeder.php
  - app/Models/User.php
  - app/Http/Middleware
  - app/Policies/MemoPolicy.php
  - app/Broadcasting/MemoChannel.php
  - routes/web.php
  - routes/channels.php
  - resources/js/components/app-sidebar.tsx
---

# Roles and permissions

## Roles asked for, and what exists
| Role asked for | In code | Notes |
|---|---|---|
| Super Admin | `superadmin` | created only by the seeder |
| HR / Admin | `admin` | one role; the screens call it HR |
| Employee | `employee` | needs a verified email and HR approval |
| Co-Admin | none | planned, duties not defined |
| Division Chief | none | needed for [[Travel-Order]] |
| Director / ORED | none | ORED exists only as an office name |
| Applicant | `applicant` | built 2026-12-17 ([[Hiring]]); signs up at `/register` (New applicant or Past employee card), no HR approval, fenced by `RestrictApplicants`; becomes `employee` only when HR presses **Hire** (the role is swapped, not added) |

Each account has one role. Superadmin changes it between `admin` and `employee` ([[Roles]]).

## Access matrix
"Own" = only their own record.

| Action | Superadmin | HR admin | Employee |
|---|---|---|---|
| Fill in own PDS ([[PDS]]) | yes (no menu link) | yes | yes |
| View or print others' PDS, WES, uploads | yes | yes | no |
| View a profile ([[Profile]]) | any | any | own |
| Edit personal details and photo | own | own | own |
| Edit agency details (position, division…) | yes | yes | no |
| Approve, revoke, inactivate, delete employees ([[Employees]]) | **no** | yes | no |
| Add, edit, import service records ([[Service-Records]]) | yes | yes | no |
| Service record PDF | any | any | own |
| File leave ([[Leave]]) | route only | route only | yes (Form 6: permanent) |
| Approve or deny leave | yes | yes | no |
| Request an ID ([[ID-Creation]]) | route only | route only | yes |
| ID request queue | **no** | yes | no |
| Preview or print any ARTA ID | yes | yes | no |
| Chat with employees and applicants, answer in HR's shared inbox ([[Chat]]) | yes | yes | no (an employee or an applicant has their own chat with HR) |
| Manage memos and announcements ([[Documents]]) | yes | yes | no |
| Read published memos | yes | yes | yes |
| Reference data ([[Reference-Data]]) | yes | yes | no |
| User management, role change ([[Roles]]) | yes | no | no |

Anyone, without signing in: sign-up (the one `/register` page for employees and applicants; `/apply` redirects there), login, password reset, the QR check page, and the **job openings** (`/jobs`, `/jobs/{id}`: open jobs only, advertisement text only; [[Hiring]]).

## Applicant
An applicant's account is approved and verified like an employee's, so the "signed in" checks alone would let them into every employee page. `RestrictApplicants` (global web middleware, runs before route-model binding) refuses everything except:

| Allowed | Route names or paths |
|---|---|
| Home | `dashboard` (sends the applicant to the job board) |
| Apply button of the public job page | `public.jobs.apply` (`/jobs/{id}/apply`: sends the applicant to the job's page in their own corner; the public job pages themselves need no login, so the lock does not touch them) |
| My Application, job openings | `applicant.*`: `/applicant/application`, certificates and their files, `/applicant/jobs`, a job's details page and applying (the controllers check the owner; the routes also need the role `applicant`) |
| Own PDS and its PDFs | `pds.*` (the controllers still allow the owner only) |
| Bell | `notifications.*` |
| Messages (own chat with HR, [[Chat]]) | `chat.*`: `/messages` |
| Email code, session | `verification.*`, `/otp/*`, `session.*`, `logout` |
| Account settings | `profile.edit`, `profile.update`, `user-password.*`, `appearance.edit`, `two-factor.*`, `password.confirm*`, `/settings` |
| Lists the PDS needs | `/api/locations/*`, `/api/eligibilities` |
| Live channels | `/broadcasting/auth` (the `memos` and `admin.notifications` channels refuse them; their own user channels work) |

Only pages that need a login are guarded: a public page (home, login, `/apply`, register, password reset) is open to a signed-in applicant like anyone else, and is **not** 403. Everything else that needs a login is 403: leave, ID, memos, announcements, the employee profile page, service records, all `admin/*` and `superadmin/*`. A page added later is closed until it is added to the list in `app/Http/Middleware/RestrictApplicants.php`, and to the copy in `tests/Feature/Applicant/ApplicantAccountTest.php`.

Hiring: `POST /admin/applicants/{id}/hire` (role `admin` only) removes `applicant`, assigns `employee` and creates the `employee_profiles` row in one step. The superadmin role screen refuses to change an applicant's role. Someone hired keeps their `applicant_profiles` row, so HR can still open their application page (`admin.applicants.show`); everyone else without that row, an ordinary employee included, is 404 there. Their scanned new-hire requirements (`new-hire-files.*`, [[Hiring]]): the owner uploads, opens and removes; admin and superadmin open anyone's; applicants are locked out (not on the list).

## Where access is enforced
Checked in this order on every request.

| Layer | What it does |
|---|---|
| `EnsureAccountIsActive` | signs out an employee who lost approval or became inactive. Skips admin and superadmin, and unverified users |
| `RequireTwoFactorForAdmins` | admin and superadmin without two-factor can only set it up or log out (JSON requests get 403) |
| `ThrottleAuthForms` | limits sign-up and forgot-password per email and IP |
| `RestrictApplicants` | an applicant can open only the pages listed under Applicant above (403 otherwise) |
| Route middleware | `auth`, `verified`, `role:` ([[API]]) |
| Controller | ownership checks (PDS save and files, PDFs, profile), admin check for announcements, `manage employees` for agency details |
| Policy | `MemoPolicy` and the `visibleTo` scope (a hidden memo is 404) |
| Channels | `routes/channels.php`, `MemoChannel` |

**Never rely on the screen to hide something.** Checklist when adding a route: `.claude/skills/hrms-authz-check/SKILL.md`.

## Permissions (spatie)
| Permission | Superadmin | Admin | Employee | Checked in code |
|---|---|---|---|---|
| `manage employees` | yes | yes | no | **yes** (agency details on a profile) |
| `manage users` | yes | no | no | no |
| `manage roles` | yes | no | no | no |
| `view own profile` | yes | yes | yes | no |
| `view payroll` | yes | yes | no | no |

Everything else is decided by role. Some code also asks for an `hr` role that does not exist (`UserProfileController`, `PdsPdfController`).

## Account state (independent of role)
`is_approved`, `access_revoked_at`, `email_verified_at`, and `employee_profiles.is_active`. Table of states: [[Employees]]. Use `isPendingApproval()`, `isRevoked()`, `scopePendingApproval()`. Admin and superadmin skip the approval checks.

## What the menu shows
The menu shows less than the routes allow: HR has no **My Leave** or **My ID** link; superadmin has neither, no PDS and no **Employee Management**. Full menu: [[Dashboard-and-Notifications]].

## Seeded accounts
The seeder creates one superadmin and one HR account with a **default password**. Change it on any real server.

## Open items
- Superadmin cannot approve accounts or open the ID queue, but can decide leave and print IDs. Decide if that is intended.
- Role changes, approvals and deletions are not logged.
- No rule stops an admin deciding their own leave.

See [[Workflows]].
