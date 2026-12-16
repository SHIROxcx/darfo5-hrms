---
tags: [database]
status: current
last_updated: 2026-12-09
related_files:
  - database/migrations
  - app/Models
  - database/seeders
---

# Database

MySQL (InnoDB is set in `config/database.php`; keep that line). Tests use SQLite in memory.
Columns below were read from the migrated development database on 2026-12-07. `?` = may be empty. Every table also has `created_at` and `updated_at` unless noted.

## Map
```mermaid
erDiagram
    users ||--o| employee_profiles : has
    users ||--o{ service_records : has
    users ||--o{ id_requests : files
    users ||--o{ leave_requests : files
    users ||--o{ leave_credits : has
    leave_types ||--o{ leave_requests : "type of"
    leave_types ||--o{ leave_credits : "balance of"
    holidays ||--o{ holiday_exceptions : "yearly change"
    users ||--o{ announcements : posts
    users ||--o{ memos : creates
    users ||--o{ record_events : "acted in"
    users ||--o| pds_personal_info : "PDS, 12 tables"
    divisions ||--o{ sections : has
    ph_provinces ||--o{ ph_cities : has
    ph_cities ||--o{ ph_barangays : has
```

## Accounts and employment

### `users`
| Column | Meaning |
|---|---|
| email | unique, the login |
| password | hashed |
| first_name?, middle_name?, last_name?, name_ext? | the name the system shows |
| name? | only changed by Settings → Profile; not displayed |
| photo? | profile photo, public disk |
| public_token? | unique; used in addresses instead of the id |
| is_approved | set by HR |
| access_revoked_at? | set when access is revoked |
| email_verified_at? | set by the emailed code or link |
| two_factor_secret?, two_factor_recovery_codes?, two_factor_confirmed_at? | authenticator app |
| remember_token? | |

No soft delete.

### `employee_profiles` (one per user: `user_id` unique, cascade)
| Column | Meaning |
|---|---|
| employee_number? | unique |
| employment_type? | `permanent`, `jo`, `cos`, `pakyaw`; free text column |
| position?, division?, section? | **names stored as text, not ids** |
| salary_grade? | text |
| place_assign? | agency |
| date_hired? | |
| is_active | false blocks sign-in |

Renames in [[Reference-Data]] are copied here by the controllers (divisions and sections only).

### `service_records` (cascade)
date_from, date_to?, designation, employment_status, salary (decimal), station_place_of_assignment, branch?, leave_without_pay?, separation_date?, separation_cause?, remarks? ([[Service-Records]])

### `id_requests` ([[ID-Creation]])
| Column | Meaning |
|---|---|
| user_id | cascade |
| status | `pending`, `ready`, `claimed`, `returned` |
| reason?, employee_note?, hr_note? | |
| handled_by? | → users, set null |
| handled_at?, requested_at? | |

### `email_verification_otps`
email, otp (**plain text**), expires_at, used_at?

## PDS ([[PDS]])
All have `user_id` → users (cascade).

### One row per employee (`user_id` unique)
| Table | Columns |
|---|---|
| `pds_personal_info` | date_of_birth, sex (`Male`,`Female`), birth_place, civil_status (`Single`,`Married`,`Widowed`,`Separated`,`Other`), mobile_number, telephone, email, citizenship, citizenship_type, citizenship_country, height, weight, blood_type, agency_employee_no, `res_*` and `perm_*` (house_no, street, subdivision, barangay, city, province, zipcode), umid_number, pagibig_number, philhealth_number, philsys_number, tin_number |
| `pds_family_background` | `spouse_*` (names, name_ext, occupation, employer, business_address, telephone), `father_*` (names, name_ext), `mother_*` (names) |
| `pds_other_info` | special_skills, non_academic_distinctions, organization_memberships (JSON lists) |
| `pds_questions` | q34_a, q34_b, q35_a, q35_b, q36, q37, q38_a, q38_b, q39, q40_a, q40_b, q40_c (yes/no), their `*_details`, q35_b_date, q35_b_status |
| `pds_government_id` | id_type, id_number, date_of_issuance, place_of_issuance (all text), passport_photo, signature (file paths), date_accomplished (text) |

