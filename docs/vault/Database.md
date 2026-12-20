---
tags: [database]
status: current
last_updated: 2026-12-18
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
    users ||--o| applicant_profiles : "has (applicants)"
    users ||--o{ applicant_positions : "lists (applicants)"
    users ||--o{ applicant_documents : "uploads (applicants)"
    users ||--o{ job_applications : "applies (applicants)"
    job_postings ||--o{ job_applications : receives
    users ||--o{ service_records : has
    users ||--o{ id_requests : files
    users ||--o| chat_threads : "chats with HR"
    chat_threads ||--o{ chat_messages : holds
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

### `applicant_profiles` (one per applicant: `user_id` unique, cascade) ([[Hiring]])
| Column | Meaning |
|---|---|
| applicant_type | `new` (never worked at DA) or `past_employee` (former COS/JO/other); indexed. Constants in `App\Models\ApplicantProfile` |
| employment_status? | past employees: COS, JO or Other |
| present_division?, present_unit?, present_position? | typed text (suggestions come from `divisions`, `sections`, `positions`) |
| monthly_rate? | decimal(10,2) |
| first_hired_on? | date, always the 1st (the form asks for a month) |
| stay_preference? | `stay`, `change` or `open` |

### `applicant_positions` (`user_id` cascade; index `user_id, kind`)
| Column | Meaning |
|---|---|
| kind | `past` (positions held at DA) or `desired` (up to 2 wanted) |
| position, division?, unit? | text; a desired position must exist in `positions` |
| year_from?, year_to? | small integers; empty `year_to` = still there |
| sort_order | row order |

### `applicant_documents` (`user_id` cascade)
| Column | Meaning |
|---|---|
| title, type | `training`, `certificate` or `other`; also `resume` and `letter_of_intent` (one row each per applicant, file required; a new upload replaces the old row and file; no migration, the column is a 20-character string) |
| issuer?, issued_on?, hours? | |
| file_path?, original_name?, size? | private disk `applicant/{userId}/...` (PDF, JPG, PNG, 5 MB); removed with the row or the account |

### `new_hire_files` (`user_id` cascade)
| Column | Meaning |
|---|---|
| requirement | a key of `App\Support\NewHireRequirements::ITEMS` (`urinalysis`, `cbc`, `xray`, `drug_test`, `medical_certificate`, `vaccination_card`, `tor`, `pds`, `atm`, `sss`, `pagibig`, `philhealth`, `tin`, `nbi`); unique with `user_id`, so one file per requirement |
| file_path, original_name?, size? | private disk `new-hire/{userId}/...` (PDF, JPG, PNG, 5 MB); replaced on a new upload, removed with the row or the account |

Migration `2026_12_18_000200_create_new_hire_files_table.php`: **not yet run on the development database**, not on the live server.

Migrations `2026_12_17_000000_create_applicant_profiles_table.php`, `..._000100_create_applicant_positions_table.php`, `..._000200_create_applicant_documents_table.php`: run on the development database 2026-12-17, **not yet on the live server**. An applicant with no `applicant_profiles` row shows "-" in the HR list.

### `job_postings` (index `status, closes_on`)
| Column | Meaning |
|---|---|
| title | the position, as text |
| division?, unit? | text |
| salary_grade? | 1 to 33 |
| slots | how many people are wanted (1 to 999) |
| description?, duties?, qualifications? | text, up to 5000 characters each. Shown to applicants as **About the role**, **What you'll do** (one duty a line) and **Who we're looking for** (one line each) |
| closes_on? | last day applications are taken; empty = until HR closes it |
| status | `open` or `closed` |
| created_by? | HR user; set null if that account is deleted |

### `job_applications` (`job_posting_id` and `user_id` both cascade; unique `job_posting_id, user_id`)
| Column | Meaning |
|---|---|
| status | `received` (default), `shortlisted` or `not_selected` |

Migrations `2026_12_17_000300_create_job_postings_table.php` and `..._000400_create_job_applications_table.php`: run on the development database 2026-12-17 (batch 10); **not yet on the live server**. `2026_12_17_000500_add_duties_to_job_postings_table.php` (the `duties` column) ran on the development database 2026-12-17 (batch 11); **not yet on the live server**.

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

### `chat_threads` and `chat_messages` ([[Chat]], migration `2026_12_18_000000`)
| Column | Meaning |
|---|---|
| chat_threads.employee_id | the employee; unique (one chat each), cascade |
| last_message_at?, last_preview?, last_from_employee | for HR's inbox (preview up to 150 characters) |
| last_employee_message_id, last_hr_message_id | newest message id from each side (0 = none) |
| employee_emailed_id | newest HR message id the employee was already emailed about (0 = none); no new email while it is above `employee_read_id` |
| employee_read_id, hr_read_id | newest id of the other side's messages that this side has read; unread when the other side's last id is higher. HR's mark is shared by all staff |
| chat_messages.chat_thread_id | cascade |
| sender_id? | → users, set null (shown as "HR") |
| body | text, up to 2000 characters |

### `app_settings` ([[Chat]], migration `2026_12_18_000100`)
key (primary), value? (text). Switches HR controls from a screen; so far `chat.email_unread` = `1` or `0` (no row = off).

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
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | spatie roles ([[Roles-and-Permissions]]). Role `applicant` ([[Hiring]]) is created at the first applicant sign-up, or by the seeder on a new database |
| `notifications` | the bell: type, notifiable, data (JSON text), read_at |
| `sessions` | sign-in sessions |
| `password_reset_tokens` | reset links |
| `jobs`, `job_batches`, `failed_jobs` | queue |
| `cache`, `cache_locks`, `migrations` | |

## Deleting a user
Removes, by cascade: profile, chat with HR, applicant profile, PDS, service records, leave requests and credits, ID requests, and **announcements the user posted, archived ones included**. The `User` model deletes the PDS files folder. Memos and history rows stay, with the user link empty.
**To decide:** records retention before real data goes in.

## Seeding
`php artisan migrate:fresh --seed`: roles and permissions, default accounts, reference data, leave types, holidays, PH locations. It **erases the database**.

See [[Architecture]], [[API]].
