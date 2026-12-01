---
name: module-docs
description: Use when the user approves a finished new or updated module in DARFO5 HRMS ("good to go", "approved", "okay na", "looks good now"), or asks to document or write a guide for a module or feature such as Memos, Leave, PDS, Announcements, Service Records or Sign-in.
---

# module-docs

When a finished module or module update is approved, write or update its guide: `docs/guides/<module-name>.md` (kebab-case, for example `leave.md`). One guide per module. `docs/modules/` holds the specs agreed before building; never overwrite a spec with a guide.

## What "good to go" means

| Situation | Do |
|---|---|
| A module was built or changed, and the user approves the result | Write or update its guide |
| The approval answers a plan or design that is not built yet | Build it first; write the guide when the finished result is approved |
| Several modules changed | One guide each |
| No module changed (a settings tweak, a question) | Say so and write nothing |

It approves **writing the guide only**. Committing, pushing and migrating each need their own yes.

## 1. Collect facts from the code

Write from what you read now, not from memory of the session.

- `git status` and `git diff`, or the module's recent commits: what changed
- `php artisan route:list --path=<prefix> -v`: pages, actions and who may reach them
- The module's controllers, pages, migrations, notifications and PDF views
- `php artisan test --filter=<Module>`: today's result
- The spec in `docs/modules/<module-name>.md`, if there is one: compare its "Done when" list with what was built, and set its Status to Built only if all of it was

## 2. Write the guide

Plain words first (HR and new staff read the top), technical details after. Keep this order; leave out a section only when the module has nothing for it.

```markdown
# <Module name>

Last updated: <date> · <commit id, or "not committed yet">

## What it does
Two or three sentences.

## Who can do what
| Action | Superadmin | HR admin | Employee |

## How to use it
Numbered steps for each role, with menu names and button labels as they appear on screen.

## Rules and limits

## Notifications and printed forms

## Technical details
| Page or action | Address | Controller | Screen file |
Database tables and migrations. New `.env` settings.

## Tested
What ran today and its result. What was not tested.

## Known issues and not built

## Change history
| Date | What changed |
```

- **Guide already exists:** correct the sections the change made wrong, and add one row at the top of Change history. Keep older rows.
- **First guide for an older module:** describe the whole module as it is now, not only the latest change.

## 3. Keep the other documents true

Correct the parts of `DOCUMENTATION.md` that the change made wrong (routes, permissions, tables).

## 4. Check, then report

- Every route of the module is in the guide, and every file it names exists.
- Only things that are built are described as working. Failing tests and open problems go under "Known issues", even though the user approved.
- No passwords, keys, server addresses or real employee data.

Reply with the guide's path, one line on what it now says, and any open issue. The guide stays a file in the project; publish it elsewhere only when asked.
