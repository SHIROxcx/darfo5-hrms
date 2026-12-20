# Applicant application details + PDS Excel import — design

Date: 2026-12-17. Status: **built the same day** (survey on `/apply`, My Application, trainings/certificates, HR detail page, PDS Excel import); uncommitted and not deployed. What exists now is described in `docs/vault/Modules/Hiring.md` and `docs/vault/Modules/PDS.md`; this file keeps the original plan. The Excel reader is a small home-made one, not PhpSpreadsheet (see `docs/vault/Decisions.md`). Builds on the applicant accounts already in the working tree (role `applicant`, `/apply`, lock middleware, HR Applicants list).

## Why

Go-live is 2026-12-18. About 1000 people (mostly ex-COS/JO staff after a layoff) create accounts, then later apply to positions. HR needs more than a name and email: who is a past DA employee, what they held, what they want next, and proof (trainings, certificates). Today this is collected with a Google Form (COS/JO Employee Reapplication Survey). People should also not retype a PDS they already have in Excel.

## Goals

- Applicant says if they are a **new applicant** or a **past DA employee**.
- Past employees answer the survey questions inside the system.
- Everyone can list **trainings and certificates**, with an optional file.
- Applicant sees and edits all of it on one **My Application** page. HR sees it per applicant.
- Applicant can **upload their PDS Excel**; the system fills the PDS sections as a draft they check and save.

## Non-goals

- No AI or paid OCR service (no budget). No automatic matching of applicants to jobs (job posting is a later module).
- No import from scanned PDFs. No change to how official PDF forms look.
- No applicant-to-employee conversion (still open, separate task).

## Constraints

- Server-side role checks only count; the `RestrictApplicants` allow-list must get the new routes (and the test constants).
- Uploaded files are personal data: private disk, served after an access check (same pattern as `PdsFileController`).
- A human always confirms imported data before it counts: nothing imported is saved until the person presses Save on that section.
- Nothing from this plan changes the Friday build (no migration needed on Friday).

## Approaches considered

### PDS reading (no AI)

| Option | Trade-off | Decision |
|---|---|---|
| A. Read the official CS Form 212 **Excel** by fixed cell positions (phpoffice/phpspreadsheet) | Dependable when the file is the official template; breaks on other revisions or edited layouts | **Chosen** |
| B. Read text from **PDF** (pdftotext) | Layout-dependent, useless for scans, needs a program on the server | Later, best effort, only if A works and PDFs are common |
| C. AI / OCR service | Best coverage, costs money | Ruled out by the user |
| D. Type everything | Always works, slow for 1000 people | What remains for anything A misses |

### Where imported data lands

| Option | Trade-off | Decision |
|---|---|---|
| 1. Draft in the browser: sections show filled-in values marked "imported — please check"; nothing saved until Save per section | No wrong data reaches the database; a refresh loses the draft (re-upload) | **Recommended** |
| 2. Save straight to the PDS tables, flag "not checked yet" | Survives refresh; unchecked data sits in the database and could be printed | Not chosen |

## Design

### Applicant type
Chosen on `/apply` at sign-up (user answer 3: "so we can differentiate"), so HR can tell the two groups apart from the first day. Values: `new`, `past_employee`. Sign-up asks only the type; the past-employee questions come after login, in My Application, where the type can also be changed. Reading of the user's answer, to be confirmed: "yes" = add the type to `/apply` for Friday. Cost: one small migration (`applicant_profiles` with `user_id` + `applicant_type`) on the live server at Friday's deploy.

