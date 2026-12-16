---
tags: [architecture]
status: current
last_updated: 2026-12-09
related_files:
  - composer.json
  - package.json
  - vite.config.ts
  - bootstrap/app.php
  - routes/web.php
  - app/Providers/AppServiceProvider.php
  - app/Providers/FortifyServiceProvider.php
  - app/Http/Middleware/HandleInertiaRequests.php
---

# Architecture

One Laravel app that serves a React front end through Inertia. Used inside the office network.

## Stack
| Layer | Used |
|---|---|
| Backend | PHP 8.2+ (CI uses 8.4), Laravel 12 |
| Auth | Fortify, custom email OTP and captcha, spatie/laravel-permission |
| Frontend | React 19 (React Compiler), TypeScript, Inertia 2, Tailwind v4, radix/shadcn, lucide icons, SweetAlert2 ([[Frontend]]) |
| Build | Vite, Wayfinder |
| Database | MySQL (InnoDB). Tests: SQLite in memory |
| Real time | Reverb (server), Echo + pusher-js (browser) |
| PDF | spatie/browsershot (headless Chrome through Node and puppeteer) |
| QR | endroid/qr-code |
| Tests | Pest 3 ([[Tests]]) |

## How a request flows
```mermaid
flowchart LR
    B[Browser: React page] -->|Inertia visit or axios| M[web middleware]
    M --> C[Controller]
    C --> S[Service / Model]
    S --> DB[(MySQL)]
    C -->|Inertia::render| B
    S -->|notify| Q[(Queue: email)]
    S -->|broadcast| R[Reverb] -->|Echo| B
```
- `Inertia::render('x/y')` loads `resources/js/pages/x/y.tsx`.
- There is **no separate API**: no `routes/api.php`, no tokens. The few JSON routes use the login session ([[API]]).
- Wayfinder generates typed address helpers into `resources/js/{routes,actions,wayfinder}` (never edit).

## Folders
| Path | Holds |
|---|---|
| `app/Http/Controllers` | `Admin/` (+ `ReferenceData/`), `SuperAdmin/`, `Settings/`, the rest for everyone; `Concerns/` shared traits |
| `app/Http/Middleware` | access and request rules (below) |
| `app/Http/Requests` | form validation classes (few; most rules are in controllers) |
| `app/Services` | business rules: leave, holidays, memos, ID, dashboard, PDF building |
| `app/Actions` | Fortify hooks, service record CSV import |
| `app/Support` | private files, PDS rules and formats, captcha, PDF setup |
| `app/{Events,Notifications,Listeners,Mail}` | messages and live updates |
| `app/{Policies,Broadcasting}` | memo access |
| `app/Console` | scheduled and helper commands |
| `resources/js` | pages, components, layouts, hooks, lib ([[Frontend]]) |
| `resources/views` | print forms and emails (Blade) |
| `database` | migrations, seeders, factories |
| `tests` | Pest |
| `Files/` | official blank forms |
| `docs/` | guides, specs, this vault |

## Global web middleware (`bootstrap/app.php`)
| Middleware | Does |
|---|---|
| `EnsureAccountIsActive` | signs out a revoked, unapproved or inactive employee |
| `RequireTwoFactorForAdmins` | admin and superadmin must set up an authenticator app (`REQUIRE_ADMIN_2FA`) |
| `ThrottleAuthForms` | limits sign-up and forgot-password |
| `HandleAppearance` | light/dark from the cookie |
| `HandleInertiaRequests` | shared props |
| `AddLinkHeadersForPreloadedAssets` | preload headers |

Aliases: `role`, `permission`, `role_or_permission`. Cookies `appearance` and `sidebar_state` are not encrypted. An expired page token (419) goes to login with a message.

## Shared page props
`name`, `flash.error`, `sessionLifetime`, `auth.user` (with name, roles, permissions, avatar), `unreadNotificationsCount`, `sidebarOpen`.

## App-wide settings (`AppServiceProvider`)
- Dates are immutable (CarbonImmutable).
- Destructive database commands are blocked in production.
- Password rules (strict in production, [[Sign-in]]) and a custom reset email.
- When an email is verified, admins are told (`NotifyAdminsOnVerification`).

## Time
The app runs on **UTC**. Users are in Manila. Leave filing, memos and announcements use Asia/Manila on purpose (`config/leave.php`, `config/memos.php`); the dashboard uses UTC (open item).

## Files
| Disk | Holds | Reached by |
|---|---|---|
| private `local` | PDS uploads, signatures, memo files, saved leave forms, archived announcements | a controller, after an access check |
| public (`/storage/...`) | profile photos, live announcement files | anyone with the link |

## Background work
| Process | Does |
|---|---|
| Queue worker | sends email notifications |
| Reverb | live updates |
| Scheduler | `announcements:delete-expired` and `posts:publish-due` every minute, `notifications:prune` daily |

In-app (bell) rows and broadcasts are written during the request. Running all of it: [[Operations]].

## Open items
- `barryvdh/laravel-dompdf` is installed but no use of it was found in `app`, `config`, `routes` or `resources` (checked 2026-12-08). Candidate for removal.

See [[Database]], [[Security]], [[Conventions]].
