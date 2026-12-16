---
tags: [module, id-card]
status: in progress
last_updated: 2026-12-08
related_files:
  - app/Services/IdCardService.php
  - app/Services/IdCardPdfService.php
  - app/Services/IdRequestService.php
  - app/Models/IdRequest.php
  - app/Http/Controllers/ArtaIdController.php
  - app/Http/Controllers/IdRequestController.php
  - app/Http/Controllers/Admin/IdRequestController.php
  - app/Http/Controllers/PublicEmployeeController.php
  - resources/views/id/arta-id.blade.php
  - resources/js/pages/Employee/IdCard/Index.tsx
  - resources/js/pages/Admin/IdRequests/Index.tsx
  - resources/js/pages/public/employee-id.tsx
  - resources/js/components/arta-id-preview-modal.tsx
  - config/app.php
---

# ID Creation

Print the ARTA ID, take print requests from employees, and let anyone check an ID by its QR code. Built and pushed 2026-12-07, **not deployed**.

## Who can do what
| Action | Superadmin | HR admin | Employee | Public |
|---|---|---|---|---|
| Preview own card, request an ID | route only | route only | yes | no |
| ID Requests list and status changes | **no** | yes | no | no |
| Preview, print, download any card | yes | yes | no | no |
| Check a card by QR | yes | yes | yes | yes |

## The card (`resources/views/id/arta-id.blade.php`)
- DA RFO 5 header, employee number, photo, name, position, office, QR, signature.
- Green accent for permanent employees, blue for others.
- Sheet 6.8 × 5.3 in with the same card twice, no margins.
- Long text shrinks to as low as 60% so it does not run under the QR.
- File name `DARFO5_{NAME}_{NUMBER}.pdf`.

| Printed | Source | Required to print |
|---|---|---|
| Employee number | employee profile, else PDS `agency_employee_no` | yes |
| Name | account first + last name only | |
| Position | employee profile (set by HR) | yes |
| Office | division and section **abbreviations**, e.g. "ORED - ICT Unit" | yes |
| Photo | profile photo (not the PDS photo) | yes |
| Signature | PDS section X | yes |

With something missing, the preview says what and the download returns 422.

## Employee: My ID (`/my-id`)
Check list of details (Ready or Missing, with a link to fix), card preview, request form, history (10 per page).
- Reason (required): My first ID, Replacement lost, Replacement damaged, Name or position changed, Other. Note up to 200 characters. Must tick "details are correct".
- One open request at a time. A returned request is re-sent as the same row.
- While HR has it, the fix links are hidden.

## HR: ID Requests (`/admin/id-requests`)
Tabs by status with counts, 15 per page, waiting ones oldest first. Buttons: **History**, **Check and print**, **Ready for pickup**, **Mark claimed**, **Send back** (note required, up to 500).

| From | May go to |
|---|---|
| `pending` | `ready`, `returned` |
| `ready` | `claimed`, `returned` |
| `returned` | `pending` (employee sends again) |
| `claimed` | end (a new request may be made) |

A change made on a stale page is refused ("This request has already moved on").

## HR: from a profile
The menu on `/profile/{token}` has **Generate ARTA ID**. It also requires the PDS to be 100% complete, checked **in the browser only**; ID Requests does not require that.

## Public check (`/employee/{employeeNumber}`)
- No sign-in; 30 requests per minute.
- Shows name, position, office, photo, employee number, Active or Inactive; else "ID Not Found".
- HR's employee number is searched first, then the PDS number.
- Employee numbers can be guessed one by one.

## QR address
`ID_QR_URL` (else `APP_URL`) + `/employee/{number}`. Printed cards cannot be changed, so set it first.

## Data ([[Database]])
`id_requests`: user_id (cascade), status, reason, employee_note, hr_note, handled_by, handled_at, requested_at.

## Routes
| Method and path | Who |
|---|---|
| GET `/my-id`, `/my-id/preview`; POST `/my-id` | signed in and verified (own data only) |
| GET `/admin/id-requests`; PUT `/admin/id-requests/{idRequest}` | role `admin` |
| GET `/admin/arta-id/preview/{userToken}`, `/download/{userToken}` | admin, superadmin |
| GET `/employee/{employeeNumber}` | public |

Notifications: [[Dashboard-and-Notifications]]. Flow: [[Workflows]].

## Tests
`tests/Feature/IdRequestTest.php`, `tests/Feature/ArtaIdTest.php`. List: [[Tests]].

## Open items
- Set `ID_QR_URL` on the server before printing real cards.
- Decide whether middle initial and Jr./III go on the card.
- Test print at 100% scale and scan the QR.
- Superadmin cannot open ID Requests but can print cards.
- The two print paths use different "ready" rules.
- A separate older ID system (darfo5-idms) has batch printing, CSV import, QR image download and emergency contacts. Scope of bringing it in is undecided.
