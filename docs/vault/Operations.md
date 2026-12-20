---
tags: [operations, deploy, setup]
status: current
last_updated: 2026-12-18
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
- Applicant accounts ([[Hiring]], 2026-12-17) exist on the development PC only: not committed, not deployed. **Six migrations** (`2026_12_17_000000_create_applicant_profiles_table`, `..._000100_create_applicant_positions_table`, `..._000200_create_applicant_documents_table`, `..._000300_create_job_postings_table`, `..._000400_create_job_applications_table`, `..._000500_add_duties_to_job_postings_table`); the `applicant` role is still created at the first sign-up. On the development PC the `RECAPTCHA_SITE_KEY` is Google's public test key (the widget says "for testing purposes only" and accepts anything) and `APP_NAME` is "ICT INVENTORY" (shown in the browser tab): the server's `.env` needs a real reCAPTCHA key pair (or the picture code) and the right `APP_NAME`. Before sign-up is opened to the public: the server must be reachable from outside the office with a real certificate (today self-signed), the mail sender must work (every sign-up and every approval sends email; the temporary account has a daily limit), a database backup must be taken first, and the deploy must include this work (the last deployed commit is older).
- Change the seeded default passwords on any real server.

## Suggested checks after a deploy
Log in as each role, open the dashboard, generate one PDF, `php artisan mail:test <address>`, confirm both services are running.

## Open items
- **Load check, 2026-12-17** (1,500 applicants + 1,000 employees; details in [[Changelog]]). Not measured on the real server, only on the development PC. Before a sign-up day: (a) mail: the code email is sent while the person waits, about one to three seconds each (an estimate, not measured), and a personal Gmail account stops at roughly 500 mails a day, so use the office mail account or spread sign-ups over days; (b) PHP on the server needs `upload_max_filesize` and `post_max_size` of at least 8M (PHP's default of 2M refuses a 5 MB resume; this PC has 12M and 64M); (c) the IIS FastCGI pool should allow several PHP processes: a login costs about 0.2 s of one core (bcrypt, 12 rounds), a page 20 to 60 ms; (d) the queue worker service must be running (it is installed on the server); (e) disk: up to 15 files of 5 MB per applicant is the worst case, a resume and a letter of intent about 1 MB each is the usual one.
- Confirm the scheduler runs on the server (without it scheduled memos and announcements never go out, announcements never auto-delete and old notifications stay).
- The 2026-12-09 migration (`publish_at`) must run when the memos and announcements work is deployed.
- The 2026-12-18 migration `add_email_alerts_to_chat` ([[Chat]]) must run with `create_chat_tables` when the chat is deployed: the HR Messages page reads `app_settings`. Run on the development database 2026-12-18 (batch 13); not on the live server. The chat emails (HR's switch, off by default) need the scheduler, the queue worker and a working mail sender.
- The 2026-12-18 migration `create_chat_tables` ([[Chat]]) must run when the chat is deployed: the menu asks for the unread chat count on every signed-in page, so **without it every page fails**. Run on the development database 2026-12-18 (batch 12); not on the live server. The chat's live updates need the Reverb service running on the server (without it messages are saved and show after a reload).
- The six 2026-12-17 migrations (`applicant_profiles`, `applicant_positions`, `applicant_documents`, `job_postings`, `job_applications`, and `job_postings.duties`) must run when the applicant work is deployed (`deploy.ps1` runs `migrate --force`). Run on the development database 2026-12-17; not on the live server.
- The PDS Excel import needs the PHP **zip** extension on the server (no new Composer package). Check with `php -m` on the server; without it the import button answers with an error, nothing else breaks.
- **Sample applicants for showing HR the Recruitment screens** (development computer only): `php artisan db:seed --class=ApplicantDemoSeeder` makes 5 new applicants (`new.applicant1` to `5@example.com`) and 5 past DA employees (`past.employee1` to `5@example.com`), each with a filled PDS, a resume and a letter of intent (PDF files), 5 trainings and certificates, positions held and wanted. Safe to run again (replaces their data); refuses to run in production; sends no email. They share one sample password that is in the seeder, so they must **not** be copied to the live server: do not restore a development backup there.
- Applicant certificates go to `storage/app/private/applicant/`, and new hires' scanned requirements to `storage/app/private/new-hire/` (both folders are deleted when the account is deleted, like `pds/`). Make sure the disk has room and that the backup covers `storage/app` before opening sign-up.
- Nothing in the repository takes a scheduled backup, and a manual `deploy.ps1` run takes none. Run `backup-database.ps1` first.
- No copy of uploaded files (PDS attachments, memos) in the backup script.
- Self-signed certificate on the server.
