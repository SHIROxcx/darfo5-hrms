# Memos and announcements in one place: implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** one HR screen and one employee panel for memos and announcements, with file preview and scheduled posting.

**Architecture:** the `memos` and `announcements` tables stay and keep their own rules. Both gain `publish_at`. One feed service reads the two tables for every list. One minute job publishes what is due.

**Tech stack:** Laravel 12, Inertia, React 19 + TypeScript, Tailwind v4, Pest.

**Spec:** `docs/superpowers/specs/2026-12-09-memos-and-announcements-design.md`

## Global Constraints
- Branch `feature/memos-and-announcements`, created from `feature/dark-mode`. **One commit at the end**, after the user says so. No push.
- Title up to 255 characters. Files up to 10 MB. Memo: PDF, Word, JPG, PNG. Announcement: PDF, Word, Excel, PowerPoint, JPG, PNG, GIF, ZIP.
- Times and "today" are Asia/Manila (`config('memos.timezone')`); stored in UTC.
- Every write checks `admin|superadmin` on the server (`hrms-authz-check`).
- Never edit `resources/js/routes`, `resources/js/actions`, `resources/js/wayfinder`. The running Vite server regenerates them.
- **Do not publish or schedule anything in the dev app.** `MAIL_MAILER` is `smtp` and `schedule:work` is running, so it would send real email. Drafts only, unless the user first switches mail to `log`.
- Run `php artisan migrate` on the dev database only with the user's OK, right after Task 1 (until then the changed screens would error).
- Tests use in-memory SQLite. Run `php artisan test`, not `composer test` (its format check fails on older files). Format only changed PHP: `php vendor/bin/pint <files>`.

## Screen checklist (all screen tasks)
Follows the 2026-12-01 redesign, in light and dark.
- Page header: `AppLayout title/subtitle/actions`, not an own `<h1>`.
- Boxes: `Panel`, `PanelEmpty` (`components/dashboard/panel`). Header buttons: `Button` (main), `panelButton` (other).
- Field errors `InputError`; confirms and notices SweetAlert2; pages `PageLinks`; live refresh `useReloadOn`.
- Text `text-sm` or larger. Controls `min-h-11` on phones.
- Colors: the gray and green classes already used (dark mode maps them). `type="radio"` is native, as elsewhere.
- Drag and drop has no earlier example in the project; it is new, in the post form only.

## Review Focus
1. HR clears or moves a schedule as the minute job runs: it must not publish on the old time (Task 2).
2. HR edits a waiting announcement: nothing reaches employees (Task 3).
3. Between 00:00 and 08:00 Manila the UTC date is a day behind: auto-delete rules use the Manila date (Task 3).
4. An unapproved account, or a link to a waiting or removed announcement: refused (Task 5).
5. An announcement email queued before the update has no id: it must still send (Task 5).

---

### Task 1: Schedule column and time handling

**Files:** Create `database/migrations/2026_12_09_000000_add_publish_at_to_memos_and_announcements.php`, `app/Support/PublishTime.php`, `tests/Feature/Posts/PublishTimeTest.php`. Modify `app/Models/Memo.php`, `app/Models/Announcement.php`.

**Produces:**
- `PublishTime::rules(): array` (`nullable`, `date_format:Y-m-d\TH:i`, in the future; message "Choose a time that is still ahead.")
- `PublishTime::parse(?string $value): ?Carbon` (Manila input to UTC; null for empty)
- `PublishTime::local(?CarbonInterface $at): ?string` (`Y-m-d\TH:i`, Manila)
- `Memo::isScheduled(): bool` (draft with `publish_at`); `Announcement::isScheduled(): bool`; `Announcement::scopePublished(Builder $query)` (`publish_at` null)

- [ ] Write the test:
```php
test('a Manila time is stored as UTC and shown as Manila again', function () {
    $at = PublishTime::parse('2026-12-10T08:00');

    expect($at->toIso8601String())->toBe('2026-12-10T00:00:00+00:00')
        ->and(PublishTime::local($at))->toBe('2026-12-10T08:00')
        ->and(PublishTime::parse(''))->toBeNull()
        ->and(PublishTime::parse(null))->toBeNull();
});
```
- [ ] Run `php artisan test --filter=PublishTime`: fails, class not found.
- [ ] Migration: nullable `timestamp('publish_at')` on both tables, with `down()`. Add `publish_at` to `$fillable` and cast it `datetime`.
- [ ] Run again: passes.
- [ ] With the user's OK: `php artisan migrate` on the dev database.

### Task 2: Scheduled memos

