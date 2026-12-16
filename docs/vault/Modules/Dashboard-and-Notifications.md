---
tags: [module, dashboard, notifications, realtime]
status: in progress
last_updated: 2026-12-09
related_files:
  - app/Http/Controllers/DashboardController.php
  - app/Services/DashboardService.php
  - app/Http/Controllers/NotificationController.php
  - app/Http/Middleware/HandleInertiaRequests.php
  - resources/js/pages/Dashboards
  - resources/js/components/dashboard
  - resources/js/components/app-sidebar-header.tsx
  - resources/js/components/app-sidebar.tsx
  - resources/js/components/notification-drawer.tsx
  - resources/js/echo.ts
  - app/Notifications
  - app/Events
  - routes/channels.php
  - routes/console.php
  - docs/guides/dashboard.md
---

# Dashboard and Notifications

`/dashboard` shows one of three pages by role (`DashboardController`): superadmin first, then admin, else employee.

## HR dashboard (`AdminDashboard.tsx`)
| Part | Content |
|---|---|
| Tiles | Leave requests waiting, Accounts to approve, On leave today, Employees |
| **Waiting for you** | 8 oldest pending accounts and leave requests; **Review account** (`/admin/employees?review={id}`) or **Review leave** |
| **On leave today** | approved leave covering today |
| **Memos & announcements** | newest 5 of both, mixed; header button **New post** ([[Documents]]) |
| Workforce | employment type (Permanent, Job Order, Contract of Service, Pakyaw, Not yet recorded), sex, age (18–30, 31–60, 61+, Not recorded) |

- "Employees" counts every account with the `employee` role, including unapproved and inactive ones.
- Live events reload only `waiting`, `onLeaveToday`, `workforce`.

## Employee dashboard (`EmployeeDashboard.tsx`)
- Header button: **Apply for leave** (permanent) or **File wellness leave**.
- One tile per credit type (days left, used, waiting) and **Waiting for HR**.
- **My leave requests** (latest 5), **My records** links, **Memos & announcements** (newest 5 of both).
- Footer note: balances count only leave filed in this system.
- Opening it creates this year's credit rows if missing ([[Leave]]).

## Superadmin dashboard
A welcome panel only.

## Menu by role (`app-sidebar.tsx`)
| Superadmin | HR admin | Employee |
|---|---|---|
| Dashboard | Dashboard | Dashboard |
| User Management | Personal Data Sheet | Personal Data Sheet |
| Leave Management | Employee Management | My ID |
| Memos & Announcements | ID Requests | My Leave |
| Settings | Leave Management | Memos & Announcements |
| | Memos & Announcements | |
| | Settings | |

**Settings** = reference data ([[Reference-Data]]). Header: page title and actions, light/dark button, bell (shows up to "9+"), account menu.

## Notification drawer
- Loads the newest 20 on opening (`GET /notifications`). Tabs: All, Unread, Pending (HR).
- **Mark all as read**; clicking a row marks it and follows its link.
- **Pending** rows: **Approve**, or **Decline**, which **permanently deletes** the account ([[Employees]]).
- Badge = unread bell rows + (role `admin` only) accounts waiting for approval.
- Bell rows older than 30 days are deleted daily at 00:10 (`notifications:prune`).

## What sends what
| Trigger | Bell (database) | Email | Live event → channel |
|---|---|---|---|
| Account verified its email | none (pending list) | none | `new-user-registered` → `admin.notifications` |
| Account approved | employee (queued) | queued | `account-approved` → `user.{id}` |
| Approval changed | none | none | `employee-approval-updated` → `admin.notifications` |
| Leave submitted | admins + superadmins | none | `leave-request-submitted` → `admin.notifications` |
| Leave approved or denied | employee | queued | `leave-request-reviewed` → `user.{id}`, `admin.notifications` |
| Leave calendar / cancel | none | none | `leave-calendar-updated`, `leave-request-cancelled` → `admin.notifications` |
| ID requested | role `admin` | none | `id-request-updated` → `user.{id}` |
| ID ready or returned | employee | queued | `id-request-updated` → `user.{id}` |
| Memo published | everyone approved + verified | queued | `memo-published` → `memos` |
| Announcement posted (at once or at its scheduled time) | everyone approved + verified except the poster | queued | `AnnouncementPosted` → `memos` |

## Channels (`routes/channels.php`)
| Channel | Who may join |
|---|---|
| `admin.notifications` | admin, superadmin |
| `user.{id}` | that user |
| `memos` | HR, or approved and verified |
| `App.Models.User.{id}` | Laravel default, unused here |

## How live updates reach a screen
1. `app-sidebar-header.tsx` subscribes (Echo + Reverb, `resources/js/echo.ts`).
2. It re-sends each event as a browser `CustomEvent` (`notif:*`, `announcement:*`).
3. Pages listen and patch their state, or reload some props (`use-reload-on.ts`).

Because the header does the subscribing, a page without the app layout gets no live updates.

## Email
- Queued, so the queue worker must run. The DA logo is attached inside each message (`EmbedEmailLogo`) because the server address is internal.
- Test sending with `php artisan mail:test {address}`.
- How to add a notification: `.claude/skills/notify-employee/SKILL.md`.

## Routes
| Method and path | Who |
|---|---|
| GET `/dashboard` | signed in and verified |
| GET `/notifications`, POST `/notifications/{id}/read`, `/notifications/read-all` | own notifications only |

## Tests
`tests/Feature/DashboardTest.php`, `tests/Feature/NotificationReadAllTest.php`, `tests/Feature/Mail/`. List: [[Tests]].

## Open items
- Build the superadmin dashboard.
- Superadmin sees a **Pending** tab that is always empty (server fills it for role `admin` only).
- Dashboard "today" is UTC: before 8:00 AM Manila it shows the previous day's leave and waiting days.
- Drawer avatars for pending accounts without a photo come from `ui-avatars.com`, which sends the person's name to an outside service.
