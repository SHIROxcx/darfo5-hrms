---
tags: [decisions]
status: current
last_updated: 2026-12-18
related_files:
  - docs/superpowers/specs
---

# Decisions

Newest first. Entries before the vault were taken from commits, design notes and code comments.

| Date | Decision | Why |
|---|---|---|
| 2026-12-18 | Sample applicants are a seeder in the repo (`ApplicantDemoSeeder`) with one sample password, never run in production, and kept out of the live server | the owner wanted 5 new and 5 reapplying accounts with full PDS and documents to show HR; a seeder can be run again and removed with the data, as `PresentationDemoSeeder` already is. Rejected: a throwaway script (not repeatable), real-looking personal data (all names, numbers and documents are made up) |
| 2026-12-18 | The new-hire requirements list is for nonpermanent hires only, leaves out the HR-provided items (approved letter request, approved memorandum, BIR forms 1901, Annex A-1 and 1905), has the vaccination card and TOR as optional, takes one scan per item, and has no HR approve step; who has it is worked out (employee + applicant record + not permanent), not stored | the owner's list came from the form for nonpermanent personnel and asked to leave those items out; an approve step was not asked for and can be added; working it out avoids a new column and flag to keep in step with the Hire button. Rejected: showing the list to existing employees (they were not hired through the system), emailing HR on each upload (floods) |
| 2026-12-18 | The job openings are public at `/jobs` (open jobs only, 404 for closed); Apply goes through the login and lands on the applicant's job page, it does not apply by itself; the welcome page links to it | the owner wants outsiders to see and read the jobs without an account first; applying by itself right after login would send an application before the person filled in the PDS and documents. Rejected: making `/` the job page (the welcome page is also how staff reach the login); showing closed jobs by link (a posting closed by mistake would stay public) |
| 2026-12-18 | My Application opens on Documents; the sign-up answers stay editable under "My answers" and a new applicant has no tabs, only a "Change" link | the owner noticed the Details tab repeated what was answered at sign-up; removing it would leave no way to fix a typo or switch from new applicant to past employee |
| 2026-12-18 | Applicants get the same chat with HR as employees, and either side may write first; the chat is kept when they are hired | the owner asked for it (chose "both can write first" over "HR writes first"); the chat hangs on the user id, so the hire needs no copy; risk noted: a flood of chats from 1000+ applicants, braked only by 30 messages a minute |
| 2026-12-18 | The chat email switch lives under the HR Settings menu (own page, `/admin/settings/chat`), not on the Messages page | the owner asked for it in Settings; it is a system setting, not part of reading chats |
| 2026-12-18 | Chat email is one digest-style email per unread run, sent by a 5-minute scheduled command 10 minutes after the HR message, not one email per message; HR's switch is one global switch stored in a new `app_settings` table, off by default; employees' messages to HR are not emailed | the owner asked for "you have 3 unread messages"; a per-message email would flood inboxes and the mail sender's daily limit (about 500 on the temporary Gmail account) is already below the sign-up volume; a switch HR can flip needs storage that `.env` and the cache (cleared at deploy) cannot give; HR already gets the bell and menu badge, and the skill rule is not to email admins for every submission |
| 2026-12-18 | HR's chat search lists every employee without a chat, with an amber note when they cannot sign in yet, instead of hiding them | hiding a person made the search look broken; HR may want to leave a message for someone waiting for approval, who sees it once approved |
| 2026-12-18 | HR's chat search lists employees with no chat yet (so HR can start one without opening the profile) and shows matching applicants greyed out, not as chats | the owner asked for it; an applicant has no chat, but hiding them would look like the search is broken |
| 2026-12-18 | Chat: one shared HR thread per employee (not one thread per HR staff member); HR to employee only; text only; no channel of its own (`chat-message` rides `user.{id}` and `admin.notifications`) | whoever on the HR team is free can answer, and the employee has one place to look; employees and applicants must not message each other; the existing private channels already check who may listen, so no new rule can be forgotten |
| 2026-12-18 | Chat unread is kept as message ids (`*_read_id` against the other side's last message id), not times | two things in the same second (a send and a read) could otherwise leave a message wrongly marked read |
| 2026-12-18 | The live push for a chat message never carries the text; open pages reload their messages from the server | the server checks who may read; nothing readable sits in the live server's traffic |
| 2026-12-18 | One bell entry per unread run (only when the other side had nothing unread), and no second entry for an HR account that still has an unread one for that chat | a long back-and-forth would otherwise fill the bell |
| 2026-12-18 | Opening a chat page marks it read, but a pre-loaded page (`Purpose: prefetch`) does not, and the Messages menu link does not pre-load | the menu link pre-loads on hover; hovering must not read a person's messages |
| 2026-12-18 | A message is saved even if the live server is down (the broadcast error is reported, not thrown) | the chat must not lose a message because Reverb is stopped |
| 2026-12-17 | Memo and announcement bell rows and emails skip role `applicant` (the live `memos` channel already refused them) | applicants cannot open `/memos` or announcement pages (`RestrictApplicants` 403), so those notices were dead links |
| 2026-12-17 | The notification drawer tabs are equal width; the Pending tab and the new-registration badge/toast are shown only to role `admin` | the server fills and counts pending accounts only for HR admins, and superadmins cannot approve them; cramped left-aligned tabs were hard to read |
| 2026-12-17 | The profile summary is a separate one-page PDF (own service, view and controller), built from the same PDS tables as the PDS PDF, with fixed row limits and "+ N more" instead of extra pages; the official CS Form 212 PDF is untouched | the owner asked for an infographic summary like a sample picture; a summary must stay one page, and the official form must never be restyled. Skills and hobbies are one PDS list, so the sample's separate Hobbies row is merged into one line |
| 2026-12-17 | All three sign-up cards use the same three steps (Terms, form, Review & Submit) from one shared file; the form stays mounted so Previous keeps typing; the password match is checked on **Review** | the owner saw Existing employee had terms and a review and the applicant cards did not; one flow for everyone, and a mistyped password must not cost a new security code on the last step. The consent paragraph for applicants is the owner's own form wording, pending HR / data-protection-officer approval |
| 2026-12-17 | Sign-up ceiling per IP raised from 300 to 2000 an hour (`ThrottleAuthForms`); the 5 an hour per email stays | a load check showed the 301st try from one address was refused, and a thousand people will share the office connection on go-live day; the per-email limit still stops one person flooding |
| 2026-12-17 | `RecruitmentStatsService` reads plain rows for sex and birth date and works the age out from the date text | building a model with a date cast per applicant took over a second at 1,500 people; the numbers are the same |
| 2026-12-17 | HR's Employees list sends only the columns the screen shows (a fixed `select` on users and on `employee_profiles`); `tests/Feature/Admin/EmployeeListTest.php` pins the list | the full rows made the page 1.09 MB at 1,000 employees; adding a column to the screen now means adding it to the list too |
| 2026-12-17 | Applicants do not join the live `memos` channel (`app-sidebar-header.tsx`) | the server refuses applicants on that channel, so every page gave a 403 in the console; they get no memos anyway |
| 2026-12-17 | The sign-up e-mail code is still sent while the person waits (`OtpMail` not queued) | a failed send must not leave a saved code; risk accepted for go-live (a burst of sign-ups holds PHP workers on mail), revisit if sign-up feels slow |
| 2026-12-17 | Hiring swaps the role (`applicant` out, `employee` in) and makes the `employee_profiles` row in one locked transaction, from HR's Hire window; the applicant's data is not copied anywhere because every table is keyed by `user_id`. The superadmin role screen refuses applicants | an employee without an employee record would break the Employees list, leave and ID; one step cannot leave a half-converted account. HR only, like the Applicants list |
| 2026-12-17 | A person hired from the applicants keeps their `applicant_profiles` row, and HR's applicant page opens for anyone with that row | the application history stays readable after the role changes; the Applicants list still shows only current applicants |
| 2026-12-17 | Page title, one line and the main button live in the top bar (`AppLayout` props); the body is `PageBody`; cards `rounded-lg`, buttons `rounded-md`; a repeated icon-only row action in a dense table is allowed with `title` and `aria-label` | one pattern for every screen, so a new page cannot look different; the PDF forms and all logic stay as they are ([[Frontend]]) |
| 2026-12-17 | One `/register` page with three cards (New applicant / Past employee / Existing employee) instead of `/apply` plus `/register` | the owner asked for one place to sign up; the two forms and the server code behind them stay as they were (`CreateNewUser` unchanged), only the page in front is joined. `/apply` redirects so printed or shared links still work |
| 2026-12-17 | An applicant has no home page: `/dashboard` redirects to the job board | the first thing an applicant needs is the openings (owner's wish); one less screen to keep |
| 2026-12-17 | HR's **Recruitment** is three tabs (Overview, Job postings, Applicants) under one menu item, not one merged page | merges the menu and the idea without rewriting two finished pages; the sidebar item stays lit through `activePrefixes` |
| 2026-12-17 | The overview statistics are totals computed on request, with a "Not filled in yet" bucket, and carry no names | age, sex and eligibility come from the PDS, which many applicants have not filled in yet; hiding them would make the charts look complete when they are not. No caching: a few hundred to a few thousand rows |
| 2026-12-17 | Resume and letter of intent are single-copy documents in `applicant_documents` (type `resume` / `letter_of_intent`), one per applicant, not per job | no new table or migration; HR opens them through the same private-disk route as certificates. A per-job letter can come later |
| 2026-12-17 | HR previews files in a window over the page (an iframe, with "Open in a new tab"), and the PDS preview builds the PDF on request | the owner wants HR to read the PDS, resume and letter without leaving the page; building the PDS is slow (Browsershot), so it is throttled to 20 a minute |
| 2026-12-17 | Job postings are minimal: one table of openings, one of applications (open/closed; received/shortlisted/not selected). Position, division and unit are text; HR role `admin` only; an application sends the applicant's existing profile, PDS and certificates, nothing extra | the owner wanted to show that HR can post and someone can apply; the real stages (screening, exam, interview) are not decided ([[Hiring]]) |
| 2026-12-17 | A posting with applications cannot be deleted, only closed | the application records of real people must not disappear by a mistaken click |
| 2026-12-17 | Applicants are accounts in `users` with role `applicant`, approved at sign-up and fenced by an allow-list middleware (`RestrictApplicants`) | the PDS and every table are keyed by `user_id`; an allow-list keeps a page added later closed to them |
| 2026-12-17 | The applicant lock runs before route-model binding | otherwise a closed page answers 404 for a missing record and 403 for an existing one, which shows an applicant which memo ids exist |
| 2026-12-17 | Applicant sign-up posts to Fortify's `/register` with `account_type=applicant` | keeps the security code, limits and email-code flow in one place |
| 2026-12-17 | The new/past-employee choice is asked on `/apply` and stored in its own table `applicant_profiles`, not on `users` | HR can tell the groups apart from day one (owner's wish); the table is where the later past-employee answers go, so `users` stays untouched |
| 2026-12-17 | PDS import reads only the Revised 2026 Excel, shows the result as an unsaved draft, never saves by itself and never replaces saved data (empty boxes and empty lists only); no AI/OCR service; PDF reading is not planned | no budget for an AI service; a person must check every imported value; PDF text order is unreliable; saving over a list would also delete its uploaded attachments |
| 2026-12-17 | First go-live is accounts, the survey, My Application and the PDS import; job postings and applying wait; the applicant home says postings are coming | agreed with the owner; the survey was added the same day |
| 2026-12-17 | The Excel reader is `App\Support\XlsxReader` (zip + XML, about 200 lines), not `phpoffice/phpspreadsheet` | the package needs `ext-gd`, and the live server's extensions are unknown: a missing extension would stop `composer install` and block the whole deploy; the home-made reader fails only the import button |
| 2026-12-17 | One shared service, `ApplicantApplicationService`, holds the survey rules for sign-up and My Application | the two screens must accept exactly the same answers |
| 2026-12-17 | Division, unit and past position are typed boxes with suggestions (`<datalist>`), not strict lists; desired positions must exist in `positions` | `positions` has no link to a unit, and people typed their old titles freely; wanted positions are what HR will match against |
| 2026-12-17 | A past employee who switches to "New applicant" keeps their past answers (hidden, not deleted) | switching back should not lose a long list of positions |
| 2026-12-17 | `RestrictApplicants` guards only routes that need a login | the lock closed public pages (`/login`, `/apply`) for a signed-in applicant, who then saw "Forbidden"; found in a browser check |
| 2026-12-17 | The three applicant migrations were edited before they ever ran anywhere, instead of adding "add column" migrations | nothing was deployed or shared, so one clean `create` per table is easier to deploy |
| 2026-12-17 | Imported province, city and barangay are rewritten to the Philippine lists' spelling ("Butuan City (City)") | the PDS page selects the saved address by exact name; typed text would leave the boxes empty |
| 2026-12-16 | Effects that load data or copy saved values into form state keep their pattern, marked `eslint-disable ... -- reason`, instead of being rewritten | there is no browser test suite and these effects drive PDS data entry; a blind rewrite risks lost input |
| 2026-12-16 | Lines a parity test reads as one line carry `// prettier-ignore` | the tests read the TypeScript source, so wrapping them would fail the tests |
| 2026-12-16 | `AppLogoIcon` takes no props | its `className` was never applied; forwarding it would recolour one outline path |
| 2026-12-09 | Memos and announcements keep their own tables; one read-only joined query feeds the lists and panels | no data moved, each keeps its rules |
| 2026-12-09 | Publish times are typed in Manila time, stored in UTC, published by a command every minute | works without a queue delay and survives restarts |
| 2026-12-09 | **Save draft** shows only beside **Now** | saving can never cancel a schedule by surprise |
| 2026-12-08 | Module and core notes may be detailed; only [[00-Index]] must stay short | the owner asked for as much detail as possible |
| 2026-12-07 | `docs/vault` is the working context for the project | stop re-scanning the code each session |
| 2026-12-07 | QR address on IDs is its own setting, `ID_QR_URL` | `APP_URL` is internal; a printed card cannot be corrected |
| 2026-12-01 | Dashboards redesigned "work first": panels, tiles, charts | the owner found the old screens inexperienced |
| 2026-11-27 | reCAPTCHA added as an option, picture code stays default | server may have no internet |
| 2026-11-26 | Limit sign-up and reset mainly by email, not IP | the office may share one IP |
| 2026-11-26 | Admin 2FA behind one switch, `REQUIRE_ADMIN_2FA` | easy to remove later |
| 2026-11-25 | MySQL tables forced to InnoDB in `config/database.php` | some servers default to MyISAM and migrations fail |
| 2026-11-25 | Theme redefines Tailwind green and gray scales | accessible colours without editing every screen |
| 2026-11-24 | Memos and announcements are file upload only; signatories removed | least work for HR |
| 2026-11-23 | Self-hosted picture captcha | no dependency on an outside service |
| 2026-11-23 | Deploy is a manual button, not automatic | office production server |
| 2026-11-21 | Announcements soft delete; shared append-only `record_events` | keep a history that cannot be edited |
| 2026-11-20 | PDS files moved to the private disk | personal data must not be reachable by URL |

## Standing choices seen in the code (date not recorded)
| Choice | Why | Note |
|---|---|---|
| Leave bell notifications are not queued | the row must exist before the live push arrives | [[Leave]] |
| CSC Form 6 freezes items 1–5 at filing and saves the PDF at decision | the printed record must not change later | [[Leave]] |
| A published memo cannot be edited, only withdrawn | readers already saw it | [[Documents]] |
| No ZIP code format check in the PDS | the box is read-only, so a check could lock someone out | [[PDS]] |
| The DA logo is attached inside emails | the server address is internal | [[Dashboard-and-Notifications]] |
| A failed deploy stays in maintenance mode | users never see a half-deployed build | [[Operations]] |
| Division, section and position are stored as text | (reason not recorded) | [[Reference-Data]] |
| The closing day of a job posting is counted in Manila time | the app clock is UTC, so a job closing 31 Dec stayed open until 08:00 Manila on 1 Jan | [[Hiring]] |
| Chat send: 10 a minute and 200 a day per person, the day limit on its own counter (`chat-day`) | applicant accounts are open to anyone; a third value on `throttle` keeps the counters from sharing one key | [[Chat]] |
| The sign-up code email is still sent during the request, not queued | a mail failure shows an error at once; queued, the person would wait for a code that never comes. The sender's daily limit is the real fix | [[Sign-in]] |

See [[Changelog]].
