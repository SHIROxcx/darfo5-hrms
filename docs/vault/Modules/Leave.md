---
tags: [module, leave]
status: in progress
last_updated: 2026-12-08
related_files:
  - app/Services/LeaveService.php
  - app/Services/LeaveApplicationPdfService.php
  - app/Services/HolidayService.php
  - app/Http/Controllers/LeaveController.php
  - app/Http/Controllers/LeaveApplicationController.php
  - app/Http/Controllers/Admin/LeaveController.php
  - app/Http/Requests/StoreLeaveApplicationRequest.php
  - app/Models/LeaveRequest.php
  - app/Models/LeaveType.php
  - app/Models/LeaveCredit.php
  - resources/js/pages/Employee/Leave/Index.tsx
  - resources/js/pages/Employee/Leave/Apply.tsx
  - resources/js/pages/Admin/Leave/Index.tsx
  - resources/js/pages/Admin/Leave/Review.tsx
  - resources/js/components/leave/calendar-picker.tsx
  - resources/views/leave/csc-form-6.blade.php
  - config/leave.php
  - database/seeders/LeaveTypeSeeder.php
---

# Leave

Employees file leave, HR decides, the system tracks credits. Two kinds of request, kept in one table:

| `form_type` | What it is | Who may file | Where filed | Where HR decides |
|---|---|---|---|---|
| `simple` | Wellness Leave (WL) short form | any employment type | modal on `/my-leave` | quick modal or bulk on `/admin/leave` |
| `csc6` | CSC Form 6, Application for Leave (Revised 2020) | `permanent` only | `/my-leave/apply` | `/admin/leave/{id}/review` only |

Rules confirmed vs waiting on HR: `.claude/skills/csc-hr-rules/SKILL.md`. **Never invent a leave rule.** Flow: [[Workflows]].

## Who can do what
| Action | Superadmin | HR admin | Employee |
|---|---|---|---|
| File, edit, cancel own leave | yes (route) | yes (route, no menu link) | yes |
| Open `/admin/leave`, review, approve, deny | yes | yes | no |
| Open the Form 6 PDF of any request | yes | yes | own only |

No guard stops an admin from approving their **own** request.

## Leave types (`database/seeders/LeaveTypeSeeder.php`)
Form order = checkbox order in section 6.A.

| Code | Name | Default/year | Tracks credits | Form order | 6.B detail |
|---|---|---|---|---|---|
| VL | Vacation Leave | 15 | yes | 1 | `within_ph`, `abroad` |
| FL | Mandatory/Forced Leave | 0, charged to **VL** | via VL | 2 | none |
| SL | Sick Leave | 15 | yes | 3 | `in_hospital`, `out_patient` |
| ML | Maternity Leave | 0 | no | 4 | none |
| PAT | Paternity Leave | 0 | no | 5 | none |
| SPL | Special Privilege Leave | 0 | no | 6 | `within_ph`, `abroad` |
| SOLO | Solo Parent Leave | 0 | no | 7 | none |
| STUDY | Study Leave | 0 | no | 8 | `masters_degree`, `bar_board_review` |
| VAWC | 10-Day VAWC Leave | 0 | no | 9 | none |
| RL | Rehabilitation Privilege | 0 | no | 10 | none |
| SLW | Special Leave Benefits for Women | 0 | no | 11 | `slbw_illness` |
| CL | Special Emergency (Calamity) Leave | 0 | no | 12 | none |
| AL | Adoption Leave | 0 | no | 13 | none |
| OTH | Others (applicant types the name) | 0 | no | 99 | none |
| WL | Wellness Leave | 5 | yes | not on the form | none |
| PL | Privilege Leave (retired, inactive) | 105 | yes | none | none |

6.B details that need the "(specify)" text: `abroad`, `in_hospital`, `out_patient`, `slbw_illness`. Monetization and terminal leave are out of scope.
"No" in *tracks credits* means: it can be filed, but no balance is created, checked or deducted.

## Employment type
Read from `employee_profiles.employment_type`, trimmed and lower-cased (`LeaveService::employmentType`).

