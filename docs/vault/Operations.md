---
tags: [operations, deploy, setup]
status: current
last_updated: 2026-12-09
related_files:
  - composer.json
  - deploy.ps1
  - backup-database.ps1
  - .github/workflows/ci.yml
  - .github/workflows/deploy.yml
  - .github/scripts
  - docs/ci-cd.md
  - docs/email-gmail-setup.md
  - .claude/skills/dev-doctor/SKILL.md
  - config/services.php
---

# Operations

Running, testing and deploying. No server addresses or secrets here.

## Development PC (Windows + WAMP)
1. Start WAMP (MySQL).
2. First time: `composer install`, `npm install`, copy `.env.example` to `.env`, `php artisan key:generate`, `php artisan migrate --seed`.
3. `composer dev` starts the web server, queue, Vite (127.0.0.1:5173), Reverb and scheduler together.

Start-up errors (app key, SQLite instead of MySQL, missing Reverb keys, Vite manifest): use the `dev-doctor` skill.

PDFs need Chrome and Node. If they are not found, set `BROWSERSHOT_NODE_BINARY`, `BROWSERSHOT_NPM_BINARY`, `BROWSERSHOT_CHROME_PATH`.

## CI (`.github/workflows/ci.yml`)
Runs on pushes and pull requests to `main`.

| Fails the run | Only warns |
|---|---|
| frontend build, type check, Pest tests | Pint and ESLint on changed files, `composer audit`, `npm audit` |

## Production
Windows VM, IIS, MySQL, queue worker and Reverb as Windows services (`LaravelQueueWorker`, `LaravelReverb`).

### `deploy.ps1` (run on the server as Administrator; never on a development PC)
1. Checks `.env` is production with debug off, and `public/web.config` lists `index.php`.
2. Maintenance mode.
3. `composer install --no-dev`, clear caches, `npm ci`, `npm run build` (`-SkipFrontend` skips the last two).
4. `migrate --force`, rebuild caches, restart services.
5. Leave maintenance mode, then check both services and that `/` and `/login` answer 200.

If a step fails the site **stays in maintenance mode**. Fix and run again; do not just run `php artisan up`.

### `backup-database.ps1`
`mysqldump` of the database to `BACKUP_DIR` (default: `hrms-backups` next to the app), checks the dump finished, keeps the newest 14. The files hold personal data. `deploy.ps1` itself does **not** call it; the deploy workflow does, before deploying.

### Deploy workflow (`deploy.yml`, **not set up yet**)
Started by hand, on a self-hosted runner on the server: checks CI passed for the commit → updates the app folder → backup → `deploy.ps1`. Needs the repository variables `APP_DIR` and `BACKUP_DIR`. Setup steps and rollback: `docs/ci-cd.md`.

### Release state (as of 2026-12-07)
- Last deployed commit: `46e360a` (2026-12-01). `03e5b76` is pushed but **not deployed**.
- Mail was left on a temporary sender account (2026-11-26). Setup: `docs/email-gmail-setup.md`.
- Before printing ID cards set `ID_QR_URL`.
- Change the seeded default passwords on any real server.

## Suggested checks after a deploy
Log in as each role, open the dashboard, generate one PDF, `php artisan mail:test <address>`, confirm both services are running.

## Open items
- Confirm the scheduler runs on the server (without it scheduled memos and announcements never go out, announcements never auto-delete and old notifications stay).
- The 2026-12-09 migration (`publish_at`) must run when the memos and announcements work is deployed.
- Nothing in the repository takes a scheduled backup, and a manual `deploy.ps1` run takes none. Run `backup-database.ps1` first.
- No copy of uploaded files (PDS attachments, memos) in the backup script.
- Self-signed certificate on the server.
