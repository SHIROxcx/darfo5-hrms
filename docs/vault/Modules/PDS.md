---
tags: [module, pds, forms]
status: done
last_updated: 2026-12-17
related_files:
  - app/Http/Controllers/PdsController.php
  - app/Http/Controllers/PdsPdfController.php
  - app/Http/Controllers/PdsFileController.php
  - app/Http/Controllers/WesController.php
  - app/Http/Controllers/PdsImportController.php
  - app/Services/PdsExcelImportService.php
  - app/Support/XlsxReader.php
  - resources/js/lib/pds-import.ts
  - app/Http/Controllers/LocationController.php
  - app/Services/PdsPdfService.php
  - app/Services/ProfileSummaryPdfService.php
  - app/Http/Controllers/ProfileSummaryController.php
  - resources/views/profile-summary
  - app/Support/PdsRules.php
  - app/Support/PdsFiles.php
  - app/Support/PdsFormat.php
  - app/Support/PdsRowSplitter.php
  - app/Support/PdfBrowsershot.php
  - resources/js/pages/pds
  - resources/js/lib/pds-completion.ts
  - resources/js/lib/pds-formats.ts
  - resources/js/lib/pds-limits.ts
  - resources/js/lib/pds-salary.ts
  - resources/js/components/signature-pad-modal.tsx
  - resources/views/pds
---

# PDS (Personal Data Sheet)

The employee fills in **CS Form No. 212 (Revised 2026)** online, then prints it and the Work Experience Sheet (WES). Official blank form and filling guide: `Files/`. Never restyle the printed form.

## Who can do what
| Action | Superadmin / HR admin | Employee |
|---|---|---|
| Fill in and save | own only | own only |
| Print PDS or WES | anyone | own only |
| Open an uploaded file | anyone | own only |

Only the owner fills in the PDS. HR reads it through [[Profile]] and the PDF; HR changing the employee number on a profile also changes it here.

## Screen (`/pds`)
- Ten sections on a left rail; chips on phones. `/pds?section=references` opens one directly (used by [[ID-Creation]]).
- Header: % complete, **Work Experience Sheet**, **Generate PDS** (preview window with download; Esc closes).
- Each section has its own Save. Leaving with unsaved changes asks **Leave without saving / Stay & save**; closing the tab also warns.
- Eligibility, work, voluntary work and trainings use add/edit windows. Each add, edit or delete saves the whole list.
- Server errors show in plain words; network, size (413) and server errors each have their own message.

## Sections
The server rules are in `PdsController::saveSection`. "N/A" is the official way to say "does not apply".

| Section (`{section}`) | Rows | Server rules |
|---|---|---|
| I `personal` | one | see below |
| II `family` | one + ≤30 children | spouse, father, mother names ≤60, extension ≤10, spouse occupation ≤60, employer and business address ≤100. Child name ≤100, birth date not in the future. The screen asks for every box (or N/A) |
| III `education` | ≤15, required | level: Elementary, Secondary, Vocational, College, Graduate Studies. School and course ≤100, from/to and year ≤20, highest level ≤50, honors ≤60 |
| IV `eligibility` | ≤30 | name ≤255, rating ≤20, exam date, place ≤100, licence no. ≤30 required; validity optional |
| V `work_experience` | ≤60 | all optional on the server: position ≤255, department/office/location ≤100, supervisor ≤60, status ≤50, accomplishments and duties ≤2000, salary number, grade `NN` or `NN-S`. The screen requires dates, position, office, department, supervisor, location, status, accomplishments, duties |
| VI `trainings` | ≤100 | title ≤255, hours 1–9999, type (Managerial, Supervisory, Technical, Etc.), conducted by ≤100; dates optional. Rows with no title are dropped |
| VII `voluntary_work` | ≤40 | organization name and address ≤100, position ≤60, hours 0–9999 |
| VIII `other_info` | one | skills, distinctions, memberships: ≤50 items each, ≤100 per item |
| IX `questions` | one | items 34–40 yes/no, details ≤255, 35b date and status ≤50; all optional |
| X `references` | ≤3, required | name ≤60, address ≤150, contact (phone or email) ≤30; government ID type ≤50, number ≤30, date and place of issue ≤60, date accomplished ≤30; passport photo ≤4 MB, signature ≤2 MB |