| Type | Credit bars shown | Short form | CSC Form 6 |
|---|---|---|---|
| `permanent` | VL, SL, WL | WL | yes |
| `jo`, `cos`, `pakyaw` | WL | WL | no (403) |
| empty or unknown | VL, SL, WL | WL | no (403) |

## Rules in code
**Counting days** (`countWorkingDays`): Monday to Friday, excluding holidays (see Holidays below).

**Wellness Leave** (`assertLeaveIsAllowed`):
- at most 3 working days per request
- the day before the start and the day after the end must not be holidays
- JO/COS/Pakyaw may file only WL; the short form accepts only WL for everyone

**Credits** (`leave_credits`, one row per user + type + year):
- `available = max(0, total − used − pending)`
- A row is created the first time it is needed, with `total` = the type's `default_credits` (`ensureCredit`). So VL and SL arrive in full each year: **no monthly accrual, no carry-over**.
- Which balance moves (`creditFor`): the type's own; FL uses VL; untracked types use none.
- The year charged is the **start date's** year, even if the leave crosses into the next.
- Filing: `pending += days`. Not enough available: refused with "Insufficient leave credits".
- Approval: `pending −= days`, `used += charged days`.
- Charged days (`chargedDays`): for Form 6, 7.C "days with pay" (capped at days applied for); otherwise all days.
- Denial: `pending −= days`.
- Cancel: pending releases the hold; approved gives back exactly what was charged.

**Status:** `pending` → `approved` / `denied`; `pending` or `approved` → `cancelled`. Only `pending` can be edited.

## Employee screens

### My Leave (`/my-leave`, `Employee/Leave/Index.tsx`)
- Shows only requests whose start date is in the **current year**; filter tabs all / pending / approved / denied / cancelled.
- Credit bars (used, pending, available) on the right.
- **Apply for Leave**: permanent goes to the Form 6 page; others open the Wellness modal. Permanent also get a separate **Wellness Leave** button.
- Pending rows have edit and cancel buttons. Form 6 rows link to their PDF.
- Updates live from `notif:leave-request-reviewed` (status, HR remarks, credit bar).
- The **Download Leave History** button has no action.

### Wellness modal
Fields: leave type, date range (shared calendar), optional reason (max 1000). Client check: at least 1 working day, at most 3. This calendar is **not given the holiday list**, so its day count ignores holidays; the server's count wins.

### Application for Leave (`/my-leave/apply`, `Employee/Leave/Apply.tsx`)
Two steps.
1. **Fill in.** Items 1–5 read-only from the profile (office, name, date of filing, position, salary). 6.A type (shows available days), 6.B details, 6.C dates (calendar with holidays, from today, 12 months of holidays), 6.D commutation requested or not.
2. **Review & submit.** The real PDF, rendered from unsaved input (`POST /my-leave/apply/preview`, 20/min), watermarked DRAFT. Needs the certification checkbox, then **Submit application**.

Editing (`/my-leave/{id}/edit`) uses the same page and keeps the original date of filing.

## HR screens

### Leave Management (`/admin/leave`, `Admin/Leave/Index.tsx`)
- Scoreboard: on leave today, pending, approved (not over yet), completed (approved and over), denied.
- Month calendar of approved leave and holidays; changing month reloads only the `calendar` prop (`?month=YYYY-MM`).
- Upcoming leaves: next 8 approved.
- Activity table: **every request**, searched and sorted in the browser (name or employee number; type; status pending/approved/denied; newest, oldest, longest, name).
- `?highlight={id}` opens that request (used by notifications).
- Bulk **Approve selected / Deny selected** covers pending `simple` requests only. It reports success even if some requests fail.
- Live: new, reviewed and cancelled requests patch the table, scoreboard and calendar; an open modal is marked cancelled if the employee cancels.

