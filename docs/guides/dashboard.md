# Dashboard

Last updated: 1 December 2026 · d7872e2

## What it does
The first screen after signing in. HR sees what is waiting for them and a summary of the workforce. An employee sees their leave balances, their own requests, announcements and memos.

## Who can do what
| Action | Superadmin | HR admin | Employee |
|---|---|---|---|
| See a dashboard | Welcome card only | HR dashboard | Employee dashboard |
| See accounts and leave requests waiting | No | Yes | No |
| See who is on leave today and employee counts | No | Yes | No |
| Post, edit or delete announcements | Allowed by the system, but no button here | Yes | No |
| Read announcements | No | Yes | Yes |
| See their own leave balances and requests | No | No | Yes |

## How to use it

### HR admin
1. Open **Dashboard**. The four boxes at the top show **Leave requests waiting**, **Accounts to approve**, **On leave today** and **Employees**. A gold box means something is waiting.
2. In **Waiting for you**, the longest-waiting request is first. Press **Review account** to open that account (approve it there) or **Review leave** to open that request.
3. **Open leave management** opens the full leave screen.
4. Press **Post announcement** at the top, choose the file and, if wanted, a removal date.
5. To change or remove an announcement, press its title, then **Edit announcement** or **Delete**. **History** lists older ones.
6. The charts at the bottom count employees by employment type, sex and age.

### Employee
1. Open **Dashboard**. Each leave box shows the days left; the bar shows used and waiting days.
2. Press **Apply for leave** (Permanent employees) or **File wellness leave** (others).
3. **My leave requests** shows the latest five with their status. **View all requests** opens My Leave.
4. Use **Open my Personal Data Sheet** or **Open My Leave** under **My records**.
5. Press an announcement or a memo to read it.

## Rules and limits
- **Waiting for you** lists up to 8 items. The boxes and the number beside the title count all of them.
- An account is listed only after the person has verified their email, and only while it has never been approved or revoked.
- **On leave today** means approved leave whose dates include today.
- Every chart adds up to the total number of employees. Missing information appears as **Not yet recorded** or **Not recorded**.
- Leave balances count only leave filed in this system, starting from the yearly default credits. How to load existing starting balances is still an open HR question (`hr-policy-questions.md`).
- JO, COS and Pakyaw employees see Wellness Leave only.

## Notifications and printed forms
The dashboard sends no notifications and prints no forms. It reloads its own figures when a live update arrives (new account, leave filed, reviewed or cancelled, new memo), which needs the live-update server (Reverb) to be running.

## Technical details
| Page or action | Address | Controller | Screen file |
|---|---|---|---|
| Dashboard | `GET /dashboard` | `DashboardController@index` | `resources/js/pages/Dashboards/` |
| Post announcement | `POST /announcements` | `AnnouncementController@store` | `Dashboards/AnnouncementFormModal.tsx` |
| Edit announcement | `PUT /announcements/{announcement}` | `AnnouncementController@update` | `Dashboards/AnnouncementFormModal.tsx` |
| Delete announcement | `DELETE /announcements/{announcement}` | `AnnouncementController@destroy` | `components/announcements/announcement-panel.tsx` |

- `/dashboard` needs a signed-in, verified user; the controller chooses the screen by role. The announcement actions need the `admin` or `superadmin` role, checked in the controller.
- Data: `app/Services/DashboardService.php`. Shared boxes and charts: `resources/js/components/dashboard/`.
- No database changes and no new `.env` settings.

## Tested
On 1 December 2026:
- All committed tests: 959 passed, 5 skipped. Type check and production build passed.
- In a browser on a temporary database with made-up people: both dashboards on desktop and phone width, **Review account**, **Review leave**, opening and deleting an announcement, and opening the edit window.

Not tested: posting or saving an announcement in the browser, live updates in the browser, and the live server.

## Known issues and not built
- The **Download Leave History** button on My Leave does nothing.
- The Super Admin dashboard is still a welcome card.
- Other screens have the new menu, top bar and colors, but their own layouts are not redesigned yet.

## Change history
| Date | What changed |
|---|---|
| 1 December 2026 | Both dashboards redesigned; new menu, top bar and colors on every screen; sample time record and equipment tables removed. |
