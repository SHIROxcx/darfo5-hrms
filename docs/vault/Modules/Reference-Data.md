---
tags: [module, hr, reference-data]
status: in progress
last_updated: 2026-12-18
related_files:
  - app/Http/Controllers/Admin/ReferenceData
  - app/Services/HolidayService.php
  - app/Http/Controllers/LocationController.php
  - resources/js/pages/Admin/ReferenceData
  - resources/js/hooks/usePhLocations.ts
  - database/seeders
---

# Reference Data

Lists used across the system. Menu name: **Settings**. Access: admin and superadmin only. The menu also holds **Chat Email Alerts** (a switch, not a list; see [[Chat]]).

| List | Table | Fields | Used by | Delete is refused when |
|---|---|---|---|---|
| Divisions | `divisions` | name (unique), abbreviation | employee records, [[ID-Creation]] | an employee profile has that division name |
| Sections | `sections` | name (unique within its division), abbreviation | same | **any** profile has that section name, in any division |
| Positions | `positions` | title (unique), salary grade 1–33 | employee records | a profile has that title |
| Eligibilities | `eligibilities` | title (unique), abbreviation | [[PDS]] | a PDS eligibility has that title |
| Bachelor's degrees | `bachelors_degrees` | degree (unique), abbreviation | PDS education (College) | a PDS course matches |
| Graduate programs | `graduate_programs` | program (unique), abbreviation | PDS education (Graduate Studies) | a PDS course matches |
| Holidays | `holidays`, `holiday_exceptions` | see below | [[Leave]] day counting | never |

## Names are copied, not linked
Employee records and PDS rows store the **text**, not an id.

| Rename | Are existing records updated? |
|---|---|
| Division, section | yes (`employee_profiles`) |
| Section moved to another division | yes; refused if the target already has that section name |
| Position, eligibility, degree, program | **no**; old text stays |

Deleting a division also deletes its sections.

## Screens
- Lookup lists share `resources/js/pages/Admin/ReferenceData/components/LookupCrudTable.tsx`: search, add, edit, delete.
- Divisions & Sections: divisions on the left, sections on the right; **Move to another Division** says how many employees will change.

## Holidays
- Type: **Regular** or **Special (non-working)**. Both are excluded from leave days.
- **Yearly** (month + day) or **One-off** (date).
- Per-year exception for a yearly holiday: move it, **Skip {year}**, or restore the default.
- **All years** edits or deletes the holiday itself.
- **Prefill standard holidays** adds 7 fixed ones (New Year, Araw ng Kagitingan, Labor Day, Independence Day, Bonifacio Day, Christmas, Rizal Day). Movable ones are added by hand each year.

## Philippine locations
`ph_provinces` → `ph_cities` → `ph_barangays`, seeded; no admin screen. Read by the PDS address fields:
`GET /api/locations/provinces`, `/cities/{provinceId}`, `/barangays/{cityId}`; also `GET /api/eligibilities`. Signed in and verified.

## Routes
`/admin/reference-data/{divisions|positions|eligibilities|bachelors-degrees|graduate-programs|holidays}` with index, store, update, destroy; plus `divisions/{division}/sections`, `sections/{section}` (+ `/move`), `holidays/prefill`, `holidays/{holiday}/exceptions[/{year}]`. See [[API]].

## Tests
No tests of its own.

## Open items
- **Bug (confirmed 2026-12-08):** saving a division, section, eligibility, degree or program with an empty **Abbreviation** gives a server error (500). The screen and validation allow empty, the database column does not.
- Eligibility abbreviation holds 30 characters, validation allows 50.
- Section delete check ignores the division, so it can block a delete wrongly.
- Renaming a position, eligibility, degree or program leaves old text on records, and the delete check then misses them.
