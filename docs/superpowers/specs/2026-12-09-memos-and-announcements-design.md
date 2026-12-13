# Memos and announcements in one place

Date: 2026-12-09. Status: **approved** 2026-12-09.

## Why
- Employees see two dashboard panels that look the same.
- HR posts memos and announcements in two different places, and the super admin has no screen for announcements.
- HR wants to see a file before posting it, and to post on a later date.

## Goals
- One HR page and one "new post" screen for both types.
- One employee dashboard panel and one employee list.
- Preview before saving.
- Schedule a post for a later date and time.
- Small improvements: drag and drop, editable title, publish from the same screen.

**Not in scope:** merging the two tables, new file types, read receipts, sending to one division only, printed forms.

**Must not happen:** a scheduled post seen or announced before its time; anyone notified twice; an existing memo or announcement lost or changed.

## Approaches
1. Keep memos only. Rejected: announcements would lose features.
2. **One page, two types. Chosen.** Two ways to build it:
   - **Keep both tables and join the screens (picked by the builder).** No data is moved and today's rules stay. The lists need one query over two tables.
   - One table with a type column. Tidier, but it moves existing data and rewrites notifications, history and tests.

## Rules per type
Unchanged except scheduling and the title.

| | Memo | Announcement |
|---|---|---|
| Files (10 MB) | PDF, Word, JPG, PNG | PDF, Word, Excel, PowerPoint, JPG, PNG, GIF, ZIP |
| Draft | yes | no |
| Schedule | **new** | **new** |
| Edit after publishing | no | yes, nobody is notified again |
| Take down | Withdraw with a reason, can be restored | Delete or auto-delete, kept in history |

## Screens
All follow `docs/superpowers/specs/2026-12-01-dashboard-redesign-design.md`, in light and dark mode.

### HR list (`/admin/memos`)
- Menu label **Memos & Announcements** for HR admin and super admin.
- Columns: Title, Type, Date, Status, Made by, Actions.
- Tabs: All, Drafts, Scheduled, Published, Withdrawn. Search by title. 15 per page.
- Header: **Removed announcements** (the existing history page), **New post**.
- A memo opens its detail page. An announcement opens its edit screen, which has **Delete**.

### New post and edit
```
Type    (•) Memo: official, kept for good    ( ) Announcement: short notice
┌ Drop a file here, or Choose file ┐        ┌ Preview ─────────────┐
└──────────────────────────────────┘        │ the PDF or picture   │
Title   [ filled from the file name ]       │                      │
When    (•) Now   ( ) Later [date] [time]   │                      │
[ ] Remove automatically on [date]          └──────────────────────┘
    (announcement only)
              [Cancel] [Save draft] [Publish]      Later: [Schedule]
```
- The preview is made in the browser from the chosen file, before anything is uploaded. PDF and pictures only; other types show the file name and size. On narrow screens the preview sits under the form.
- Title: filled from the file name, editable, up to 255 characters. Choosing another file refills it only if HR has not typed their own.
- **Save draft** is for memos only. **Publish** asks to confirm that employees will be notified.
- The type cannot be changed after the first save.

### Dashboards (employee and HR)
- One panel, **Memos & announcements**: the newest 5 of both, mixed, each labelled in words. **View all** opens the list.
- Clicking an item opens its own page.
- HR: **Post announcement** becomes **New post**. The pop-up form and pop-up reader are removed.
- The super admin dashboard is unchanged; they post from the menu.

### Employee list (`/memos`) and pages
- Menu label **Memos & Announcements**.
- Published items of both types, labelled. Filters: type, year; search. Preview beside the list on wide screens, as today.
- New announcement page (`/announcements/{id}`): title, date, text (older ones have text and several files), file preview and download.
- Access to the list and pages: the same check memos use today.

## Scheduling
- New column `publish_at` (nullable, stored in UTC) on `memos` and `announcements`. Existing rows stay empty.
- HR enters Manila date and time. It must be in the future.
- A memo draft with `publish_at` is **Scheduled**. An announcement with `publish_at` is waiting: not on any employee screen, no notification, no live event.
- New command `posts:publish-due`, every minute. It publishes everything due, dates it that day, and sends the same notifications as publishing by hand. Each row is locked so it goes out once. If the server was off, the post goes out at the next run. One failure is logged and does not stop the rest.
- A scheduled memo's "published by" is the person who scheduled it. If that account is gone, it still publishes with the name blank.
- Before it goes out HR can change the time, publish now, delete it, or (memo) clear the schedule so it is a plain draft.
- An auto-delete date must be after the publish date.

## Also changed
- Announcement bell and email links open the announcement's page instead of the dashboard.
- Announcement live events move from the public channel `announcements` to the private channel memos use. This closes a known gap: today people who are not signed in can listen.
- Auto-delete compares with the Manila date. Today it removes at 8:00 AM Manila time.

## Constraints
- **The scheduler must be running on the server**, or scheduled posts never go out. Not yet confirmed for the live server (`docs/vault/Operations.md`).
- The server checks the role on every write (`hrms-authz-check`).
- Unrelated uncommitted work (dark mode) is in the working copy; keep it in a separate commit.

## Left to the builder
File and component names, the combined list query, test layout.

## Done when
- Tests cover: a scheduled post is hidden before its time; it publishes and notifies exactly once; a future one is untouched; an employee cannot post or schedule; the combined lists show each role the right items.
- `composer test`, `npm run types` and `npm run lint` pass.
- The vault notes are updated.
