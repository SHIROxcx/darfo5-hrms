# AGENTS.md

DARFO5 HRMS: Laravel 12 + Inertia + React 19 + TypeScript. `CLAUDE.md` holds the core project rules; `DOCUMENTATION.md` is a generated reference dated 2026-09-30 (stale in places — verify against code). Task playbooks live in `.claude/skills/*/SKILL.md` and are exposed as OpenCode skills.

## Commands
- `composer dev` — server, queue worker, Vite, Reverb and scheduler together. `composer dev:ssr` skips Reverb and the scheduler; `npm run start` skips the queue worker.
- Before type-checking or running page tests on a fresh clone, run `npm run build` (or keep `npm run dev` running): `public/build` and `resources/js/{routes,actions,wayfinder}` are gitignored and generated. CI builds before checking.
- Tests: `php artisan test`; single test: `php artisan test --filter=Name`. `composer test` also runs a repo-wide Pint check that currently fails on legacy files before Pest runs — don't use it as your gate.
- Style: `vendor/bin/pint <paths>` (fix) / `--test` (check), `npx eslint <paths> --fix`, `npx prettier --write <paths>`. The repo-wide `composer lint` / `npm run lint` / `npm run format` scripts rewrite many legacy files.
- `npm run types` — `tsc --noEmit`.
- Before finishing: `npm run build` if you added or renamed a page, then `php artisan test`, `npm run types`, and scoped style fixes.
- CI (`.github/workflows/ci.yml`) must be green: build → types → Pest. Pint/ESLint only warn on changed files. Work on a branch and PR into `main`. Deploy is a manual Actions workflow; never run `deploy.ps1` (production IIS, requires `APP_ENV=production`, restarts the queue/Reverb services).

## Setup and environment
- Dev DB is MySQL (`darfo5_hrms`). `composer setup` neither creates it nor seeds; create it, then `php artisan migrate:fresh --seed` — roles, `superadmin@darfo5.hris.com` and `admin@darfo5.hris.com`, reference data, PH locations, leave types and 10 demo employees (all passwords `password`).
- Tests use SQLite `:memory:` (`phpunit.xml`), sync queue, array mail, null broadcasts, no CAPTCHA/2FA, and fake `local`/`public` disks. Never call `$this->seed()` in a test: `DatabaseSeeder` runs the PH location/barangay seeders, which use MySQL-only `SET FOREIGN_KEY_CHECKS`. Seed individual seeders, as existing tests do.
- Profile photos and announcement attachments are public (`php artisan storage:link`, `/storage/...`); PDS and memo files are on the private `local` disk and served by controllers after an ownership check.
- PDFs need Node + Puppeteer's Chrome; `.env.example` omits the optional `BROWSERSHOT_*` binary keys. Never render a real PDF in tests — call `buildHtml()` or mock the PDF service.
- Vite is pinned to `127.0.0.1:5173` with `strictPort`; `composer dev` fails if that port is taken.
- Logins require a picture CAPTCHA (`CAPTCHA_ENABLED`, default true) and admins/superadmins must enroll 2FA (`REQUIRE_ADMIN_2FA`, default true); tests turn both off. Set them false locally when scripting a login.

## Architecture
- `Inertia::render('x/y')` maps exactly to `resources/js/pages/x/y.tsx`. New pages mirror controller namespaces (`Admin/Memos/Index.tsx`, `Employee/Leave/Apply.tsx`); older `pds/`, `auth/`, `settings/` stay lowercase. Don't "fix" the casing.
- App and JSON routes are all in `routes/web.php` (which requires `routes/settings.php`); there is no `routes/api.php` or Sanctum — "API" means session-authenticated web routes.
- Spatie roles are separate: `role:admin` does not admit a superadmin. Use `role:admin|superadmin` when both should pass.
- PDS is one table per section (`pds_personal_info`, `pds_education`, …), keyed by `user_id`; list sections order by `sort_order`.
- PDS/memo length limits are mirrored by hand: server rules, `tests/Pest.php::pdsTextLimits()` / `config/memos.php`, and `resources/js/lib/{pds,memo}-limits.ts`. The parity tests fail when they drift.
- New business logic goes in `app/Services/` or `app/Actions/`, not route closures/controllers. Reuse `App\Http\Controllers\Concerns\BuildsPdsData` and existing services instead of re-assembling PDS data.
- Approval uses `is_approved` + `access_revoked_at`: use `User::isPendingApproval()`, `isRevoked()`, `scopePendingApproval()` (revoked is not pending). Employees with `employeeProfile.is_active === false` are blocked at login and signed out on the next request by `EnsureAccountIsActive`; a missing profile is not inactive. Admins/superadmins bypass approval checks; the login gate is in `FortifyServiceProvider`.
- Broadcasts are `ShouldBroadcastNow` events, channels in `routes/channels.php`, client config from `VITE_REVERB_*` in `resources/js/echo.ts`.
- PDF HTML is built in Blade/services and rendered through `App\Support\PdfBrowsershot::make()` (no-sandbox + binary paths). The ARTA ID goes through `IdCardPdfService`, which uses it too.
- In `local`, the `/{pds,service-records,leave}/html-preview/...` routes return the same HTML as the PDF; use them to iterate on layout instead of generating a PDF.

## Frontend
- Never edit `resources/js/routes/**`, `resources/js/actions/**` or `resources/js/wayfinder/**`. Wayfinder generates them from `routes/*.php` during Vite dev/build and they are gitignored.
- `@/` resolves to `resources/js/`. TypeScript is strict.
- Tailwind is v4 CSS-first: theme tokens and `@source` are in `resources/css/app.css`; there is no `tailwind.config.js`.
- ESLint enforces `import/order` and type-only imports; Prettier owns formatting. Use `resources/js/components/ui` primitives and the existing `cn()`/`cva` pattern; don't add another UI kit.

## HR rules and docs
- Never invent leave, credit, attendance or SPMS rules. Confirmed vs pending rules are in `.claude/skills/csc-hr-rules/SKILL.md`; undecided items are questions in `hr-policy-questions.md`.
- Task playbooks: `.claude/skills/{admin-module,architecture-guard,hrms-authz-check,official-form-pdf,notify-employee,dev-doctor,security-hardening,dead-code-cleanup,module-docs}/SKILL.md`. New module specs go in `docs/modules/<name>.md` (template: `docs/modules/_template.md`). When the user approves a finished module ("good to go"), write its guide in `docs/guides/<name>.md` following `module-docs`; that approval is not permission to commit or push.
