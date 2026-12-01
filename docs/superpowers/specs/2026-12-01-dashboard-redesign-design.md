# Dashboard redesign

Approved by Jomel on 2026-12-01 from the mockup `HRIS-dashboard-mockup-v2.html` ("it feel right now, can you implement that to the system").

## Why
The old screens looked designed by someone inexperienced: they showed decoration instead of what needs doing.

## Approaches considered
- Restyle only: fastest, but the content problem stays.
- **Work first (chosen):** each dashboard starts with what matters today, built from shared parts that later screens reuse.
- Design every screen first: most consistent, slowest to show anything.

## What gets built
- **Every page:** deep green menu, white top bar, neutral background (theme tokens in `resources/css/app.css`). The chat button that did nothing is removed.
- **HR dashboard:** summary boxes; accounts and leave waiting, oldest first; who is on leave today; announcements; counts by employment type, sex and age, including what is not recorded.
- **Employee dashboard:** leave balances; waiting requests; latest five requests; announcements; latest memos; links to the PDS and My Leave.

## Decisions made while building
- "Review account" opens Employee Management with that account's details; approval stays there.
- "Review leave" uses the existing admin link for that request (`LeaveRequest::adminUrl()`).
- Announcement edit and delete stay, inside the opened announcement.
- Leave balances are the system's numbers; starting balances are still an open HR question (`hr-policy-questions.md`).
- The Super Admin dashboard and the official PDF forms are not changed.
- No "Download my leave history" link: that button on My Leave does nothing today.
- Both dashboards reload their own figures when a live update arrives.

## Later
Menu pages one at a time: PDS first (data entry target), then employees, leave, memos.