**Files:** Modify `app/Services/MemoService.php`, `app/Support/MemoEventLabels.php`, `app/Concerns/MemoValidationRules.php`, `app/Http/Requests/Admin/StoreMemoRequest.php`, `UpdateMemoRequest.php`, `app/Http/Controllers/Admin/MemoController.php`, `routes/console.php`, `tests/Feature/Memos/MemoDraftTest.php`. Create `app/Console/Commands/PublishDuePosts.php`, `tests/Feature/Posts/ScheduledMemoTest.php`.

**Consumes:** Task 1.

**Produces:**
- `MemoService::saveDraft(?UploadedFile $file, User $by, ?Memo $memo = null, ?string $title = null): Memo`. Subject: the typed title, else the new file's name, else unchanged.
- `MemoService::schedule(Memo $memo, ?Carbon $at, User $by): Memo` (history `scheduled` / `unscheduled`, only when the time changes)
- `MemoService::publish(Memo $memo, ?User $by, bool $scheduled = false): ?Memo`. Clears `publish_at`. With `$scheduled`, returns null unless the locked row is still a draft whose `publish_at` has come.
- Memo request fields: `file` (required to create, optional to update), `title` (`nullable|string|max:255`), `publish_at` (`PublishTime::rules()`), `publish_now` (`boolean`). Update changes the schedule only when `publish_at` is present in the request.
- Command `posts:publish-due`, scheduled `everyMinute()`; each post in its own try/catch with `Log::error`.

- [ ] Write tests with these names and checks:
  - `a scheduled memo is hidden and nobody is told before its time`: employee `/memos` has no row; `Notification::assertNothingSent()`; run the command, still draft.
  - `the minute job publishes a due memo once and tells employees`: `travelTo` past the time, run twice; status `published`, `publish_at` null, `memo_date` is that Manila day, `assertSentToTimes($employee, MemoPublishedNotification::class, 1)`.
  - `a schedule cleared after the job picked the memo up does not publish`: load the memo, `schedule($memo->fresh(), null, $admin)`, `publish($stale, null, true)` is null, status `draft`.
  - `a memo whose scheduler account is gone still publishes`: delete that user, run; published, `published_by` null.
  - `a past time is refused`: `assertSessionHasErrors(['publish_at' => 'Choose a time that is still ahead.'])`.
  - `publish_now saves and publishes in one step`; `a typed title becomes the subject`; `an employee cannot schedule` (403).
- [ ] In `MemoDraftTest`, replace "an update needs a file" with "an update without a file keeps the file and writes no history".
- [ ] Run `php artisan test --filter="ScheduledMemo|MemoDraft"`: new tests fail.
- [ ] Implement. The controller saves, then publishes (`publish_now`) or schedules. After publish or schedule redirect to `admin.memos.show`; a plain draft keeps today's redirect.
- [ ] Run again, plus `php artisan test tests/Feature/Memos`: passes.

### Task 3: Scheduled and titled announcements

**Files:** Create `app/Services/AnnouncementService.php`, `tests/Feature/Posts/ScheduledAnnouncementTest.php`. Modify `app/Http/Controllers/AnnouncementController.php`, `app/Console/Commands/PublishDuePosts.php`, `DeleteExpiredAnnouncements.php`, `app/Events/AnnouncementPosted.php`, `AnnouncementUpdated.php`, `AnnouncementDeleted.php`, `resources/js/components/app-sidebar-header.tsx`, `tests/Feature/AnnouncementTest.php`, `tests/Feature/Announcements/AnnouncementHistoryTest.php`.

