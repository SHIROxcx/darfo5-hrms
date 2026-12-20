---
tags: [module, roles]
status: in progress
last_updated: 2026-12-17
related_files:
  - app/Http/Controllers/SuperAdmin/UserController.php
  - resources/js/pages/SuperAdmin/Users/Index.tsx
  - database/seeders/RoleAndPermissionSeeder.php
---

# Roles (User Management)

Superadmin manages accounts and roles at `/superadmin/users`. Access matrix: [[Roles-and-Permissions]].

## The screen
- All accounts except superadmins, 15 per page. Search name or email, filter Admin / Employee.
- Columns: User, Role, Email Verified, Account Status, Actions.
- Row click: choose **admin** or **employee**. The new role replaces the old one at once.
- Actions: revoke or restore access, delete.

## Rules
| Action | Route | Rules |
|---|---|---|
| Set role | POST `/superadmin/users/{user}/role` | only `admin` or `employee`; a superadmin cannot be changed |
| Revoke / restore | POST `/superadmin/users/{user}/toggle-approval` | revoking an HR account deletes its sessions |
| Delete | DELETE `/superadmin/users/{user}` | permanent; not a superadmin, not yourself |

Superadmin can only be created by the seeder.

## Differences from [[Employees]]
- Restoring here does **not** require a verified email and sends **no** notification.
- Revoked accounts show as "Pending" in this table.

## Open items
- Co-Admin, Division Chief, Director/ORED roles do not exist.
- Applicants ([[Hiring]]) appear in this list, but the role filter and the role window offer only Admin and Employee. Changing an applicant's role here is refused ("An applicant becomes an employee when HR hires them"): the role alone would make an employee with no `employee_profiles` row. The way is **Hire** on the HR applicant page ([[Hiring]]).
- Role changes, revocations and deletions are not logged.
- Unused permissions (`manage users`, `manage roles`, `view own profile`, `view payroll`) and checks for a non-existent `hr` role.
- The admin role's description mentions payroll, which does not exist.
- No tests for this screen. List: [[Tests]].
