---
tags: [frontend, react, inertia]
status: current
last_updated: 2026-12-16
related_files:
  - resources/js/app.tsx
  - resources/js/echo.ts
  - resources/js/layouts
  - resources/js/components
  - resources/js/hooks
  - resources/js/lib
  - resources/js/pages
  - resources/css/app.css
  - vite.config.ts
---

# Frontend

## Start-up (`resources/js/app.tsx`)
Creates the Inertia app, resolves pages from `resources/js/pages/**/*.tsx`, applies the theme, and sends the browser to `/login` on any axios 419 (expired session). `ssr.tsx` exists for server rendering.

## Pages
| Folder | Screens |
|---|---|
| `auth/` | login, register, password, verify, two-factor, pending approval |
| `Dashboards/` | HR, employee, superadmin ([[Dashboard-and-Notifications]]) |
| `pds/` | [[PDS]] and the WES window |
| `Profile/` | [[Profile]] |
| `Employee/` | leave, ID card |
| `Admin/` | employees, leave, ID requests, memos and announcements (list, post form, memo detail), removed announcements, reference data |
| `SuperAdmin/` | [[Roles]] |
| `Memos/` | employee list of memos and announcements, memo page |
| `Announcements/` | announcement page |
| `settings/` | account settings |
| `public/` | QR check page |

## Layouts
- `layouts/app-layout.tsx`: sidebar + top bar, plus the **Are you still there?** warning. Takes `title`, `subtitle`, `actions`, `breadcrumbs`.
- `layouts/auth-layout.tsx`: sign-in screens.
- `layouts/settings/layout.tsx`: account settings tabs.

The top bar (`app-sidebar-header.tsx`) is where live channels are subscribed. A page without the app layout gets no live updates.

## Shared pieces
| Piece | Where |
|---|---|
| UI primitives (shadcn/radix) | `components/ui/` |
| Dashboard panel, stat tile, bar and column charts, date block | `components/dashboard/` |
| Menu | `components/app-sidebar.tsx` |
| Notification drawer | `components/notification-drawer.tsx` |
| Searchable dropdowns | `components/combobox.tsx`, `searchable-select.tsx` |
| Input that stops at a length limit | `components/limited-input.tsx` |
| Pagination links, status dot | `components/page-links.tsx`, `status-dot.tsx` |
| Signature drawing, captcha, ID preview | `components/signature-pad-modal.tsx`, `captcha-field.tsx`, `arta-id-preview-modal.tsx` |
| Memos & announcements dashboard panel, file preview | `components/posts/post-panel.tsx`, `components/memo-file-preview.tsx` |
| Announcement file icon, leave calendar | `components/announcements/`, `components/leave/` |

## Hooks and helpers
| File | For |
|---|---|
| `hooks/use-appearance.tsx` | light, dark, system (stored in `localStorage` and a cookie) |
| `hooks/use-reload-on.ts` | reload chosen props when a live event arrives |
| `hooks/useUnsavedChanges.ts` | warn before closing with unsaved edits |
| `hooks/usePhLocations.ts` | province, city, barangay lists |
| `hooks/useDebouncedValue.ts` | search-as-you-type |
| `lib/utils.ts` | `cn()`, `toUrl()` |
| `lib/employment-type.ts` | the four employment types and labels |
| `lib/pds-*.ts`, `lib/memo-limits.ts` | limits and formats that mirror the server |
| `lib/dashboard-format.ts` | dates that do not shift by a day |

## Look
- Theme tokens are in `resources/css/app.css` (`@theme`): a refined green scale and a **gold** used for "waiting for someone".
- Dark mode repeats colors in the same file: a screen using a new shade needs a line in both blocks.
- Redesign spec: `docs/superpowers/specs/2026-12-01-dashboard-redesign-design.md`. Redesigned so far: menu and both dashboards. Next: PDS.
- Official PDF forms are Blade views and are never restyled.

## Calling the server
- Pages: Inertia `router` and `useForm`.
- PDS saves and a few windows: axios.
- Prefer the generated route helpers over typed-out addresses. Some older screens still hardcode them (for example the PDS page).

## Checks
`npm run types`, `npx eslint <paths>`, `npx prettier --write <paths>`. Lines that a parity test reads as one line carry `// prettier-ignore` (`resources/js/lib/memo-limits.ts`, `pds-formats.ts`). An `eslint-disable` comment must give its reason after `--`. A React component is never defined inside another component (it is remounted on every render and loses focus); define it at module level.

## Open items
- `axios` is used directly but not listed in `package.json` (it arrives with Inertia). Add it before any Inertia upgrade.
- Several HR tables scroll sideways on phones.
- Uncommitted dark-mode work was in the working tree on 2026-12-07 (menu, top bar, panels, theme, `tests/Feature/AppearanceTest.php`).
