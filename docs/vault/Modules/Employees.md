---
tags: [module, hr, employees]
status: done
last_updated: 2026-12-17
related_files:
  - app/Http/Controllers/Admin/EmployeeController.php
  - app/Models/User.php
  - app/Models/EmployeeProfile.php
  - app/Http/Middleware/EnsureAccountIsActive.php
  - resources/js/pages/Admin/Employees/Index.tsx
  - resources/js/pages/Admin/Employees/EmployeeFilters.tsx
  - resources/js/pages/Admin/Employees/ServiceRecordImportModal.tsx
---

# Employees (Employee Management)

HR approves new accounts and manages employee records at `/admin/employees`. **Role `admin` only**; superadmin uses [[Roles]] instead.

## Account states
| State | `is_approved` | `access_revoked_at` | Can sign in |
|---|---|---|---|
| Unverified | false | null | only to finish verification ([[Sign-in]]) |
| Pending | false | null, email verified | no |
| Approved | true | null | yes, unless inactive |
| Revoked | false | set | no |
| Inactive | any | any, `employee_profiles.is_active = false` | no |

A signed-in employee who is revoked or made inactive is signed out on the next request, with a message (`EnsureAccountIsActive`). Admins and superadmins are never blocked by it.

## The screen
- Table: Employee, Employee No., Position, Division (abbreviation), Type, Employment (Active/Inactive), Account, Actions.
- Search name, email, employee number, position. Filters: status (active, inactive, pending, revoked), employment type, division. All in the browser.
- Row click opens a detail window: **Approve Account** (verified and not approved), **View Profile** (approved).
- `?review={id}` opens that account (used by the dashboard).
- Select rows → **Generate Service Records**; header **Import Service Records** ([[Service-Records]]).
- Updates live when anyone registers, approves or revokes.
- Only role `employee` is listed. People who signed up to apply for a position (role `applicant`) are under **Applicants** (`/admin/applicants`, [[Hiring]]). HR's **Hire** button there turns an applicant into an employee, who then appears in this list (employee record made from the Hire window; type, position, division, unit, grade, date hired, employee number).

## Actions
| Action | Route (POST unless noted) | Notes |
|---|---|---|
| Approve | `/admin/employees/{user}/approve` | needs verified email; bell + email to employee |
| Revoke / restore | `/admin/employees/{user}/toggle-approval` | restoring also notifies; revoking does not |
| Mark inactive / active | `/admin/employees/{user}/toggle-active` | needs an employee profile |
| Delete | DELETE `/admin/employees/{user}` | **permanent**; also used to decline a registration |
| View | GET `/admin/employees/{user}/view` (and `/profile`) | opens [[Profile]] with PDS data |

All changes refuse admin and superadmin targets (403). Viewing does not: HR can open any account's profile.

## Data
`users` + `employee_profiles` (one per user): employee_number (unique), employment_type (`permanent`, `jo`, `cos`, `pakyaw`), position, salary_grade, place_assign, division, section, date_hired, is_active. Created at sign-up. Division, section and position are stored as text ([[Reference-Data]]).

Deleting a user removes their profile, PDS rows and files, leave, service records and ID requests (database cascade; PDS files by the `User` model). Announcements they posted are deleted too ([[Documents]]).

## Tests
`tests/Feature/Admin/EmployeeActionsGuardTest.php`, `tests/Feature/Auth/AccountStatusTest.php`. List: [[Tests]].

## Open items
- The list loads every employee at once (no pagination); revisit before 500+ users. Checked with 1,000 employees on 2026-12-17: about 2 s to show, 91 MB of browser memory; 5,000 would be heavy. It sends only the columns the screen shows (`EmployeeController::index`; `EmployeeListTest` pins them), so a new column on the screen must be added there too.
- Delete cannot be undone and there is no archive.
- No history of who approved, revoked or deleted.
- Table scrolls sideways on phones.
- No bulk import of employees.
