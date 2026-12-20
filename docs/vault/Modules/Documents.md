---
tags: [module, documents, memos, announcements]
status: done
last_updated: 2026-12-09
related_files:
  - app/Services/MemoService.php
  - app/Services/MemoNotifier.php
  - app/Services/AnnouncementService.php
  - app/Services/PostFeedService.php
  - app/Support/PublishTime.php
  - app/Console/Commands/PublishDuePosts.php
  - app/Http/Controllers/Admin/MemoController.php
  - app/Http/Controllers/MemoController.php
  - app/Http/Controllers/MemoFileController.php
  - app/Http/Controllers/AnnouncementController.php
  - app/Http/Controllers/Admin/AnnouncementHistoryController.php
  - app/Support/MemoFiles.php
  - app/Support/AnnouncementFiles.php
  - resources/js/pages/Admin/Memos
  - resources/js/pages/Memos
  - resources/js/pages/Announcements/Show.tsx
  - resources/js/pages/Admin/Announcements/History.tsx
  - resources/js/components/posts/post-panel.tsx
  - resources/js/components/announcements
  - resources/js/components/memo-file-preview.tsx
  - resources/js/lib/memo-limits.ts
  - resources/js/types/post.ts
  - config/memos.php
---

# Documents

Two kinds of post, one set of screens. Each is **one uploaded file** with a title (the file's name unless HR types one). Each keeps its own table and rules; only the reading is joined (`PostFeedService`).

Built 2026-12-09 on branch `feature/memos-and-announcements`; not yet looked at in a browser, not committed at the time of writing. Design: `docs/superpowers/specs/2026-12-09-memos-and-announcements-design.md`.

| | Memos | Announcements |
|---|---|---|
| Purpose | official memos, kept for good | short notices |
| States | draft (maybe scheduled) → published ⇄ withdrawn | waiting (scheduled) → posted → removed (by hand or auto-delete) |
| Can be saved without going out | yes (draft) | no |
| Edited after it is out | no | yes, nobody is notified again |
| File disk | private | public (archived to private on removal) |

## Who can do what
| Action | Superadmin | HR admin | Employee |
|---|---|---|---|
| Create, schedule, publish, withdraw, restore, delete memos | yes | yes | no |
| Read published memos and their files | yes | yes | yes, if approved |
| See drafts, scheduled and withdrawn posts | yes | yes | no |
| Post, schedule, edit, remove announcements | yes | yes | no |
| See removed announcements | yes | yes | no |

Announcement write routes carry only `auth, verified`; the admin role is checked **inside** `AnnouncementController`. The announcement edit screen and memo admin routes use `role:admin|superadmin`. Reading is guarded by `MemoPolicy` (also for announcement pages) and, for memos, `visibleTo`.

## Scheduling
- `publish_at` (nullable, UTC) on `memos` and `announcements`. HR types and reads it in Asia/Manila (`PublishTime`, format `Y-m-d\TH:i`); a time in the past ("Choose a time that is still ahead.") or more than a year ahead ("Choose a time within the next year.") is refused.
- A memo draft with `publish_at` is **scheduled**. An announcement with `publish_at` is **waiting**: not on any employee screen, no bell, email or live event.
- `posts:publish-due` runs every minute. It re-reads each row under a lock, so a time HR moved or cleared meanwhile is respected. A post that fails is logged and tried again next minute.
- A scheduled post is dated with the day it goes out. A scheduled memo's "published by" is whoever set the time; a scheduled announcement's history line has no user.
- **The scheduler must run on the server**, or scheduled posts never go out ([[Operations]]).

## Memos

### Life cycle
| Action | Allowed from | Effect | Refused with |
|---|---|---|---|
| Save draft | new, or draft | title typed or from the file name; `memo_date` = today (new); file replaced if chosen | "This memo is no longer a draft, so your changes were not saved." |
| Schedule / unschedule | draft | sets or clears `publish_at`; history line | same |
| Delete | draft | files removed, soft delete | 403 |
| Publish | draft with a file | `published`, `memo_date` = today, everyone notified | 409; "Upload the memo file before publishing." |
| Withdraw | published | reason required (≤255); bell rows removed | 409 |
| Restore | withdrawn | visible again; **nobody is notified again** | 409 |

- A published memo cannot be edited: withdraw it and publish a new one.
- Draft save, schedule and publish lock the row. Notification failure after publishing is logged, the publish stands.
- Every action is written to `record_events`; the detail page shows it as **History**.
- "Today" is Asia/Manila (`config/memos.php`); the app itself runs on UTC.

### File rules
PDF, JPG, PNG, DOC, DOCX; up to 10 MB. Stored on the private disk at `memos/{id}/file`. `MemoFiles::fileOf` only returns a path inside that memo's own folder. PDF and images are sent inline, Word as a download, with `nosniff`. Same numbers in `resources/js/lib/memo-limits.ts` (kept equal by `MemoLimitsParityTest`).

### Who is told on publish (`MemoNotifier`)
Every approved and verified user except the publisher and applicants (applicants cannot open memos), 100 at a time:
- bell `MemoPublishedNotification` ("New memo: …", link `/memos/{id}`), saved at once
- email `MemoEmailNotification`, queued
- live event `MemoPublished` → `memo-published` on private channel `memos`

## Announcements

### Post, edit, remove (`AnnouncementController`, `AnnouncementService`)
- **Post:** title typed or from the file name, tag `General`, date = today (Manila), `body` null. Optional time, optional **auto-delete** with a date after today (and after the publish day). Posting now sends bell + queued email to approved, verified non-applicant users except the poster, and a live event.
- **Edit:** a new file replaces all old files (old ones deleted, title follows unless typed). A waiting one can get another time, or an empty time to publish now. A time sent for one that has already gone out is refused ("This announcement has already gone out, so your changes were not saved."). Edit and removal lock the row against the minute job. Nobody is notified again.
- **Remove:** files move to the private archive `announcements/archive/{id}/`, bell rows deleted, soft delete, live event (none for a waiting one). Goes back to the HR list.
- Old text announcements keep their `body` and tag and can still be read.

File types: PDF, Word, Excel, PowerPoint, JPG, PNG, GIF, ZIP; up to 10 MB. Stored at `announcements/attachments/{uuid}/{cleaned name}.{real extension}` on the public disk (anyone with the link can open it). Same numbers in `memo-limits.ts` (checked by `PostFormPagesTest`).

### Auto-delete
`announcements:delete-expired` runs every minute: removes where `delete_after <= today`, today in Asia/Manila. If moving a file fails, the announcement stays.

## Screens
- **HR list** (`/admin/memos`, menu **Memos & Announcements**): both kinds. Tabs All / Drafts / Scheduled / Published / Withdrawn with counts, search by title as you type, 15 per page. Columns: Title, Type, Date, Status, Made by, Actions (**Edit** on drafts, scheduled memos and every announcement). Header: **New post**. In the panel: **Removed announcements**.
- **New post and edit** (`PostForm.tsx`; `/admin/memos/create?type=`, `/admin/memos/{memo}/edit`, `/admin/announcements/{id}/edit`): type (locked after the first save), drop zone, title, When **Now** / **Later**, auto-delete (announcements). The preview is made in the browser from the chosen file (PDF and pictures). Buttons: **Cancel**, **Save draft** (memo, only with Now), **Publish** (asks first) or **Schedule**, **Save changes** on a posted announcement, **Delete announcement**.
- **Memo detail** (`/admin/memos/{memo}`): View file, Publish (**Publish now** when scheduled), Restore, Withdraw, delete, preview, History.
- **Removed announcements** (`/admin/announcements/history`): 20 per page, with who removed them or "Auto-deleted (expired)".
- **Employee list** (`/memos`): published posts of both kinds, type and year filters, title search, 15 per page; wide screens show the chosen file beside the list.
- **Memo page** (`/memos/{memo}`) and **announcement page** (`/announcements/{id}`): date, file preview and download. A waiting or removed announcement is 404.
- **Dashboards** (employee and HR): one panel **Memos & announcements**, newest 5 mixed ([[Dashboard-and-Notifications]]).

### Live events
`AnnouncementPosted` (`AnnouncementPosted`), `AnnouncementUpdated` (`announcement.updated`), `AnnouncementDeleted` (`AnnouncementDeleted`), all on the private channel `memos`.

## Routes
| Method and path | Name | Who |
|---|---|---|
| GET `/memos`, `/memos/{memo}`, `/memos/{memo}/file` | `memos.*` | signed in and verified |
| GET `/announcements/{announcement}` | `announcements.show` | signed in and verified, approved |
| GET, POST `/admin/memos`; GET `/admin/memos/create` | `admin.memos.index/store/create` | admin, superadmin |
| GET, PUT, DELETE `/admin/memos/{memo}`; GET `…/edit`, `…/file` | `admin.memos.*` | admin, superadmin |
| POST `/admin/memos/{memo}/publish`, `/withdraw`, `/restore` | `admin.memos.*` | admin, superadmin |
| POST `/announcements`; PUT, DELETE `/announcements/{announcement}` | `announcements.*` | signed in + role check in controller |
| GET `/admin/announcements/{announcement}/edit` | `admin.announcements.edit` | admin, superadmin |
| GET `/admin/announcements/history` | `admin.announcements.history` | admin, superadmin |

## Tables ([[Database]])
- `memos`: subject, memo_date, file_path, file_name, status, publish_at, published_at/by, withdrawn_reason, created_by, updated_by, soft delete. User links become null if the user is deleted.
- `announcements`: title, body, date, tag, attachments (JSON), auto_delete, delete_after, publish_at, created_by, soft delete. **`created_by` cascades:** deleting an HR account deletes their announcements.
- `record_events`: subject_type, subject_id, user_id, action, details (JSON).

## Printed forms (kept with their modules)
PDS and WES ([[PDS]]), Service Record ([[Service-Records]]), CSC Form 6 ([[Leave]]), ARTA ID ([[ID-Creation]]).

## Tests
`tests/Feature/Posts/`, `tests/Feature/Memos/`, `tests/Feature/AnnouncementTest.php`, `tests/Feature/Announcements/AnnouncementHistoryTest.php`. List: [[Tests]].

## Open items
- Small, left from the 2026-12-09 review: a scheduled memo with a missing file retries every minute and only the log says so; clearing the title and saving leaves the box empty; a new file may not refill the title of an older announcement; dropping a file outside the drop zone opens it in the browser; the announcement page does not use the layout title; `Announcement::scopePublished` is unused.
- Look at the new screens in a browser (HR and employee, light and dark, phone width).
- Confirm the scheduler runs on the live server.
- Deleting a user erases their announcements.
- No general document tracking or routing. Unclear whether "Documents" is meant to include it.