### Personal information
- Required: surname, first name (≤100, letters only), sex, birth date (not in the future), birth place ≤60, civil status (Single, Married, Widowed, Separated, Other), mobile, citizenship, both addresses (house no., street, barangay, city, province), PAG-IBIG, PhilHealth, PhilSys, TIN.
- Optional: middle name, extension, height (0–3 m), weight (0–500 kg), blood type, subdivision, ZIP, telephone, email, UMID, agency employee no.
- The 2026 form has **no GSIS or SSS** boxes.
- Addresses pick province → city → barangay from the PH location lists (`/api/locations/...`); ZIP fills from the city. **Same as Residential Address** copies it.
- Names are saved to `users`; the agency employee no. is unique and copied to `employee_profiles`.

### Format checks (`PdsRules`, mirrored in `pds-formats.ts`)
| Box | Accepts |
|---|---|
| PhilSys | 16 digits |
| TIN | 9, 12 or 14 digits |
| PhilHealth, PAG-IBIG, UMID | 12 digits |
| Mobile | `09…`, `+639…` or `639…` + 9 digits |
| Telephone | at least 5 digits, optional "loc./ext" |
| Names | letters, spaces and . - ' , ( ) |

Dashes and spaces are fine in ID numbers. Tests fail if the PHP and TypeScript tables differ (limits too: `pds-limits.ts`). Boxes stop typing at the limit and never cut stored text.

## Import from Excel (2026-12-17)
**Import from Excel** (PDS page header) reads a filled **CS Form No. 212 (Revised 2026)** `.xlsx` and fills the sections as an **unsaved draft**. Only the 2026 form works (the sheet C1 must say "Revised 2026"); there is no PDF reading and no AI service.
- Flow: choose the file, the modal lists what was read and what could not be understood, **Start checking** loads it into the page. Each section with draft data shows an amber dot in the left list and a banner ("Read from your Excel file: not saved yet"). The person corrects the boxes and presses the section's normal **Save** (same server rules); Education, Family, Personal, Other, Questions and References have a Save button. Eligibility, Work, Trainings and Voluntary work have none, so the banner has **Save these N rows**. **Throw away what was read** drops a section's draft. A browser warning appears while a draft is open.
- **Nothing saved is replaced:** a list is taken only when the saved list is empty; a form fills only its empty boxes (`resources/js/lib/pds-import.ts`).
- Server: `POST /pds/import` (`PdsImportController`, 10 a minute, `.xlsx` up to 5 MB) returns JSON and writes nothing; the upload is not kept. `PdsExcelImportService` holds the cell map (sheets C1-C11; continuation sheets C5-C11 are read too) and `App\Support\XlsxReader` reads the zip and XML without a package (`ext-zip` is needed on the server).
- Tick boxes are linked cells holding TRUE/FALSE (for example Male `D16`, Female `E16`, Single `D17`; the 12 YES/NO pairs of sheet C4 are `H`/`J` cells). Dates: real Excel dates and `dd/mm/yyyy` text. Units are stripped ("1.55 M", "50 kg"); a 10-digit mobile without its zero gets it back; appointment status must be one of the list; the grade is read as `NN-S`.
- Province, city and barangay are matched to the Philippine lists and written in the list's spelling ("Butuan City (City)"); a name not in the list is kept as typed and reported.
- **Not read:** photo, signature, thumbmark, date accomplished, details of YES answers (the person types them; a note says so), name (it stays as on the account), extra spouses, and for work experience the supervisor, place, duties and accomplishments (not in the PDS file; a note says so). The form's one "name & address" box goes into the organization name (the part past 100 letters into the address).
- Checked against a copy of the official blank template filled with dummy data (the test fails if a mapped cell is not in the template) and in a browser. **Not yet checked against a real filled file from the office** (the sample received was a PDF).

## Saving
- One section per request, in one database transaction. On failure, newly uploaded files are removed; replaced files are removed only after success.
- Unknown section → 400.
- List sections are **deleted and re-inserted** each time, ordered by `sort_order` (education has none), so row ids change on every save.

## Files
- Certificates (eligibility, work, voluntary work, trainings): JPG, PNG or PDF, ≤5 MB, at `pds/{userId}/{section}/` on the **private** disk.
- Passport photo: cropped in the browser to 3.5 × 4.5 cm. Signature: upload an image or **draw** it (transparent PNG).
- Served only by `/pds/file?path=` (owner, admin, superadmin). A kept attachment path must already be on the person's own rows.
- The upload error message reports the server's real PHP upload limit.

## Completion %
10 sections, 10% each (`pds-completion.ts`): personal has a birth date; family has a father's surname; education complete; eligibility, work, voluntary work, trainings, references have at least one row; other info has a skill; questions has item 34a answered.

## Printing
**PDS** (`PdsPdfService`): A4, margins 11/11/8/11 mm, `PDS_{SURNAME}_{date}.pdf`. Pages 1–4 in `resources/views/pds/pdf/`; overflow goes to continuation sheets:

