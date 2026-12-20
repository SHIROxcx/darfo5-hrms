---
tags: [frontend, react, inertia]
status: current
last_updated: 2026-12-18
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
| `auth/` | login, **register** (the one sign-up page: three cards, then `register/EmployeeSignUpForm.tsx` or `register/ApplicantSignUpForm.tsx` with the past-employee survey), password, verify, two-factor, pending approval ([[Sign-in]]) |
| `Applicant/` | `Application/Index.tsx` (My Application: Details, Positions held, Documents: resume, letter of intent, trainings and certificates) ([[Hiring]]); there is no applicant home, `/dashboard` goes to the job board |
| `Admin/Jobs/` , `Applicant/Jobs/` | job openings: HR list with the Post/Edit window (`JobFormModal.tsx`), HR detail with applicants; applicant **job board** (`Index.tsx`: filters and cards with Details) and **job details** (`Show.tsx`: facts, About the role, What you'll do, Who we're looking for, floating Apply bar) ([[Hiring]]); types and date helpers in `types/job.ts` |
| `Admin/Recruitment/` | Recruitment overview: tiles, applications per job, applicant statistics ([[Hiring]]). The three Recruitment tabs (Overview, Job postings, Applicants) are `components/recruitment/recruitment-tabs.tsx`, shown on each of the three pages |
| `Dashboards/` | HR, employee, superadmin ([[Dashboard-and-Notifications]]) |
| `pds/` | [[PDS]], the WES window and `PdsImportModal.tsx` (Import from Excel); `resources/js/lib/pds-import.ts` merges a draft with saved data |
| `Profile/` | [[Profile]] |
| `Employee/` | leave, ID card |
| `Admin/` | employees, applicants (list and `Applicants/Show.tsx`), leave, ID requests, memos and announcements (list, post form, memo detail), removed announcements, reference data |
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
| Page body wrapper and header-button class | `components/page-body.tsx` (`PageBody`, `pageAction`) |
| Menu | `components/app-sidebar.tsx` (an item may list `activePrefixes` so it stays lit on several URLs; HR's **Recruitment** covers `/admin/recruitment`, `/admin/jobs`, `/admin/applicants`; applicants get only their own items, no Dashboard) |
| Notification drawer | `components/notification-drawer.tsx` |
| Chat messages and the box to answer in (employee page and HR inbox) | `components/chat/chat-thread.tsx` |
| Searchable dropdowns | `components/combobox.tsx`, `searchable-select.tsx` |
| Input that stops at a length limit | `components/limited-input.tsx` |
| Pagination links, status dot | `components/page-links.tsx`, `status-dot.tsx` |
| Sign-up steps (step bar, terms text, review row), used by both sign-up forms | `components/sign-up-steps.tsx` |
| Signature drawing, captcha, ID preview | `components/signature-pad-modal.tsx`, `captcha-field.tsx`, `arta-id-preview-modal.tsx` |
| Memos & announcements dashboard panel, file preview | `components/posts/post-panel.tsx`, `components/memo-file-preview.tsx` |
| Announcement file icon, leave calendar | `components/announcements/`, `components/leave/` |
| Recruitment tabs, bar list | `components/recruitment/` |
| Job text (About the role, duties, qualifications) | `components/jobs/job-text.tsx` |
| Job board (heading, search, filters, cards) and job details (facts + text), used by the applicant pages and the public ones | `components/jobs/job-board.tsx`, `components/jobs/job-detail.tsx` |
| Layout for pages with no login (green top bar with the agency name, Log in / Create account or Go to my account, footer) | `layouts/public-layout.tsx` (used by `pages/public/jobs/Index.tsx` and `Show.tsx`) |
| Applicant resume and letter slots, file preview window | `components/applicant/main-documents.tsx`, `file-preview-dialog.tsx` (an iframe with an "Open in a new tab" link) |

## Hooks and helpers
| File | For |
|---|---|
| `hooks/use-appearance.tsx` | light, dark, system (stored in `localStorage` and a cookie) |
| `hooks/use-reload-on.ts` | reload chosen props when a live event arrives |
| `hooks/use-chat-live.ts` | reload a chat page's props when a `chat:message` window event arrives (waits while the tab is hidden) |
| `hooks/use-chat-unread.ts` | chats waiting, for the Messages menu badge (server count plus live bumps) |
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
- Redesign spec: `docs/superpowers/specs/2026-12-01-dashboard-redesign-design.md`. Page pattern for every other screen: `docs/superpowers/specs/2026-12-17-consistent-pages-design.md`.
- **Page pattern (2026-12-17):** the page title, one line of explanation and the main button go to `AppLayout` (`title`, `subtitle`, `actions`), never an in-page `<h1>`. The body is `<PageBody>` from `components/page-body.tsx` (`flex w-full flex-col gap-4 p-3 md:p-5`; `narrow` for forms and reading pages). Header buttons are the shadcn `Button` with `pageAction` (`h-11 font-bold md:h-10`) and have words. Cards are `rounded-lg border border-gray-200 bg-white`; primary and secondary buttons are `rounded-md`. Pages that show a document (a memo, an announcement) keep its subject as an `<h2>` inside the article, because the top bar already holds the `<h1>`.
- Moved to the pattern: Employees, Leave management, My leave (+ the leave form and HR review), Applicants (list, detail), My Application, Memos and announcements (list, detail, HR detail, removed list), the reference-data tables, Holidays, Divisions & Sections, PDS, Profile, the four settings pages (settings card on a white panel), User management. Login hides the small seal on desktop (the wallpaper already shows it).
- Not moved: the other signed-out screens (`auth/*` including the new register page, `welcome`, `public/employee-id`), PDS and Profile modals and section forms (their inner radii are unchanged), the official PDF forms.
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

## Applicant components
`resources/js/components/applicant/form-field.tsx` (label + error + input style) and `past-employee-fields.tsx` (`PastEmployeeDetails`, `PastPositionsList`, `ChoiceLists`) are shared by the sign-up page and My Application. Types and labels: `resources/js/types/applicant.ts`. Division/unit/position boxes use `<datalist>` (ids `applicant-divisions`, `applicant-positions`, `applicant-units-N`); desired positions use `components/searchable-select.tsx`.
