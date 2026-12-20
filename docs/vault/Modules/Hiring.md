---
tags: [module, in-progress, recruitment]
status: in progress
last_updated: 2026-12-18
related_files:
  - app/Services/RecruitmentStatsService.php
  - app/Http/Controllers/Admin/RecruitmentController.php
  - database/migrations/2026_12_17_000500_add_duties_to_job_postings_table.php
  - resources/js/pages/auth/register.tsx
  - resources/js/pages/auth/register
  - resources/js/pages/Admin/Recruitment
  - resources/js/components/recruitment
  - resources/js/components/jobs
  - tests/Feature/Admin/RecruitmentTest.php
  - app/Http/Controllers/Applicant/ApplicationController.php
  - app/Http/Controllers/Applicant/DocumentController.php
  - app/Http/Controllers/Admin/ApplicantController.php
  - app/Http/Controllers/Admin/JobPostingController.php
  - app/Http/Controllers/Applicant/JobController.php
  - app/Http/Controllers/PublicJobController.php
  - app/Http/Controllers/NewHireFileController.php
  - app/Support/NewHireRequirements.php
  - app/Notifications/HiredNotification.php
  - app/Models/NewHireFile.php
  - database/migrations/2026_12_18_000200_create_new_hire_files_table.php
  - resources/js/pages/Profile/sections/RequirementsSection.tsx
  - tests/Feature/NewHireRequirementsTest.php
  - resources/js/pages/public/jobs
  - resources/js/layouts/public-layout.tsx
  - tests/Feature/PublicJobsTest.php
  - app/Http/Requests/Admin/SaveJobPostingRequest.php
  - app/Http/Requests/Admin/HireApplicantRequest.php
  - resources/js/pages/Admin/Applicants/HireApplicantModal.tsx
  - tests/Feature/Admin/HireApplicantTest.php
  - app/Models/JobPosting.php
  - app/Models/JobApplication.php
  - database/migrations/2026_12_17_000300_create_job_postings_table.php
  - database/migrations/2026_12_17_000400_create_job_applications_table.php
  - resources/js/pages/Admin/Jobs
  - resources/js/pages/Applicant/Jobs
  - resources/js/types/job.ts
  - tests/Feature/Admin/JobPostingTest.php
  - app/Http/Middleware/RestrictApplicants.php
  - app/Actions/Fortify/CreateNewUser.php
  - app/Services/ApplicantApplicationService.php
  - app/Http/Requests/Applicant
  - app/Models/ApplicantProfile.php
  - app/Models/ApplicantPosition.php
  - app/Models/ApplicantDocument.php
  - database/migrations/2026_12_17_000000_create_applicant_profiles_table.php
  - database/migrations/2026_12_17_000100_create_applicant_positions_table.php
  - database/migrations/2026_12_17_000200_create_applicant_documents_table.php
  - docs/superpowers/specs/2026-12-17-applicant-application-and-pds-import-design.md
  - resources/js/pages/Applicant
  - resources/js/components/applicant
  - resources/js/pages/Admin/Applicants
  - resources/js/types/applicant.ts
  - tests/Feature/Applicant
  - docs/modules/_template.md
---

# Hiring

Recruitment of applicants. **Built so far (2026-12-17): applicant accounts, the past-employee survey, a My Application page with trainings and certificates, an HR detail page, and reading a PDS Excel file into the PDS page** ([[PDS]]). Context: a layoff, and the people let go re-apply through this system. Vacancies, applying to one, screening and hiring have no code.

