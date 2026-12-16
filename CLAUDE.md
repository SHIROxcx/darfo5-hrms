# CLAUDE.md

DARFO5 HRMS: an HR information system. Laravel 12, React 19 + TypeScript, Inertia.js (no separate JSON API for pages), Tailwind v4, shadcn/radix-ui, Pest. Domains: employees, Personal Data Sheet (PDS), service records, leave, reference data, announcements, notifications, official-form PDFs.

## Project context: the vault in `docs/vault`
1. At the start of every task, read `docs/vault/00-Index.md` first, then only the notes relevant to the task.
2. Use the vault as the source of truth for context. Open source files only when you need to edit them or the vault doesn't have the answer. If a note and the code disagree, the code wins: fix the note.
3. Do not search the codebase broadly unless the vault is missing the information. If it is missing, find it, then add it to the vault. Finding the callers of code you are changing is part of the edit, not a broad search.
4. After any code change, update the affected module note, `Changelog.md`, and `Decisions.md` (if a design choice was made), and set `last_updated`.
5. Notes hold facts only. Keep `00-Index.md` short; other notes may be detailed. Write file paths from the repository root.
6. Never write secrets, passwords, server addresses or personal employee data into the vault.

## Commands
- `composer dev` — server, queue, Vite, Reverb and scheduler together (use this to run the app)
- `composer test` — Pint check + Pest; single test: `php artisan test --filter=Name`
- `composer lint` — format PHP (Pint)
- `npm run lint` / `npm run format` / `npm run types` — ESLint, Prettier, `tsc --noEmit`
- `php artisan migrate:fresh --seed` — seeds roles, default users, reference data, PH locations

## Rules that apply to every task
- `Inertia::render('pds/Index')` maps to `resources/js/pages/pds/Index.tsx`. Page folders mirror controller namespaces (`Admin/`, `SuperAdmin/`, `Employee/`, …).
- **Never edit** `resources/js/routes/**`, `resources/js/actions/**` or `resources/js/wayfinder/`. Wayfinder generates them from `routes/*.php`. Import URLs from them instead of hardcoding.
- Roles (spatie/laravel-permission): `superadmin`, `admin` (HR), and employee (any authenticated, verified, approved user). Enforce access with `role:` middleware on the server, never only in the frontend.
- A fully onboarded account has both `email_verified_at` and `is_approved` (set by an admin). Verification uses OTP (`OtpController`); `User::sendEmailVerificationNotification()` is a no-op on purpose.
- PDS data is one table per section, keyed by `user_id`. List sections are ordered by `sort_order`.
- When the user approves a finished new or updated module ("good to go"), write its guide with the `module-docs` skill. That approval is not permission to commit or push.

## Use the project skills
| Task | Skill |
|---|---|
| Creating, moving or naming files | `architecture-guard` |
| New admin or superadmin module | `admin-module` |
| Module approved ("good to go"), or documenting a module | `module-docs` |
| Routes, controller actions, exposed data | `hrms-authz-check` |
| Leave, credits, CSC rules | `csc-hr-rules` |
| PDF forms (PDS, WES, Service Record, CSC Form 6, ARTA ID) | `official-form-pdf` |
| Notifications, Reverb, email | `notify-employee` |
| App won't start or env errors | `dev-doctor` |
| Security audit | `security-hardening` |
| Removing unused code | `dead-code-cleanup` |
| Reviewing or planning a screen: critique, accessibility, wording, design system | `design:design-critique`, `design:accessibility-review`, `design:ux-copy`, `design:design-system` |

The `design` plugin is declared in `.claude/settings.json`. Screens follow the approved redesign (`docs/superpowers/specs/2026-12-01-dashboard-redesign-design.md`); never restyle the official PDF forms.