| Section | Rows on main page | Rows per extra sheet |
|---|---|---|
| Children | 13 | 20 |
| Education | one per level | 37 |
| Eligibility | 7 | 24 |
| Work experience | 24 | 33 |
| Trainings | 17 | 44 |
| Voluntary work | 9 | 29 |
| Other information | 7 | 31 |

Empty boxes print "N/A", dates `dd/mm/yyyy`, money `P21,877.00`.

**Profile summary** (2026-12-17, `ProfileSummaryPdfService`, `ProfileSummaryController`, `resources/views/profile-summary/pdf.blade.php`): a one-page A4 **Personal & Professional Profile** infographic, in the style of the owner's sample picture (green and blue boxes, photo, name bar, header and footer artwork drawn in SVG; the sample's own artwork is not used). It is a summary for a hiring panel or a file, **not CS Form 212**; the official PDS above is never restyled. Boxes: 1 Personal Information (name, age, sex, civil status, birth date and place, residential address, mobile, email), 2 Educational Background, 3 Civil Service Eligibility, 4 Work Experience, 5 Learning & Development / Trainings, 6 Other Information, 7 Reference Persons. The photo is the PDS passport photo, else the profile photo, else a grey silhouette. The headline bar shows position and division / section for an employee, and "Past DA employee" or "Applicant" with the present position for an applicant. Rules:
- Every box holds a fixed number of rows, newest first by start date (education in level order): education 5, eligibility 3, work 4, trainings 8, 4 items per Other-Information line, references 3. More rows print as "+ N more in the PDS" (work: "+ N earlier jobs in the PDS"), and long text is cut with "…", so the page is always one page. "N/A" is left out (shown as "—").
- The PDS keeps skills and hobbies in one list, so the box has one **Special Skills & Hobbies** line; **Academic Distinctions** are the education rows' honors; **Awards & Recognitions** are the PDS non-academic distinctions; **Association Membership** are the organization memberships.
- Same access as the PDS PDF: the owner, HR (`admin`) and superadmin. Applicants cannot open it themselves (the applicant lock); HR opens an applicant's from the applicant page.
- Printing: `PdfBrowsershot`, A4, no margins, background on; fonts Arial Narrow embedded; icons are Lucide (ISC) in `profile-summary/icons.blade.php`; made date in Asia/Manila.
- Where to open it: the PDS preview window's top bar (**Profile summary**, the owner), the HR employee profile's ⋮ menu (**Download Profile Summary**), HR's applicant page (**Documents for HR** → **Profile summary** → Preview).

**WES** (`WesController`, `resources/views/pds/wes.blade.php`): the employee ticks which work entries to include. 8.5 × 13 in, `Work_Experience_Sheet_{SURNAME}_{date}.pdf`.

Both need Chrome and Node on the server ([[Conventions]]).

## Tables
`pds_personal_info`, `pds_family_background`, `pds_children`, `pds_education`, `pds_eligibilities`, `pds_work_experience`, `pds_voluntary_work`, `pds_trainings`, `pds_other_info`, `pds_questions`, `pds_references`, `pds_government_id` ([[Database]]).

## Routes
| Method and path | Notes |
|---|---|
| GET `/pds`, `/pds/{userId}` | own only (403 otherwise) |
| POST `/pds/save/{section}` | always saves the signed-in user |
| POST `/pds/import` | reads an Excel file, returns a draft, saves nothing; 10 a minute |
| GET `/pds/file?path=` | owner or HR |
| GET `/pds/preview/{userToken?}`, `/pds/download/{userToken?}` | 20 a minute |
| GET `/pds/wes/preview/{userToken?}`, `/pds/wes/download/{userToken?}` | 20 a minute |
| GET `/profile-summary/preview/{userToken?}`, `/profile-summary/download/{userToken?}` | the one-page profile summary; owner, HR, superadmin; 20 a minute |
| GET `/profile-summary/html-preview/{userId?}` | layout preview, local environment only |
| GET `/pds/html-preview/{userId?}` | layout preview, local environment only |

`{userToken}` is `users.public_token`.

## Tests
`tests/Feature/Pds/` (23 files, incl. `PdsExcelImportTest.php` and `ProfileSummaryTest.php`), `tests/Unit/PdsFormatTest.php`, `tests/Unit/PdsRowSplitterTest.php`. List: [[Tests]].

## Open items
- Next screen in line for the redesign.
- `PdsController.php` is large (846 lines); its rules could move to one Form Request per section.
- Work experience and family are stricter on screen than on the server.
- A comment on `/pds/{userId}` says admins may view; the code allows the owner only.
- The agency employee no. can be changed by the employee here, and it also changes the HR record.
