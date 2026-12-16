---
tags: [changelog]
status: current
last_updated: 2026-12-09
related_files:
  - docs/changes-november-2026.md
---

# Changelog

Changes made while the vault is in use. Older history: `git log`, `docs/changes-november-2026.md`.

## 2026-12-09
- Dark mode committed as `2920ab4` on branch `feature/dark-mode` (not pushed). Full run: 1057 passed, 5 skipped; types pass. `pint --test` fails on many older files, so `composer test` stops before the tests.
- Wrote the design for joining memos and announcements (`docs/superpowers/specs/2026-12-09-memos-and-announcements-design.md`), approved the same day.
- Built it on branch `feature/memos-and-announcements` (uncommitted): one HR list and one post form for both types with preview, drag and drop and a publish time; one list and one dashboard panel for readers; announcement page; `publish_at` column (migrated on the development database) and `posts:publish-due`; announcement live events moved to the private `memos` channel; auto-delete uses the Manila date. The pop-up post window, the old dashboard announcement panel and the file-only memo form were removed.
- Independent review of the above, then fixed: editing or removing a scheduled announcement as its time arrived could hide it again and notify twice; a scheduled memo recorded its last editor as publisher; a mistyped far year caused a server error on MySQL. Full run: 1103 passed, 5 skipped; types pass.
- Browser check of the new screens not done: it needs a sign-in, and switching the login security code off for it was not permitted.

## 2026-12-08
- `.gitignore`: added `.obsidian/` (Obsidian's personal screen settings).
- Expanded the vault in detail from the source: all module and core notes. Added [[Frontend]], [[Operations]], [[Security]], [[Tests]].
- Corrected statuses: Profile, ID Creation, Reference Data and Dashboard are "in progress".
- `CLAUDE.md` rule 5 now allows detailed notes. No application code changed.
- Found while reading: blank abbreviation in reference data gives a server error (confirmed with a temporary test, then removed).

## 2026-12-07
- Created the vault and added the vault rules to `CLAUDE.md`. No application code changed.
- State at creation: `main` at `03e5b76`, plus uncommitted work already in the folder (dark mode and theme: `resources/css/app.css`, `resources/views/app.blade.php`, `app/Http/Middleware/HandleAppearance.php`, several components, `tests/Feature/AppearanceTest.php`).