### Review (`/admin/leave/{id}/review`, `Admin/Leave/Review.tsx`)
PDF on the left, section 7 on the right. One admin fills all of it and decides in one step.
- **7.A** certification: date plus VL and SL total earned, less this application, balance. Pre-filled by `certificationFor()` (earned = available plus this request's own hold); balance recalculates as you type.
- **7.B** for approval / for disapproval (reason required for disapproval).
- **7.C** approved for: days with pay + without pay (sum may not exceed days applied), others.
- **7.D** disapproval reason (required when denying).
- Note to the employee (`remarks`, not printed, max 500).

## Server validation
| Action | Rules |
|---|---|
| `POST /my-leave` | type exists; start ≥ today; end ≥ start; reason ≤ 1000 |
| `PUT /my-leave/{id}` | owner; same, but **start may be in the past** |
| Form 6 (`StoreLeaveApplicationRequest`) | permanent only; type active and on the form; `other_leave_type` required for OTH (≤255); 6.B required where listed; start ≥ today in Asia/Manila; commutation boolean; attestation required on submit, not on preview |
| Approve / deny Form 6 | all 7.A numbers required (0–9999; balances may be negative); recommendation; approval needs with/without pay; denial needs reason (≤1000) |

## CSC Form 6 PDF (`LeaveApplicationPdfService`)
- View `resources/views/leave/csc-form-6.blade.php`; paper 8.5 × 13 in; margins 10/11/8/11 mm.
- Items 1–5 come from `applicant_snapshot`, **frozen at filing**: office (division, else place of assignment), names (extension joined to first name), position, salary from the latest service record (else salary grade), date of filing.
- 6.A list is fixed in the service (`FORM_LEAVE_TYPES`), so the printed form does not change if a type is deactivated.
- Signature: the PDS signature image, if uploaded.
- On approve or deny the PDF is saved to `leave-forms/{id}.pdf` (private disk) and served from then on. If rendering fails the decision stands and the PDF is rendered live.
- File name `Application_for_Leave_{SURNAME}_{id}.pdf`; `?download=1` downloads.
- Local layout preview: `/leave/html-preview/{leaveRequest}`.

## Holidays (`HolidayService`)
- One-off (`date`) or yearly (`month` + `day`).
- A per-year exception on a yearly holiday replaces the default: with a date it moves, without a date it is skipped.
- Managed in [[Reference-Data]].

## Notifications and live events
| Trigger | Bell (database) | Broadcast `broadcastAs` | Channel | Email |
|---|---|---|---|---|
| Submitted | all admins and superadmins | `leave-request-submitted` | `admin.notifications` | no |
| Approved or denied | the employee | `leave-request-reviewed` | `user.{id}` and `admin.notifications` | queued, with remarks and disapproval reason |
| Approved / approved one cancelled | none | `leave-calendar-updated` (`added`/`removed`) | `admin.notifications` | no |
| Cancelled | none | `leave-request-cancelled` | `admin.notifications` | no |

Bell notifications here are deliberately not queued, so the row exists before the live push arrives. Editing a pending request notifies nobody.

## Configuration
`LEAVE_FORM_TIMEZONE` (default Asia/Manila) and the printed signatories `LEAVE_{CERTIFYING|RECOMMENDING}_OFFICER_{NAME|TITLE}`, `LEAVE_APPROVING_OFFICIAL_{NAME|TITLE}`. An empty name leaves the line for a wet signature.

## Tests
`tests/Feature/LeaveApplicationServiceTest.php`, `tests/Feature/LeaveApplicationHttpTest.php`, `tests/Feature/LeaveReviewEmailTest.php`. List: [[Tests]].

## Open items
**Waiting on HR** (`hr-policy-questions.md`): accrual (1), partial months (2), carry-over (3), WL year end (4), forced leave (5), tardiness (6), leave without pay (7), cross-year leave (8), opening balances (9), allowances and documents for other types (10), monetization (11), cancelling taken leave (12), filing deadlines (13), section 7 signatories (14).

**Code gaps**
- Employees can cancel an approved leave after its dates; credits come back.
- Editing a short-form request does not require a future start date.
- Admins can approve their own leave.
- `Download Leave History` does nothing.
- Bulk action shows success even on failure.
- Wellness calendar ignores holidays.
- `/admin/leave/pending` and `/admin/leave/{id}` (JSON) are used by no screen.
- `leave_types.requires_approval` and `leave_requests.attachment_path` are unused.
- The HR page loads every request at once; table scrolls sideways on phones.
- Employees are not seeded with credits on approval; rows appear when first needed (`seedCreditsForUser` is only used by the demo seeder).