### Data (3 new tables, all keyed by `user_id`, cascade delete)
- `applicant_profiles` (one row per applicant): `applicant_type`; for past employees: `employment_status` (COS / JO / other), `present_position`, `monthly_rate` (optional), `first_hired_on` (month/year; years in DA are computed from it, not asked twice), `stay_preference` (`stay` / `change` / `open`).
- `applicant_positions` (repeatable rows, `sort_order`): `kind` (`past` / `desired`), `position`, `division`, `unit`, `year_from`, `year_to`. Past rows: no hard cap (the form's continuation pages). Desired rows: maximum 2, enforced on the server, picked from the Positions reference list.
- Division / unit / position (user answer 1): a Division is a main office of DA; each Division has its own Units; a Unit has positions. In the database, Units are the `sections` table (linked to `divisions` by `division_id`); `positions` is a flat list (title, salary grade) with **no link to a Unit**. So the pickers are Division, then Unit (filtered by the Division), then Position from the flat list. Past positions may be from before the current lists, so each of the three keeps a "not listed — type it" option; typed text is stored as text.
- `applicant_documents`: `title`, `type` (training / certificate / other), `issuer`, `issued_on`, `hours` (optional), file path, original name, mime, size. File on the private disk under `applicant/{userId}/`.

### My Application page (applicant)
`/applicant/application`, tabs: **Details** (type + past-employee questions) · **Past positions** (rows: position – division – unit – from–to) · **Trainings & certificates** (list + upload). Linked from the applicant home and the Settings menu (applicants have no Profile page). View and edit in one place; each tab saves on its own. Division and unit use the same lists as the employee sign-up.

Past-employee questions follow the Google Form: employment status, present position, rate, date first hired, past positions, stay in current position (yes / no, I want a different one / open to both). If "different" or "open": choose up to 2 desired positions.

### HR side
- Applicants list: add type and "wants to change" columns and a type filter. CSV export is a possible later add.
- New applicant detail page `/admin/applicants/{user}`: answers, positions, documents (download behind a role check), link to the existing PDS view. Admin (HR) only, same middleware as the list.

### Uploads
PDF / JPG / PNG, 5 MB each, up to 15 per applicant, real-type check, private disk. Worst case 1000 x 15 x 5 MB is far more than will happen, but disk space on the server must be checked first.

### PDS Excel import
1. `phpoffice/phpspreadsheet` added (new dependency, needs the `zip` extension — present on the dev PC, unchecked on the server).
2. A cell map for the official CS Form 212 **Revised 2026 only** (user answer 4: it is the only valid version; the template is in `Files/`): sheets C1–C4 plus continuation sheets (C5 L&D, C6 Work Exp, C7 Family, C8 Educ, C9 Elig, C10 Vol. Work, C11 Other Info). The reader first checks the form title / revision text; an unknown layout is refused with a clear message instead of guessing.
3. Upload on the PDS page ("Import from Excel"): `.xlsx` only (no macros), size limit, real-type check, parse in memory, **do not keep the file**.
4. The server returns, per section, the same shape the `/pds/save/{section}` endpoints already take, plus a list of fields it could not read.
5. The PDS page fills each section as an unsaved draft. Banner: "Imported from your file — please check every field." Fields not found are highlighted. The person saves each section with the existing Save button and the existing validation. Importing over a section they already typed asks first.
6. The Work Experience Sheet needs nothing extra: it prints from the saved Section V (Work Experience) rows the person ticks. Duties and accomplishments are not in the PDS file, so if the sheet needs them they stay manual.

## What a sample filled PDS (PDF, Revised 2026) showed
The user sent one filled PDS as a **PDF** (exported from the Excel form). No personal data is copied into this document. Findings for the reader:
- The PDF text comes out jumbled: labels and values are mixed with no reliable order. This confirms that reading PDFs by text is not dependable; Excel stays the path.
- Tick boxes appear as `TRUE` / `FALSE` text, so in the Excel file they are cells holding booleans: the reader must read booleans, not look for a tick mark.
- Some values carry their unit as text ("1.55 M", "50 kg"): the reader must strip the unit before filling the number fields.
- Dates are mixed: date of birth is text `dd/mm/yyyy`, learning-and-development dates show as `m/d/yyyy` (real Excel dates). The reader must accept both real dates and `dd/mm/yyyy` text.
- Page 1 to 4 headings match "CS FORM 212 (Revised 2026)": a usable version marker for the "wrong version" check.
- The sample has no Work Experience, Eligibility or Family rows, so those sections are **untested**. The Excel (.xlsx) file behind the PDF is still needed, ideally one with rows in every section.

## Phasing (rough sizes are guesses, not measured)

0. **Friday 2026-12-18:** go live with accounts as built **plus the type choice on `/apply`** and the type column on the HR Applicants list (~2 hours, 1 small migration). Needs a decision from the user on the go-live blockers (outside certificate, mail sender, database backup, deploy).
1. My Application — past-employee questions, past positions, HR detail page (~1 day, 1 more migration).
2. Trainings & certificates tab with uploads (~half a day).
3. PDS Excel import (~2–3 days; needs 2–3 dummy filled PDS Excel files).
4. Optional: PDF reading, CSV export.

## Risks

- Excel import only works on the official layout; people with an old revision or a scanned PDF still type by hand.
- Uploads from 1000 people need disk space and a backup plan on the server.
- Salary/rate and certificates are personal data: consent wording, HR-only access, no logging of file contents.
- Imported draft lives in the browser: refresh before saving loses it.

## Open questions

Answered by the user on 2026-12-17: Division -> Unit -> Position, not "program" (1); a different position -> choose up to 2 (2); type chosen at sign-up (3, reading to confirm); only the Revised 2026 PDS (4).

Still open:
1. Confirm the reading of answer 3 (type on `/apply` for Friday).
2. Dummy filled PDS Excel files (Revised 2026) to test the reader.
3. Server disk space and who backs up uploaded files.
4. Consent wording: use the Google Form's RA 10173 sentence on `/apply` instead of the placeholder.
5. Commit and push of the applicant-account work: wait for the user's yes.