### Many rows per employee
| Table | Columns | Order |
|---|---|---|
| `pds_children` | full_name, date_of_birth | sort_order |
| `pds_education` | level (`Elementary`,`Secondary`,`Vocational`,`College`,`Graduate Studies`), school_name, course, period_from, period_to, highest_level, year_graduated, honors_received | none |
| `pds_eligibilities` | career_service, rating, date_of_examination, place_of_examination, license_number, license_validity, attachment | sort_order |
| `pds_work_experience` | date_from, date_to, is_present, position_title, department, office, supervisor, location, monthly_salary, salary_grade, status_of_appointment, is_government_service, accomplishments, actual_duties, attachment | sort_order |
| `pds_voluntary_work` | organization_name, organization_address, date_from, date_to, number_of_hours, position, attachment | sort_order |
| `pds_trainings` | title, date_from, date_to, number_of_hours, type_of_ld, conducted_by, attachment | sort_order |
| `pds_references` | name, address, telephone | sort_order |

## Leave ([[Leave]])

### `leave_types`
name, code (unique), description?, default_credits, tracks_credits, charge_to_leave_type_id? (→ leave_types, set null), csc_form_order?, requires_approval (unused), is_active

### `leave_credits` (unique: user_id + leave_type_id + year)
total_credits, used_credits, pending_credits (decimals)

### `leave_requests` (soft delete)
| Group | Columns |
|---|---|
| Who and what | user_id, leave_type_id (cascade), form_type (`simple`, `csc6`), other_leave_type?, detail_type?, detail_text? |
| When | start_date, end_date, days_requested (decimal) |
| Filing | reason?, commutation_requested, attested_at?, applicant_snapshot? (JSON, items 1–5 frozen) |
| Decision | status (`pending`, `approved`, `denied`, `cancelled`), reviewed_by? (set null), reviewed_at?, remarks? |
| Form 6 section 7 | credits_as_of?, vl_total_earned?, vl_less_this?, vl_balance?, sl_total_earned?, sl_less_this?, sl_balance?, recommendation?, recommendation_reason?, approved_days_with_pay?, approved_days_without_pay?, approved_others?, disapproval_reason? |
| Files | final_pdf_path?, attachment_path? (unused) |

### `holidays` and `holiday_exceptions`
- `holidays`: name, type (`regular`, `special`), is_recurring, date? (one-off) or month? + day? (yearly)
- `holiday_exceptions`: holiday_id (cascade), year, observed_date? (empty = skipped); unique holiday + year

## Documents ([[Documents]])
| Table | Columns | Notes |
|---|---|---|
| `memos` | subject, memo_date, file_path?, file_name?, status (`draft`, `published`, `withdrawn`), publish_at? (UTC, scheduled time), published_at?, published_by?, withdrawn_reason?, created_by?, updated_by? | soft delete; user links set null |
| `announcements` | title, body?, date, tag, attachments? (JSON), auto_delete, delete_after?, publish_at? (UTC; set while it waits), created_by | soft delete; **created_by cascades** |
| `record_events` | subject_type, subject_id, user_id? (set null), action, details? (JSON), created_at only | append-only history |

## Reference data ([[Reference-Data]])
| Table | Columns |
|---|---|
| `divisions` | name, abbreviation |
| `sections` | division_id (cascade), name, abbreviation |
| `positions` | title, salary_grade |
| `eligibilities` | title, abbreviation (30 characters) |
| `bachelors_degrees` | degree, abbreviation |
| `graduate_programs` | program, abbreviation |
| `ph_provinces` | code (unique), name, region? |
| `ph_cities` | code (unique), province_id (cascade), name, zip_code?, is_city |
| `ph_barangays` | code (unique), city_id (cascade), name |

`abbreviation` **cannot be empty** in the database although the forms treat it as optional: leaving it blank gives a server error (confirmed 2026-12-08).

## Framework tables
| Table | Used for |
|---|---|
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | spatie roles ([[Roles-and-Permissions]]) |
| `notifications` | the bell: type, notifiable, data (JSON text), read_at |
| `sessions` | sign-in sessions |
| `password_reset_tokens` | reset links |
| `jobs`, `job_batches`, `failed_jobs` | queue |
| `cache`, `cache_locks`, `migrations` | |

## Deleting a user
Removes, by cascade: profile, PDS, service records, leave requests and credits, ID requests, and **announcements the user posted, archived ones included**. The `User` model deletes the PDS files folder. Memos and history rows stay, with the user link empty.
**To decide:** records retention before real data goes in.

## Seeding
`php artisan migrate:fresh --seed`: roles and permissions, default accounts, reference data, leave types, holidays, PH locations. It **erases the database**.

See [[Architecture]], [[API]].