**Produces:**
- `AnnouncementService::payload(Announcement $a): array` (today's `formatPayload`)
- `AnnouncementService::announce(Announcement $a): void` (live event, bell, email; everyone approved and verified except `created_by`)
- `AnnouncementService::publish(Announcement $a): bool` (locks; false unless waiting; clears `publish_at`, sets `date` to today, history `published`, then `announce`)
- Store and update accept `title` and `publish_at`. Store redirects to `admin.memos.index`.

Rules: the title is the typed one, else the new file's name, else unchanged. Update of a waiting announcement with empty `publish_at` publishes it now; with a time, moves it; of a published one, `publish_at` is ignored. A waiting announcement never broadcasts. `delete_after` must be after both today (Manila) and the publish day. `AnnouncementController::latest()` returns published ones only.

- [ ] Write tests:
  - `a waiting announcement is not listed and tells nobody`
  - `editing a waiting announcement sends nothing to employees` (`Event::assertNotDispatched(AnnouncementUpdated::class)`)
  - `the minute job publishes a due announcement once`
  - `clearing the time on a waiting announcement publishes it now`
  - `auto-delete before the publish day is refused`
  - `dates are judged in Manila time`: `travelTo('2026-12-09 17:00:00')` (10 Dec, 01:00 Manila); `delete_after` `2026-12-10` is refused; a stored one with that date is removed by `announcements:delete-expired`.
  - `announcement events use the private memos channel`: `broadcastOn()[0]->name === 'private-memos'`.
- [ ] Update old tests: the "old form fields are ignored" test drops `title` from what is ignored; add "a typed title is used"; history tests build `delete_after` from `now(config('memos.timezone'))`.
- [ ] Run `php artisan test --filter=Announcement`: new tests fail.
- [ ] Implement. In the header, move the three announcement listeners into the existing `private('memos')` effect and remove the public channel.
- [ ] Run again: passes.

### Task 4: One feed and one dashboard panel

**Files:** Create `app/Services/PostFeedService.php`, `resources/js/types/post.ts`, `resources/js/components/posts/post-panel.tsx`, `tests/Feature/Posts/PostFeedTest.php`. Modify `app/Http/Controllers/DashboardController.php`, `app/Services/DashboardService.php`, `AnnouncementController.php`, `resources/js/pages/Dashboards/AdminDashboard.tsx`, `EmployeeDashboard.tsx`, `tests/Feature/DashboardTest.php`, and the two tests that call `AnnouncementController::latest()`. Delete `components/announcements/announcement-panel.tsx`, `pages/Dashboards/AnnouncementFormModal.tsx`, `types/announcement.ts`, `AnnouncementController::latest()`.

**Produces:**
- `PostFeedService::published(bool $withMemos = true): Builder`: query-builder union with columns `type` (`memo`|`announcement`), `id`, `title`, `date`, `sorted_at`.
- `PostFeedService::all(): Builder`: HR view, adds `status` (`draft`|`scheduled`|`published`|`withdrawn`), `publish_at`, `created_by`. Soft-deleted rows are in neither.
- `PostFeedService::latest(int $limit, bool $withMemos): array` of `{type, id, title, date: 'Y-m-d'}`
- Order everywhere: `date` desc, `sorted_at` desc, `id` desc. `sorted_at` is `published_at` for memos, `created_at` for announcements.
- Dashboard prop `posts` (5 items) on both dashboards. `PostPanel({ posts, forHr })`: title "Memos & announcements", "View all", each row says "Memo" or "Announcement", empty text "Nothing posted yet." `forHr` links to the HR pages (announcement: its edit screen).

- [ ] Write tests: `the feed mixes both, newest first`; `drafts, withdrawn, waiting and removed posts are left out`; `without memo access only announcements show`. In `DashboardTest` assert `posts` where it asserted `memos`.
- [ ] Run `php artisan test --filter="PostFeed|Dashboard"`: fails.
- [ ] Implement. HR header button becomes "New post" (to `admin.memos.create`); remove the pop-up and delete handler. Both dashboards reload `posts` on `notif:new-notification`, `announcement:new`, `announcement:updated`, `announcement:deleted`.
- [ ] Run again, plus `npm run types`: passes. (Announcement rows link to the list for now; Task 5 points them at their page and Task 7 points the HR ones at the edit screen.)

### Task 5: Reading: employee list, announcement page, links

**Files:** Modify `app/Http/Controllers/MemoController.php`, `AnnouncementController.php`, `routes/web.php`, `app/Notifications/AnnouncementEmailNotification.php`, `app/Services/AnnouncementService.php`, `resources/js/pages/Memos/Index.tsx`, `components/notification-drawer.tsx`, `components/app-sidebar.tsx`, `components/memo-file-preview.tsx`, `components/posts/post-panel.tsx`, `tests/Feature/Memos/MemoAccessTest.php`, `tests/Feature/AnnouncementTest.php`. Create `resources/js/pages/Announcements/Show.tsx`, `tests/Feature/Posts/PostReadingTest.php`.

**Produces:**
- `/memos` props: `posts` (paginated `{type,id,title,date,file_name,file_url}`, 15), `filters` `{type, search, year}`, `years`.
- GET `/announcements/{announcement}` (`announcements.show`), auth + verified, `Gate::authorize('viewAny', Memo::class)`, 404 while waiting. Props: `announcement` `{id,title,date,body,files:[{name,url}]}`.
- `AnnouncementEmailNotification(string $title, ?string $body, string $date, ?int $announcementId = null)`; link is the page when `isset($this->announcementId)`, else `/dashboard`.
- Menu label "Memos & Announcements" in all three role menus. The preview also shows GIF and says "File: …".

- [ ] Write tests: `the list shows both kinds and filters by type`; `an approved employee opens an announcement`; `an unapproved account is refused` (403); `a waiting or removed announcement is not found` (404); `the email links to the announcement`; `an email without an id still has a link`.
- [ ] Update `MemoAccessTest` prop names and the old email-link test.
- [ ] Run `php artisan test --filter="PostReading|MemoAccess|Announcement"`: fails, then implement, then passes.
- [ ] `npm run types`: passes.

### Task 6: HR list and memo detail

**Files:** Modify `app/Http/Controllers/Admin/MemoController.php`, `resources/js/pages/Admin/Memos/Index.tsx`, `Show.tsx`, `StatusBadge.tsx`, `resources/js/types/memo.ts`, `tests/Feature/Memos/MemoAdminPagesTest.php`, `MemoShowPageTest.php`, `tests/Feature/Posts/PostFeedTest.php`.

**Produces:**
- Index props: `posts` (paginated `{type,id,title,date,status,publish_at,created_by_name}`), `filters` `{status, search}`, `counts` `{draft, scheduled, published, withdrawn}`.
- Columns Title, Type, Date, Status, Made by, Actions. Tabs All, Drafts, Scheduled, Published, Withdrawn. Header: "Removed announcements", "New post".
- Detail props gain `publish_at`; a scheduled memo shows "Scheduled to publish on …" and its main button reads "Publish now".

- [ ] Write test `HR sees both kinds with their statuses and counts`; update the old page tests to the new prop names.
- [ ] Run `php artisan test --filter="MemoAdminPages|MemoShowPage|PostFeed"`: fails, implement, passes.
- [ ] `npm run types`: passes.

### Task 7: The new post and edit screen

**Files:** Create `resources/js/pages/Admin/Memos/PostForm.tsx`, `tests/Feature/Posts/PostFormPagesTest.php`. Delete `MemoForm.tsx`. Modify `Create.tsx`, `Edit.tsx`, `Admin/MemoController.php`, `AnnouncementController.php`, `routes/web.php`, `components/posts/post-panel.tsx`, `Admin/Memos/Index.tsx`.

**Produces:**
- Create props `type` (`memo`|`announcement`, from `?type=`, default `memo`).
- GET `/admin/announcements/{announcement}/edit` (`admin.announcements.edit`) renders `Admin/Memos/Edit`.
- Edit props `post`: `{type,id,title,file_name,publish_at,status,auto_delete,delete_after:'Y-m-d'|null}`.
- Deleting an announcement redirects to `admin.memos.index` (today it goes back, which would now be a missing page).

Screen (layout in the spec): type choice "Memo: official, kept for good" / "Announcement: short notice" (locked on edit); drop zone "Drop a file here, or choose one"; Title, filled from the file name as `FileTitle` does, kept once HR types their own; When "Now" / "Later" with `datetime-local`; announcement only "Remove automatically on". Preview beside the form (under it on narrow screens) from `URL.createObjectURL`, revoked on change, using `MemoFilePreview` for PDF and images; otherwise "This kind of file cannot be previewed." with name and size; empty "The file you choose is shown here." A draft with a saved file previews the saved file. Buttons: Cancel; "Save draft" (memo); "Publish" or "Schedule"; published announcement: "Save changes" and "Delete announcement". Publish confirms "Publish now? Employees will be notified." Server errors show by their field; any other message shows above the buttons.

- [ ] Write tests: `HR opens the new post screen for each type`; `HR edits an announcement and sees its Manila publish time`; `an employee cannot open the edit screen` (403); `deleting an announcement returns to the list`.
- [ ] Run `php artisan test --filter=PostFormPages`: fails, implement, passes.
- [ ] `npm run types` and `npx eslint` on the changed files: pass.

### Task 8: Check the whole thing, then write it down

- [ ] `php artisan test`, `npm run types`, `npx eslint` and `pint --test` on changed files: all pass.
- [ ] Browser check as HR and as an employee, light and dark, phone width: new post with preview (PDF, picture, Word), drag and drop, both dashboards, both lists, the announcement page. **Save drafts only.**
- [ ] Update `docs/vault`: `Modules/Documents.md`, `Modules/Dashboard-and-Notifications.md`, `Database.md`, `API.md`, `Frontend.md`, `Tests.md`, `Changelog.md`, `Decisions.md`, `00-Index.md` (drop the public-channel item).
- [ ] Ask the user to look, then make the one commit (code, spec, plan; not `docs/vault`, `CLAUDE.md`, `.gitignore`).