## What exists
| Part | Where |
|---|---|
| Public sign-up | **One page, `/register`** (linked from the login page; the old `/apply` redirects to `/register?type=new`). Three cards: **New applicant**, **Past employee**, **Existing employee**. The first two show the applicant form in three steps (Terms & Conditions with the RA 10173 consent, names / email / mobile / password, then Review & Submit with the security code) and post to `/register` with `account_type=applicant` and `applicant_type`; the third shows the existing employee form (3 steps, HR approval, COS / JO / Permanent / Pakyaw) ([[Sign-in]]) |
| Past-employee survey | Shown on `/register` only when **Past employee** is chosen (same questions as the owner's Google Form "COS/JO Employee Reapplication Survey"): employment status (COS / JO / Permanent / Other), present division, unit and position, monthly rate, **month first hired** (shows "About N years"), **stay in my position / change / open to both**, up to **2 desired positions** (searchable list of `positions`; asked only when the person wants a different position; an "open to both" person may pick none) and the list of **positions held at DA** (position, division, unit, year from, year to; up to 30 rows; an empty end year means still there). Division, unit and past position are typed boxes with suggestions, so a typed value is accepted |
| Account | `users` row with role `applicant`, `is_approved = true`, **no** `employee_profiles` row, a `pds_personal_info` row, an `applicant_profiles` row, and (past employees) `applicant_positions` rows ([[Database]]). Email must still be verified with the code |
| One set of rules | `App\Services\ApplicantApplicationService` holds the rules, messages, saving and file handling for both sign-up (`CreateNewUser`) and My Application |
| Home | `/dashboard` sends an applicant to the **job board** (`/applicant/jobs`); there is no separate applicant dashboard and no Dashboard menu item for applicants. The board has a strip with links to My PDS and My Application |
| **My Application** | `/applicant/application` (applicant only; also in the sidebar and in settings). Opens on **Documents** (resume, letter of intent, trainings and certificates). The sign-up answers are a filled-in copy to correct, not new questions: a **past employee** has the tabs **Documents**, **My answers** and **Positions held at DA** (One Save for the last two); a **new applicant** has no tabs, only a line "You signed up as a new applicant. **Change**" that opens the "I am a" choice (with **Back to documents**). An account with no saved type opens on the answers, because it has to choose one. A past employee who switches to "New applicant" keeps their past answers (they are only hidden) |
| Documents | Same page, tab **Documents**: **Documents for HR** at the top, a **Resume** and a **Letter of intent**, one copy of each (PDF, JPG or PNG, 5 MB; a new upload replaces the old one and its file; the title is set automatically; neither counts toward the 15). Below it, trainings and certificates:  add a title, kind (training / certificate / other), issuer, date, hours and an optional file (PDF, JPG or PNG, 5 MB). 15 items at most. Files are on the private disk (`applicant/{userId}/`); the owner and HR can open them; deleting the item or the account deletes the file |
| PDS | the applicant fills their own [[PDS]]; the Agency Employee No. is optional for them. **Import from Excel** on the PDS page fills the sections from a filled CS Form 212 (Revised 2026) file |
| **Recruitment (HR)** | One menu item, **Recruitment**, with three tabs: **Overview** (`/admin/recruitment`), **Job postings** (`/admin/jobs`) and **Applicants** (`/admin/applicants`). Overview: tiles (open jobs, applicants and who confirmed their email, applications and the last 7 days, shortlisted), applications per job by status, and totals-only charts: who is applying (new / past), past employees' status (COS, JO, Permanent, Other), sex, age group, eligibility (ten most common, and how many listed none), positions applicants want. Age, sex and eligibility come from each person's PDS, so every split has a grey **Not filled in yet** bar and a line "X of Y applicants have filled in their PDS". Numbers are computed per request by `RecruitmentStatsService`; no names are in them |
| HR list | **Applicants** (`/admin/applicants`, HR only): search name or email, filter by type, a Type column, 25 a page, Verified/Unverified, **View application** (the detail page below) and **View profile** |
| HR detail | `/admin/applicants/{id}` (HR only; a **Message** button in the top bar opens their chat with HR, see [[Chat]]; the applicant has a **Messages** menu item): the applicant's type, answers, years at DA, positions held, trainings and certificates with file links, and a link to their PDS. **Documents for HR**: **Preview** of the PDS (the real form as a PDF, built on request, `/admin/applicants/{id}/pds`, 20 a minute), of the **Profile summary** (the one-page infographic, `/admin/applicants/{id}/summary`, 20 a minute, [[PDS]]), of the Resume and of the Letter of intent, in a window over the page with an "Open in a new tab" link; **Job applications** (job, date, status); trainings and certificates with a preview of each file. Still opens after a hire (a person with an `applicant_profiles` row), so the history stays readable; 404 for anyone who never signed up as an applicant |
| **Job openings (HR)** | `/admin/jobs` (HR only, menu **Job Openings**): **Post a job** (position with suggestions from `positions` that fills the salary grade, division, unit, salary grade, slots, optional closing date, **About the role**, **What you'll do** (one duty a line), **Who we're looking for**), **Edit**, **Close / Reopen**, **Delete** (only while nobody applied; otherwise close it). `/admin/jobs/{id}`: the posting and everyone who applied, with a status box per application (Received, Shortlisted, Not selected) and a link to the applicant's application |
| **Public job openings (no login)** | `/jobs` and `/jobs/{id}` (`PublicJobController`, pages `public/jobs/Index.tsx` and `Show.tsx`, layout `layouts/public-layout.tsx`): the same board (search, Division / Position / Unit filters, cards) and details page as the applicant's, for anyone, with a top bar (agency name, **Log in**, **Create account**; **Go to my account** when signed in). Only open jobs are listed; a closed job or one past its closing day is 404; only the advertisement fields are sent. **Log in to apply** (and a small "No account yet? Create one") opens `/jobs/{id}/apply`: a guest goes to the login page, and after signing in the login brings them back, which sends the applicant to `/applicant/jobs/{id}` where the **Apply for this job** button is (it does not apply by itself). A new person who creates an account lands on the job board after confirming their email, not on the job. The welcome page (`/`) has a **View job openings** button. The same board code serves both (`components/jobs/job-board.tsx`, `job-detail.tsx`) |
| **Closing day** | "Apply until" counts the closing day in Manila time (`Asia/Manila`), not the server's UTC clock: a job closing 31 Dec closes at midnight Manila (`JobPosting::scopeAcceptingApplications` and `isAcceptingApplications`) |
| **Job board (applicant)** | `/applicant/jobs` (menu **Job Openings**, the applicant's first page): a heading, a search box and **Division / Position / Unit** filters (picked from the open postings), and coloured cards: division, title, chips (unit, salary grade, slots), "Now hiring" / "Apply until <date>" / "Closed", "Hiring" or "Applied · <status>", and a **Details** button. The open postings (status open and not past the closing day) plus any closed one the person applied to |
| **Job details (applicant)** | `/applicant/jobs/{id}`: title, position, division, unit, salary grade, slots and closing day, then **About the role**, **What you'll do** and **Who we're looking for** (each line of the last two is a bullet; "Label: text" shows the label bold; a part left empty is hidden), and a floating **Apply for this job** button. One application per person per posting; after applying the bar shows "You applied: <status>" and **Withdraw** (only while Received). A closed job opens only for someone who applied; otherwise 404 |
| **Hire (HR)** | **Hire** button in the top bar of `/admin/applicants/{id}` (HR only, `POST /admin/applicants/{id}/hire`). The window asks for employment type (COS, JO, Pakyaw, Permanent), date hired, position, division, unit (optional), salary grade (optional) and Agency Employee No. (optional), and starts from the job they applied to (shortlisted first; a "fill from" list when they applied to several), or for a past employee with no job from their present place at DA. One step, all or nothing: the account loses the role `applicant` and gets `employee`, an `employee_profiles` row is made (active, place of assignment = the agency name the sign-up form uses), and the Agency Employee No. is copied to the PDS. Refused while the email is not confirmed ("same rule as approving an employee") and when the person is already an employee. After it, the applicant page says "Hired" and offers no second Hire; the person is in [[Employees]] and gone from the Applicants list |
| **Hired: email and requirements** | When HR presses **Hire**, after the change is saved, the person gets a **bell entry and an email** (`HiredNotification`, queued): "Congratulations, <first name>! HR has accepted you as <position> at DA Regional Field Office 5", that the account is now an employee account (same email and password), and, for a nonpermanent hire, that the profile lists the requirements; button **Open my profile**. No email when the hire is refused. A person hired into a **nonpermanent** post (JO, COS, Pakyaw) then has, on their profile (`/profile`, and HR's view `/profile/{id}`), a green **"You are hired as <position>"** banner with "N of M required files sent" and a **Requirements** tab (it opens on that tab for the owner until everything required is sent). The list is the agency form AFD-HRMS-043-3 for new hires (nonpermanent personnel) **without** the approved letter request, the approved memorandum and the three BIR forms (1901, Annex A-1, 1905), which HR provides: Medical (urinalysis, CBC, X-ray, drug test, certificate of medical fitness, COVID-19 vaccination card *optional*) and Documentary (TOR *optional*, signed PDS, Land Bank ATM card, SSS, PAG-IBIG, PhilHealth, TIN, NBI clearance). The owner **uploads one scan per item** (PDF, JPG or PNG, 5 MB; a new upload replaces the old file; **Remove** takes it back); HR opens the files (**View**) and sees "Not sent yet". Files are on the private disk (`new-hire/{userId}/`), served by `NewHireFileController` to the owner, admin and superadmin only. No HR "received / approved" step. A **permanent** hire has no list (that is a different form, not given). Who has the list is worked out, not stored: employee + has an `applicant_profiles` row + employment type not permanent (`NewHireRequirements::applies`); the list itself is in `app/Support/NewHireRequirements.php` |
| Lock | `RestrictApplicants`: an applicant can open only the pages listed in [[Roles-and-Permissions]]; every page that needs a login and is not on the list is 403 |

HR is not alerted when an applicant verifies their email (it would be one alert each). Applicants are not in [[Employees]] and not in the HR dashboard counts, because those lists ask for the role `employee`.

## Rules worth knowing
- Desired positions must exist in `positions` (checked on the server), at most 2, no repeats; a person who says "stay" keeps none. Years are 1950 to this year; the end year may not be before the start year.
- A new applicant sends none of the survey; any extra answers sent are ignored.
- The PDS Excel reader never saves: the person checks each section and saves it. See [[PDS]].

## Not built
- Job postings are a **first version** (2026-12-17): post, edit, close, apply, withdraw, HR moves each application along. Not built: notices (HR is not told when someone applies; the applicant is not told when the status changes), applying with a chosen document set, a note with the application, a cap on applications per person, one job posted for many divisions, the closing date reminder, and a printout or export of applicants per job. Only HR with the role `admin` may post (not superadmin), like the Applicants list.
- Screening, exam, interview, selection, appointment. **Hire** (2026-12-17) is the only step after applying: it does not mark the job application "Hired" (the three statuses stay as they were), does not count slots on the posting, is not logged (the new employee is emailed and given the requirements list, see above). Leave credits need no step: they appear when first needed, as for any employee ([[Leave]]). Not built: undoing a hire and hiring by superadmin (HR `admin` only). The role screen in [[Roles]] refuses to make an applicant an employee; Hire is the way.
- Clean-up of applicants who never verify their email; retention of unsuccessful applications.
- Approval of the consent text by HR or the data protection officer.
- HR cannot edit an applicant's answers (they can read them).
- The Recruitment overview has no date range or export, and counts everyone who is still an applicant (people already hired are left out). The PDS preview is the PDS as filled in; a resume in Word format is not accepted (PDF, JPG or PNG only), because a browser cannot preview it.
- The letter of intent is one per applicant, not one per job.
- The Google Form's later pages (sections 7-8) could not be read; the questions were taken from the owner's description.

## Questions still open
- Which stages after applying (screening, exam, interview, selection, appointment)? The three statuses are a placeholder.
- What must an applicant submit (PDS, WES, eligibility, transcripts)?
- Who screens and who decides; are there publication or posting-period rules to follow?
- How long are unsuccessful applications kept (data privacy)?
- After a hire: should the job application become "Hired", should the posting count its slots, and who tells the person? (Hire works without them.)

## Would reuse
[[PDS]] and WES, [[Reference-Data]] (divisions, units = `sections`, positions, salary grades, eligibilities), [[Documents]] for postings.

## Risk
Sign-up is now open to people outside the office. The server must be reachable from outside, with a real certificate (it has a self-signed one) and a working mail sender (every sign-up sends a code). Uploaded certificates and new-hire scans (up to 14 x 5 MB per hire) can fill the disk (1000 people x 15 files x 5 MB at worst) and are not in any scheduled backup. See [[Security]] and [[Operations]].
