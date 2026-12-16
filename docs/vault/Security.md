---
tags: [security]
status: current
last_updated: 2026-12-09
related_files:
  - bootstrap/app.php
  - app/Http/Middleware
  - app/Providers/FortifyServiceProvider.php
  - app/Providers/AppServiceProvider.php
  - app/Support/PdsFiles.php
  - app/Support/MemoFiles.php
  - docs/login-and-session-security.md
  - .claude/skills/security-hardening/SKILL.md
---

# Security

The system holds personal data (government ID numbers, addresses, signatures). This note lists what protects it and what is still open. **Not a penetration test:** it comes from reading the code. For a real audit use the `security-hardening` skill.

## What is in place
| Area | Protection |
|---|---|
| Sign-in | captcha, rate limits, email verification, HR approval ([[Sign-in]]) |
| Admin accounts | authenticator app required |
| Passwords | in production 12+ characters, mixed, not in known leaks |
| Sessions | database sessions, idle warning and logout, signed out when access is removed |
| Access | `role:` middleware plus ownership checks ([[Roles-and-Permissions]]) |
| Addresses | `public_token` instead of user ids for PDF links |
| Uploads | type and size limits; PDS and memo files on the private disk with path checks and `nosniff` |
| PDF routes | 20 a minute |
| Database | destructive commands blocked in production; InnoDB transactions on saves |
| Backups | a script exists; only the deploy workflow runs it, and that is not set up yet ([[Operations]]) |

## Open risks
Ordered by how much they matter.

| # | Risk | Where |
|---|---|---|
| 1 | Seeded accounts start with a default password; check it was changed on every real server | [[Sign-in]] |
| 2 | Deleting a user is permanent and cascades; a user can delete their own account by request | [[Employees]], [[Profile]] |
| 3 | Public QR page: employee numbers can be tried one by one (30 a minute) | [[ID-Creation]] |
| 4 | Announcement files are open to anyone with the link (a waiting one's too; its address has a random folder name and only HR is shown it) | [[Documents]] |
| 5 | Verification codes stored in plain text | [[Sign-in]] |
| 6 | Pending-account avatars send names to `ui-avatars.com` | [[Dashboard-and-Notifications]] |
| 7 | No audit log for approvals, role changes, deletions, leave edits (memos and announcements have one) | [[Roles]] |
| 8 | Admins can approve their own leave | [[Leave]] |
| 9 | `/divisions`, `/positions` public with no throttle (organization lists only) | [[API]] |

## Rules when changing code
- New route: run the `hrms-authz-check` checklist.
- Never expose another employee's data in an Inertia prop "because the screen hides it".
- New upload: private disk unless it must be public.
- Never put secrets, server addresses or employee data in the repository or this vault.
