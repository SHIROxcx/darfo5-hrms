---
tags: [conventions]
status: current
last_updated: 2026-12-16
related_files:
  - .claude/skills/architecture-guard/SKILL.md
  - .claude/skills
  - .env.example
  - composer.json
  - package.json
  - phpunit.xml
  - tests/Pest.php
  - AGENTS.md
---

# Conventions

## Naming and placement
Full rules: `.claude/skills/architecture-guard/SKILL.md`.

| Thing | Convention |
|---|---|
| Controller | `{Thing}Controller`; HR ones in `Admin/`, superadmin in `SuperAdmin/` |
| Service | `{Domain}Service` |
| Event | past tense (`MemoPublished`) |
| New page | `resources/js/pages/{Admin\|SuperAdmin\|Employee}/{Feature}/Index.tsx`; `pds/`, `auth/`, `settings/` stay lowercase |
| Shared component | kebab-case file in `resources/js/components/`; use `components/ui` and `cn()` |
| Route name | `area.thing.action` |
| Test | Pest, `tests/Feature/{Area}/…Test.php` |

## Code rules
- Access is decided on the server ([[Roles-and-Permissions]]).
- Never edit `resources/js/{routes,actions,wayfinder}` (generated).
- Length and format limits are written twice (server rules and `resources/js/lib`); parity tests fail if they differ.
- Multi-step saves go in a database transaction; delete replaced files only after it succeeds.
- Personal files go on the private disk.
- Never restyle the official PDF forms. Screens follow the redesign spec ([[Frontend]]).
- Never invent HR rules; open ones are in `hr-policy-questions.md`.
- A deliberate shortcut gets a `shortcut:` comment saying its limit.

## Working rules
- Ask before commit, push or migrate.
- Read [[00-Index]] first; update the module note, [[Changelog]] and [[Decisions]] after a change.
- When the owner approves a finished module, write `docs/guides/<module>.md` (`module-docs` skill).

## Commands
| Command | Does |
|---|---|
| `composer dev` | server, queue, Vite, Reverb, scheduler |
| `php artisan test` (`--filter=Name`) | tests |
| `composer test` | Pint check, then the tests. The Pint step passes since 2026-12-16 |
| `npm run types` | TypeScript check |
| `npm run build` | production build (also regenerates route helpers) |
| `vendor/bin/pint <paths>` | PHP format, changed files only |
| `npx eslint <paths> --fix`, `npx prettier --write <paths>` | JS format, changed files only. Never run `npm run lint` or `npm run format` on the whole repo: they also rewrite the generated folders `resources/js/routes`, `actions` and `wayfinder` |
| `npx eslint . --max-warnings 0` with `--ignore-pattern` for those three folders | whole-repo JS check (0 problems on 2026-12-16) |
| `php artisan route:list` | routes |
| `php artisan migrate:fresh --seed` | **erases** and rebuilds the development database |
| `php artisan mail:test <address>` | test email settings |

## Testing
- SQLite in memory, `local` and `public` disks faked, mail and queue run in memory, captcha and forced 2FA off (`phpunit.xml`, `tests/Concerns/RefreshesDatabaseWithFakeDisks.php`).
- Do not call `$this->seed()`: the location seeders are MySQL only. Create roles with `Role::findOrCreate`.
- Do not render real PDFs in tests; test the HTML.
- PDS helpers in `tests/Pest.php`: `pdsUser()`, `pdsWorkRow()`, `pdsSectionPayload()`.
- To script a login locally, set `CAPTCHA_ENABLED` and `REQUIRE_ADMIN_2FA` to false.
- List of all tests: [[Tests]].

## Project skills (`.claude/skills/`)
`architecture-guard`, `admin-module`, `module-docs`, `hrms-authz-check`, `csc-hr-rules`, `official-form-pdf`, `notify-employee`, `dev-doctor`, `security-hardening`, `dead-code-cleanup`. When to use each: `CLAUDE.md`.

## Environment variables (names only)
| Group | Names |
|---|---|
| App | `APP_NAME` `APP_ENV` `APP_KEY` `APP_DEBUG` `APP_URL` `ID_QR_URL` `APP_LOCALE` `APP_FALLBACK_LOCALE` `APP_MAINTENANCE_DRIVER` `BCRYPT_ROUNDS` `LOG_CHANNEL` `LOG_STACK` `LOG_LEVEL` `VITE_APP_NAME` |
| Database and runtime | `DB_CONNECTION` `DB_HOST` `DB_PORT` `DB_DATABASE` `DB_USERNAME` `DB_PASSWORD` `SESSION_DRIVER` `SESSION_LIFETIME` `SESSION_ENCRYPT` `SESSION_PATH` `SESSION_DOMAIN` `QUEUE_CONNECTION` `CACHE_STORE` `FILESYSTEM_DISK` |
| Mail | `MAIL_MAILER` `MAIL_SCHEME` `MAIL_HOST` `MAIL_PORT` `MAIL_USERNAME` `MAIL_PASSWORD` `MAIL_FROM_ADDRESS` `MAIL_FROM_NAME` `MAIL_ALWAYS_TO` (development safety) |
| Sign-in | `CAPTCHA_ENABLED` `CAPTCHA_DRIVER` `RECAPTCHA_SITE_KEY` `RECAPTCHA_SECRET_KEY` `REQUIRE_ADMIN_2FA` |
| Real time | `BROADCAST_CONNECTION` `REVERB_APP_ID` `REVERB_APP_KEY` `REVERB_APP_SECRET` `REVERB_HOST` `REVERB_PORT` `REVERB_SCHEME` `REVERB_SERVER_HOST` `REVERB_SERVER_PORT` `REVERB_TLS_CERT` `REVERB_TLS_KEY` `REVERB_VERIFY_TLS` `VITE_REVERB_APP_KEY` `VITE_REVERB_HOST` `VITE_REVERB_PORT` `VITE_REVERB_SCHEME` |
| Leave form | `LEAVE_FORM_TIMEZONE` `LEAVE_CERTIFYING_OFFICER_NAME` `LEAVE_CERTIFYING_OFFICER_TITLE` `LEAVE_RECOMMENDING_OFFICER_NAME` `LEAVE_RECOMMENDING_OFFICER_TITLE` `LEAVE_APPROVING_OFFICIAL_NAME` `LEAVE_APPROVING_OFFICIAL_TITLE` |
| PDF | `BROWSERSHOT_NODE_BINARY` `BROWSERSHOT_NPM_BINARY` `BROWSERSHOT_CHROME_PATH` |

Other names in the config files are Laravel defaults for services not used here.

See [[Architecture]], [[Operations]].
