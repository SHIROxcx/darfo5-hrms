---
tags: [changelog]
status: current
last_updated: 2026-12-16
related_files:
  - docs/changes-november-2026.md
---

# Changelog

Changes made while the vault is in use. Older history: `git log`, `docs/changes-november-2026.md`.

## 2026-12-16
- Vault, the vault rules in `CLAUDE.md` and the `AGENTS.md` rewrite committed as `f669f9d`.
- Whole-repo style cleanup, in three commits on `feature/memos-and-announcements` (not pushed): formatting (`eb8b5c9`: Pint on all PHP, ESLint import order, Prettier on `resources/` except the generated Wayfinder folders), unused code removed (`71365ee`), then the React hook fixes. `composer test` passes its Pint step again. ESLint reports 0 problems (with `--max-warnings 0`, generated folders skipped), Prettier and `tsc` are clean, the production build works. Full run: 1103 passed, 5 skipped.
- Prettier wraps at 80 characters, so many long lines were split. Three lists that parity tests read as one line carry `// prettier-ignore`: `MEMO_FILE_EXTENSIONS` and `ANNOUNCEMENT_FILE_EXTENSIONS` in `resources/js/lib/memo-limits.ts`, `PDS_ID_FORMATS` in `resources/js/lib/pds-formats.ts`.
- `AppLogoIcon` takes no props: its `className` was never applied, and its five call sites no longer pass one.
- Bugs found by the hook rules and fixed: in `resources/js/pages/Profile/Show.tsx` the search box of the company-info window was replaced on every keystroke (`SearchInput` and `Spin` now live at module level); `RadioGroup` in `QuestionsSection.tsx` is a render function; `ReferencesSection.tsx` resets its "image loaded" flag while rendering; `EmployeeFilters.tsx` resets its draft in the open handler; `usePhLocations.ts` no longer sets `loadingProvinces` again on mount.
- Left as they were, each marked `eslint-disable ... -- reason`: `components/notification-drawer.tsx` (deps), `hooks/usePhLocations.ts` (block), `pages/Admin/ReferenceData/DivisionsSections/Index.tsx` (deps), `pages/auth/register.tsx`, `pages/auth/verify-email.tsx` (deps), `pages/pds/WorkExperienceSheetModal.tsx` (block), `pages/pds/sections/EligibilitySection.tsx` (two), `pages/pds/sections/PersonalInfoSection.tsx` (two). Open: the unmount cleanup in `EligibilitySection.tsx` only releases the preview links of the first render.
- Checked in a browser with the captcha off for that run only: employee PDS sections IX and X, HR profile company-info search. Not looked at: the sign-in 2FA page (logo), the employee filter sheet, the location selects with saved data.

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
