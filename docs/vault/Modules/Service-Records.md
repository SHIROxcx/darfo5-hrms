---
tags: [module, hr, service-records]
status: done
last_updated: 2026-12-08
related_files:
  - app/Http/Controllers/Admin/ServiceRecordController.php
  - app/Http/Controllers/Admin/ServiceRecordImportController.php
  - app/Http/Controllers/Admin/ServiceRecordBulkPdfController.php
  - app/Http/Controllers/ServiceRecordPdfController.php
  - app/Actions/ServiceRecords/ImportServiceRecords.php
  - app/Services/ServiceRecordPdfService.php
  - resources/views/service-records/pdf.blade.php
  - resources/js/pages/Profile/sections/ServiceRecordSection.tsx
  - resources/js/pages/Admin/Employees/ServiceRecordImportModal.tsx
---

# Service Records

HR keeps each employee's appointment history and prints the Service Record (form **AFD-HRMS-012-0**). Table `service_records`, one row per entry.

## Who can do what
| Action | Superadmin | HR admin | Employee |
|---|---|---|---|
| Add, edit, delete | yes | yes | no |
| CSV import, bulk PDF | route yes (screen is admin's) | yes | no |
| Preview and download PDF | any | any | own only |

## Fields
| Column | Required | Notes |
|---|---|---|
| date_from | yes | |
| date_to | no | empty shows as "Present" |
| designation | yes | |
| employment_status | yes | free text |
| salary | yes | number, 0 or more |
| station_place_of_assignment | yes | |
| branch, leave_without_pay, separation_date, separation_cause, remarks | no | |

Entries are shown oldest first. Dates are converted to `Y-m-d` before saving.

## CSV import (preview, then commit)
1. **Download CSV template**. All 12 columns above plus `employee_number` must be in the header.
2. **Preview** (CSV, ≤10 MB): counts New rows, Additional rows, Not found, Invalid, with row numbers and reasons. Nothing is saved.
3. **Import Now** / **Add to Existing Records**: saved in one transaction. The preview expires after 15 minutes.

Rows match on `employee_profiles.employee_number`. Importing **always appends**; the same file twice makes duplicates.

## PDF
A4, margins 11/11/8/11 mm, `Service_Record_{SURNAME}_{userId}.pdf`. Bulk: up to **20** employees in one ZIP (about 3–5 seconds each).

## Used by
The latest salary here is printed on the [[Leave]] application (CSC Form 6).

## Routes
| Method and path | Who |
|---|---|
| POST `/admin/employees/{user}/service-records`; PUT, DELETE `/admin/service-records/{serviceRecord}` | admin, superadmin |
| GET `/admin/service-records/import/template`; POST `…/import/preview`, `…/import/commit` | admin, superadmin |
| POST `/admin/service-records/pdf/bulk` | admin, superadmin |
| GET `/service-records/pdf/preview/{userToken?}`, `/download/{userToken?}` | self, or admin/superadmin; 20 a minute |

Local layout preview: `/service-records/html-preview/{userId?}` (local environment only).

## Tests
No tests of its own (preview access is in `tests/Feature/LocalPreviewAccessTest.php`).

## Open items
- No automated tests for entry, import or PDF.
- `date_to` earlier than `date_from` is accepted.
- No warning for overlapping periods or repeated rows.
- The screen shows the tab for permanent employees only; the server accepts entries for anyone.
