---
tags: [module, profile, settings]
status: in progress
last_updated: 2026-12-18
related_files:
  - app/Http/Controllers/UserProfileController.php
  - app/Http/Controllers/Admin/EmployeeController.php
  - app/Http/Controllers/Settings
  - resources/js/pages/Profile/Show.tsx
  - resources/js/pages/Profile/sections
  - resources/js/pages/settings
  - routes/settings.php
---

# Profile and account settings

## Profile page
`/profile` (own) or `/profile/{id}` (own, or admin/superadmin). HR also reaches it from [[Employees]].

| Tab | Shows | Edited by |
|---|---|---|
| About | names, sex, civil status, blood type, height, weight, birth date and place, mobile, email | the owner only |
| Agency | employee no., position, type, salary grade, agency, division, section, date hired, length in service | `manage employees` permission (admin, superadmin) |
| Education | college and graduate studies, read from [[PDS]] | in the PDS |
| Eligibility | eligibilities and licences, from the PDS | in the PDS |
| Service Record | permanent employees only ([[Service-Records]]) | HR |
| Requirements | only for a person hired from the applicants into a nonpermanent post: a "You are hired" banner and the checklist of scans to upload (PDF, JPG, PNG, 5 MB each); the owner uploads, HR only views ([[Hiring]]) | the owner (upload, replace, remove) |

- A donut shows PDS completion (`resources/js/lib/pds-completion.ts`).
- **Photo** (owner only): square crop saved as 600 × 600 JPG; server accepts images up to 2 MB; public disk `photos/`.
- HR menu on someone else's profile: **Download PDS**, **Download Profile Summary**, **Generate ARTA ID** ([[ID-Creation]]). The **Message** button beside it is a link to that employee's chat with HR ([[Chat]]); it shows only to admin/superadmin on an employee's profile (`canMessage`).

### Edit rules
- Personal: all fields required except middle name and suffix; same name and mobile formats as the PDS; height 0–3 m, weight 0–500 kg. Writes `users` and `pds_personal_info`.
- Agency: employee number unique (≤30) and copied to the PDS; employment type from the list; picking a position fills the salary grade. Position, division and section also accept typed text. **Agency** (`place_assign`) cannot be changed here.

## Account settings (`/settings`)
Opened from the account menu (Profile, Settings, light/dark, Log out).

| Page | What | Guard |
|---|---|---|
| `/settings/profile` | name, email (changing email un-verifies the account) | signed in |
| `/settings/password` | current + new password | verified; 6 per minute |
| `/settings/two-factor` | authenticator app, recovery codes ([[Sign-in]]) | verified; password re-entry |
| `/settings/appearance` | light, dark, system | verified |

`DELETE /settings/profile` still exists although its button is commented out: a signed-in user can delete their own account by sending the request with their password.

## Routes
| Method and path | Who |
|---|---|
| GET `/profile`, `/profile/{id}` | self, or admin/superadmin |
| POST `/profile/personal`, `/profile/photo` | self |
| POST `/profile/{id}/company` | `manage employees` |

## Tests
`tests/Feature/Settings/`, `tests/Feature/Pds/ProfilePersonalFormTest.php`. List: [[Tests]].

## Open items
- Seven routes point at methods that do not exist (`updatePersonalFor`, `storeDegree`, `updateDegree`, `storeGraduateStudy`, `updateGraduateStudy`, `storeEligibility`, `updateEligibility`). They would error if called; no screen calls them. Remove them.
- Remove or guard `DELETE /settings/profile`.
- `/settings/profile` **Name** saves `users.name`, which no screen displays (names come from first + last), so the change seems to do nothing.
- Its "resend the verification email" link sends nothing (the Laravel notification is switched off; codes are used).
- Own view and HR view build the data with two separate copies of `formatUser`; HR's shows the PDS employee number first, the owner's shows the HR record only.
- Saving Agency data for an account without an employee profile reports success and changes nothing.
