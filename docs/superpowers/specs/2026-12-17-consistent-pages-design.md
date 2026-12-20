# One page pattern for every screen

Approved by Jomel on 2026-12-17 ("make it all the design as well consistent for every page and modules"), after he said the system "feels like its made by a freshmen".

## Why
Only the menu, the top bar and the two dashboards were redesigned (2026-12-01). The other screens kept their own looks: green or dark headings, a heading in the page or in the top bar, two different page paddings, hero blocks, icon-only actions, three kinds of buttons and status labels.

## What every signed-in page does
- **Top bar:** `AppLayout title subtitle actions`. The title, one line saying what the page is for, and the page's main action. No heading of its own in the page.
- **Body:** `PageBody` (`components/page-body.tsx`): the same padding and gap as the dashboards; `narrow` for forms and reading pages.
- **Blocks:** `Panel` (title bar with an optional count and action) for tables, lists and forms. Tables sit inside a Panel; a filter row is the first row inside it.
- **Actions:** buttons have words. Header actions use `Button` with `pageAction`; a destructive action is red and asks first. Exception: a repeated icon-only row action in a dense table (edit, remove) is allowed when it has `title` and `aria-label`.
- **Status:** one look, `StatusDot` (marker + words); colour means something (green done, gold waiting, red refused, grey neutral).
- **Empty, loading, error:** `PanelEmpty` and the same wording style.

## Not changed
The official PDF forms; what any screen does; routes; data.

## Order
Applicant screens and the PDS, then Employees, Leave, Memos, ID, Profile, Settings, Super Admin, Reference data, announcements, then the signed-out screens.

## Approaches considered
- Restyle each page by hand: the same drift again.
- **Shared pattern, then move every page onto it (chosen).**
- New colour scheme: not the problem; the theme is already consistent.

## Status (2026-12-17)
Built for the screens listed in `docs/vault/Frontend.md`. Left: the other signed-out screens, `StatusDot` for the Account and leave-status labels in tables, and a phone and dark-mode pass.
