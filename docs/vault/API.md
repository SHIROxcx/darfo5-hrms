---
tags: [api, routes]
status: current
last_updated: 2026-12-18
related_files:
  - routes/web.php
  - routes/settings.php
  - routes/console.php
  - routes/channels.php
---

# Routes

Session-based web routes for Inertia pages; there is no separate public API. Generated from `php artisan route:list` on 2026-12-08 (171 routes); `/apply`, `/admin/applicants`, `/admin/recruitment` and the job pages were added on 2026-12-17 by hand. A signed-in applicant can open only the routes listed under Applicant in [[Roles-and-Permissions]], whatever the Access column says.
Front-end code imports addresses from the generated `resources/js/routes` and `resources/js/actions` (never edit them).

## Access words
| Word | Meaning |
|---|---|
| public | no sign-in |
| guest | only when signed out |
| auth | signed in |
| user | signed in and email verified (approval is enforced at login and by `EnsureAccountIsActive`) |
| HR only | role `admin`; a superadmin is **not** admitted |
| HR, SA | role `admin` or `superadmin` |
| SA | role `superadmin` |

Admin and superadmin are also sent to set up two-factor first ([[Sign-in]]).

## Sign-in ([[Sign-in]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/` | start page: login, or dashboard when signed in | public |
| GET | `/register` | the one sign-up page: New applicant / Past employee / Existing employee (`?type=new\|past_employee\|employee` picks a card); applicant forms post here with `account_type=applicant` ([[Hiring]], [[Sign-in]]) | guest |
| GET | `/apply` | redirects to `/register?type=new` | guest |
| GET | `/captcha` | security-code picture | public, 120/min |
| GET | `/divisions` | divisions and sections for sign-up (240/min per address, counter `lists`) | public |
| POST | `/email/verification-notification` | Laravel resend; sends nothing here | auth, 6/min |
| GET | `/email/verify` | enter-the-code page (sends a code) | auth |
| GET | `/email/verify/{id}/{hash}` | verify by emailed link | signed link, 20/min |
| GET | `/forgot-password` | forgot-password page | guest |
| POST | `/forgot-password` | send reset link | guest |
| GET | `/login` | login page | guest |
| POST | `/login` | sign in (captcha first) | guest, limit `login` |
| POST | `/logout` | sign out | auth |
| POST | `/otp/send` | send or resend the code | auth |
| POST | `/otp/verify` | check the code | auth |
| GET | `/pending-approval` | waiting-for-HR page | public |
| GET | `/positions` | positions for sign-up (`id`, `title`, `salary_grade` only; 240/min per address, counter `lists`) | public |
| GET | `/register` | sign-up page | guest |
| POST | `/register` | create account (captcha first) | guest |
| POST | `/reset-password` | set new password | guest |
| GET | `/reset-password/{token}` | reset page | guest |
| POST | `/session/idle-logout` | sign out an idle session | auth |
| POST | `/session/keep-alive` | stay signed in | auth |
| GET | `/two-factor-challenge` | two-factor challenge page | guest |
| POST | `/two-factor-challenge` | check the code | guest, limit `two-factor` |

## Account settings ([[Profile]])
| Method | Path | Does | Access |
|---|---|---|---|
| any | `/settings` | redirect to settings profile | auth |
| GET | `/settings/appearance` | light / dark / system | user |
| GET | `/settings/password` | password page | user |
| PUT | `/settings/password` | change password | user, 6/min |
| GET | `/settings/profile` | name and email page | auth |
| PATCH | `/settings/profile` | save name and email | auth |
| DELETE | `/settings/profile` | delete own account (button hidden) | user |
| GET | `/settings/two-factor` | two-factor page | user, password again |
| GET | `/user/confirm-password` | re-enter password page | auth |
| POST | `/user/confirm-password` | check password | auth |
| GET | `/user/confirmed-password-status` | was the password re-entered? | auth |
| POST | `/user/confirmed-two-factor-authentication` | confirm with a code | auth, password again |
| POST | `/user/two-factor-authentication` | start two-factor | auth, password again |
| DELETE | `/user/two-factor-authentication` | turn off | auth, password again |
| GET | `/user/two-factor-qr-code` | QR code | auth, password again |
| GET | `/user/two-factor-recovery-codes` | show recovery codes | auth, password again |
| POST | `/user/two-factor-recovery-codes` | new recovery codes | auth, password again |
| GET | `/user/two-factor-secret-key` | setup key | auth, password again |

## Dashboard and notifications ([[Dashboard-and-Notifications]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/dashboard` | dashboard for the signed-in role | user |
| GET | `/notifications` | bell list | user |
| POST | `/notifications/read-all` | mark all read | user |
| POST | `/notifications/{id}/read` | mark one read | user |

## Profile ([[Profile]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/profile` | own profile | user |
| POST | `/profile/degree/{id}` | **broken: no method** | user |
| POST | `/profile/eligibility/{id}` | **broken: no method** | user |
| POST | `/profile/personal` | save own personal details | user |
| POST | `/profile/photo` | upload own photo | user |
| POST | `/profile/program/{id}` | **broken: no method** | user |
| GET | `/profile/{id}` | a profile: self, admin or superadmin | user |
| POST | `/profile/{id}/company` | save agency details (`manage employees`) | user |
| POST | `/profile/{id}/personal` | **broken: no method** | user |
| POST | `/profile/{userId}/degree` | **broken: no method** | user |
| POST | `/profile/{userId}/eligibility` | **broken: no method** | user |
| POST | `/profile/{userId}/program` | **broken: no method** | user |

## PDS ([[PDS]])
| Method | Path                                 | Does                            | Access       |
| ------ | ------------------------------------ | ------------------------------- | ------------ |
| GET    | `/api/eligibilities`                 | eligibility titles              | user         |
| GET    | `/api/locations/barangays/{cityId}`  | barangays                       | user         |
| GET    | `/api/locations/cities/{provinceId}` | cities                          | user         |
| GET    | `/api/locations/provinces`           | province list                   | user         |
| GET    | `/pds`                               | own PDS                         | user         |
| GET    | `/pds/download/{userToken?}`         | PDF download: owner or HR       | user, 20/min |
| GET    | `/pds/file`                          | private upload: owner or HR     | user         |
| GET    | `/pds/html-preview/{userId?}`        | local environment only          | user         |
| GET    | `/pds/preview/{userToken?}`          | PDF in the browser: owner or HR | user, 20/min |
| GET    | `/profile-summary/preview/{userToken?}` | one-page profile summary, in the browser: owner or HR | user, 20/min |
| GET    | `/profile-summary/download/{userToken?}` | the same, as a download | user, 20/min |
| POST   | `/pds/import`                        | read an Excel PDS, return a draft (saves nothing) | user, 10/min |
| POST   | `/pds/save/{section}`                | save one section                | user         |
| GET    | `/pds/wes/download/{userToken?}`     | WES download: owner or HR       | user, 20/min |
| GET    | `/pds/wes/preview/{userToken?}`      | WES preview: owner or HR        | user, 20/min |
| GET    | `/pds/{userId}`                      | own PDS only                    | user         |

## Applicant ([[Hiring]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/applicant/application` | My Application page | applicant |
| PUT | `/applicant/application` | save type, details and positions held | applicant |
| POST | `/applicant/documents` | add a training or certificate (file optional), or a **Resume** / **Letter of intent** (file required; replaces the one already there) | applicant |
| GET | `/applicant/documents/{document}` | open own file | applicant (owner) |
| DELETE | `/applicant/documents/{document}` | remove an item and its file | applicant (owner) |
| POST | `/new-hire-files/{requirement}` | a new hire uploads the scan for one requirement (replaces the old file; 403 unless hired from the applicants into a nonpermanent post; 404 for an unknown key) | signed in + verified, 60/min |
| GET | `/new-hire-files/{newHireFile}` | open a scan | owner, admin, superadmin |
| DELETE | `/new-hire-files/{newHireFile}` | remove a scan | owner |
| GET | `/jobs` | **public job openings**: open postings only (status open, not past the closing day), card fields only | public, 120/min |
| GET | `/jobs/{jobPosting}` | **public job details** (about, duties, qualifications); 404 when closed or past its date | public, 120/min |
| GET | `/jobs/{jobPosting}/apply` | what the public page's Apply button opens: a guest goes to login and returns here; an applicant is sent to `/applicant/jobs/{id}`; staff go back to the public page | signed in + verified |
| GET | `/applicant/jobs` | the job board: open postings (plus closed ones the person applied to), with the person's own status ([[Hiring]]) | applicant |
| GET | `/applicant/jobs/{jobPosting}` | job details; 404 for a closed job unless the person applied to it | applicant |
| POST | `/applicant/jobs/{jobPosting}/apply` | apply (refused when closed or past its date; a second press changes nothing) | applicant |
| DELETE | `/applicant/jobs/{jobPosting}/apply` | withdraw own application while it is still Received | applicant (owner) |

## Employee Management ([[Employees]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/admin/recruitment` | Recruitment overview: tiles, applications per job, applicant statistics (totals only) ([[Hiring]]) | HR only |
| GET | `/admin/applicants` | applicants list: search, type filter, 25 a page ([[Hiring]]) | HR only |
| GET | `/admin/applicants/{applicant}` | one applicant's answers, positions and certificates (404 unless an applicant) | HR only |
| GET | `/admin/applicants/{applicant}/documents/{document}` | open one file (certificate, resume or letter of intent) | HR only |
| GET | `/admin/applicants/{applicant}/pds` | the applicant's PDS as a PDF shown inline (built on request; 404 unless an applicant; 20 a minute) | HR only |
| GET | `/admin/applicants/{applicant}/summary` | the applicant's one-page profile summary as a PDF shown inline (404 unless an applicant; 20 a minute) | HR only |
| POST | `/admin/applicants/{applicant}/hire` | hire: the account becomes an employee account (role `employee`, new `employee_profiles` row); 404 unless a person who signed up as an applicant; refused if already hired or email not confirmed | HR only |
| GET | `/admin/jobs` | job postings with applicant counts ([[Hiring]]) | HR only |
| POST | `/admin/jobs` | post a job (always opens) | HR only |
| GET | `/admin/jobs/{jobPosting}` | one posting and its applicants, 25 a page | HR only |
| PUT | `/admin/jobs/{jobPosting}` | edit, close or reopen | HR only |
| DELETE | `/admin/jobs/{jobPosting}` | delete (refused when anyone applied) | HR only |
| PUT | `/admin/jobs/{jobPosting}/applications/{application}` | set an application's status (404 if it belongs to another posting) | HR only |
| GET | `/admin/employees` | employee list | HR only |
| DELETE | `/admin/employees/{user}` | delete permanently | HR only |
| POST | `/admin/employees/{user}/approve` | approve account | HR only |
| GET | `/admin/employees/{user}/profile` | view a profile (second address) | HR only |
| POST | `/admin/employees/{user}/toggle-active` | active or inactive | HR only |
| POST | `/admin/employees/{user}/toggle-approval` | revoke or restore | HR only |
| GET | `/admin/employees/{user}/view` | view a profile | HR only |

## Service records ([[Service-Records]])
| Method | Path | Does | Access |
|---|---|---|---|
| POST | `/admin/employees/{user}/service-records` | add entry | HR, SA |
| POST | `/admin/service-records/import/commit` | import it | HR, SA |
| POST | `/admin/service-records/import/preview` | check a CSV | HR, SA |
| GET | `/admin/service-records/import/template` | CSV template | HR, SA |
| POST | `/admin/service-records/pdf/bulk` | ZIP of up to 20 PDFs | HR, SA |
| PUT | `/admin/service-records/{serviceRecord}` | edit entry | HR, SA |
| DELETE | `/admin/service-records/{serviceRecord}` | delete entry | HR, SA |
| GET | `/service-records/html-preview/{userId?}` | local environment only | user |
| GET | `/service-records/pdf/download/{userToken?}` | download: owner or HR | user, 20/min |
| GET | `/service-records/pdf/preview/{userToken?}` | PDF: owner or HR | user, 20/min |

## Leave ([[Leave]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/admin/leave` | Leave Management | HR, SA |
| GET | `/admin/leave/pending` | JSON, used by no screen | HR, SA |
| GET | `/admin/leave/{leaveRequest}` | JSON, used by no screen | HR, SA |
| POST | `/admin/leave/{leaveRequest}/approve` | approve | HR, SA |
| POST | `/admin/leave/{leaveRequest}/deny` | deny | HR, SA |
| GET | `/admin/leave/{leaveRequest}/pdf` | Form 6 PDF | HR, SA |
| GET | `/admin/leave/{leaveRequest}/review` | review Form 6 | HR, SA |
| GET | `/leave/html-preview/{leaveRequest}` | local environment only | user |
| GET | `/my-leave` | My Leave | user |
| POST | `/my-leave` | file Wellness (short form) | user |
| GET | `/my-leave/apply` | Form 6 page | user |
| POST | `/my-leave/apply` | submit Form 6 | user |
| POST | `/my-leave/apply/preview` | draft PDF | user, 20/min |
| PUT | `/my-leave/{leaveRequest}` | edit pending | user |
| PUT | `/my-leave/{leaveRequest}/apply` | save changes | user |
| POST | `/my-leave/{leaveRequest}/cancel` | cancel own | user |
| GET | `/my-leave/{leaveRequest}/edit` | edit page | user |
| GET | `/my-leave/{leaveRequest}/pdf` | own Form 6 PDF (or HR) | user |

## ID ([[ID-Creation]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/admin/arta-id/download/{userToken}` | card PDF | HR, SA |
| GET | `/admin/arta-id/preview/{userToken}` | card preview | HR, SA |
| GET | `/admin/id-requests` | ID Requests | HR only |
| PUT | `/admin/id-requests/{idRequest}` | change status | HR only |
| GET | `/employee/{employeeNumber}` | QR check page | public, 30/min |
| GET | `/my-id` | My ID | user |
| POST | `/my-id` | request a card | user |
| GET | `/my-id/preview` | own card preview | user |

## Chat ([[Chat]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/messages` | the person's chat with HR; marks it read (`?limit=` for earlier messages) | role `employee` or `applicant` |
| POST | `/messages` | send (10/min and 200/day per person) | role `employee` or `applicant` |
| GET | `/admin/messages` | HR inbox of every chat (`?q=` name, `?page=`); with `?q=` also lists employees and applicants with no chat matching the name | HR, SA |
| GET / PUT | `/admin/settings/chat` | Settings > Chat Email Alerts: show / switch the unread-message emails on or off (`enabled`) | HR, SA |
| GET | `/admin/messages/{employee}` | open one employee's chat (404 unless role `employee`); marks it read | HR, SA |
| POST | `/admin/messages/{employee}` | answer (30/min) | HR, SA |

## Memos and announcements ([[Documents]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/admin/announcements/history` | removed announcements | HR, SA |
| GET | `/admin/announcements/{announcement}/edit` | change an announcement | HR, SA |
| GET | `/admin/memos` | list of memos and announcements | HR, SA |
| POST | `/admin/memos` | save draft | HR, SA |
| GET | `/admin/memos/create` | new post page (`?type=`) | HR, SA |
| PUT | `/admin/memos/{memo}` | save draft | HR, SA |
| DELETE | `/admin/memos/{memo}` | delete draft | HR, SA |
| GET | `/admin/memos/{memo}` | detail and history | HR, SA |
| GET | `/admin/memos/{memo}/edit` | edit draft page | HR, SA |
| GET | `/admin/memos/{memo}/file` | file | HR, SA |
| POST | `/admin/memos/{memo}/publish` | publish | HR, SA |
| POST | `/admin/memos/{memo}/restore` | restore | HR, SA |
| POST | `/admin/memos/{memo}/withdraw` | withdraw | HR, SA |
| POST | `/announcements` | post (role checked in controller) | user |
| PUT | `/announcements/{announcement}` | edit (role checked in controller) | user |
| DELETE | `/announcements/{announcement}` | remove (role checked in controller) | user |
| GET | `/announcements/{announcement}` | read one (approved accounts; 404 while waiting) | user |
| GET | `/memos` | published memos and announcements | user |
| GET | `/memos/{memo}` | one memo | user |
| GET | `/memos/{memo}/file` | its file | user |

## Reference data ([[Reference-Data]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/admin/reference-data/bachelors-degrees` | list | HR, SA |
| POST | `/admin/reference-data/bachelors-degrees` | add | HR, SA |
| PUT | `/admin/reference-data/bachelors-degrees/{bachelorsDegree}` | edit | HR, SA |
| DELETE | `/admin/reference-data/bachelors-degrees/{bachelorsDegree}` | delete | HR, SA |
| GET | `/admin/reference-data/divisions` | list | HR, SA |
| POST | `/admin/reference-data/divisions` | add | HR, SA |
| PUT | `/admin/reference-data/divisions/{division}` | edit | HR, SA |
| DELETE | `/admin/reference-data/divisions/{division}` | delete | HR, SA |
| POST | `/admin/reference-data/divisions/{division}/sections` | add | HR, SA |
| GET | `/admin/reference-data/eligibilities` | list | HR, SA |
| POST | `/admin/reference-data/eligibilities` | add | HR, SA |
| PUT | `/admin/reference-data/eligibilities/{eligibility}` | edit | HR, SA |
| DELETE | `/admin/reference-data/eligibilities/{eligibility}` | delete | HR, SA |
| GET | `/admin/reference-data/graduate-programs` | list | HR, SA |
| POST | `/admin/reference-data/graduate-programs` | add | HR, SA |
| PUT | `/admin/reference-data/graduate-programs/{graduateProgram}` | edit | HR, SA |
| DELETE | `/admin/reference-data/graduate-programs/{graduateProgram}` | delete | HR, SA |
| GET | `/admin/reference-data/holidays` | list | HR, SA |
| POST | `/admin/reference-data/holidays` | add | HR, SA |
| POST | `/admin/reference-data/holidays/prefill` | add the usual holidays | HR, SA |
| PUT | `/admin/reference-data/holidays/{holiday}` | edit | HR, SA |
| DELETE | `/admin/reference-data/holidays/{holiday}` | delete | HR, SA |
| POST | `/admin/reference-data/holidays/{holiday}/exceptions` | change one year | HR, SA |
| DELETE | `/admin/reference-data/holidays/{holiday}/exceptions/{year}` | undo a year change | HR, SA |
| GET | `/admin/reference-data/positions` | list | HR, SA |
| POST | `/admin/reference-data/positions` | add | HR, SA |
| PUT | `/admin/reference-data/positions/{position}` | edit | HR, SA |
| DELETE | `/admin/reference-data/positions/{position}` | delete | HR, SA |
| PUT | `/admin/reference-data/sections/{section}` | edit | HR, SA |
| DELETE | `/admin/reference-data/sections/{section}` | delete | HR, SA |
| PATCH | `/admin/reference-data/sections/{section}/move` | move to another division | HR, SA |

## User Management ([[Roles]])
| Method | Path | Does | Access |
|---|---|---|---|
| GET | `/superadmin/users` | accounts | SA |
| DELETE | `/superadmin/users/{user}` | delete permanently | SA |
| POST | `/superadmin/users/{user}/role` | set admin or employee (refused for an applicant: use Hire) | SA |
| POST | `/superadmin/users/{user}/toggle-approval` | revoke or restore | SA |

## Framework
| Method | Path | Does | Access |
|---|---|---|---|
| POST | `/_boost/browser-logs` | development tool only | public |
| GET, POST | `/broadcasting/auth` | private channel sign-in | public |
| GET | `/storage/{path}` | private disk by signed link | public |
| PUT | `/storage/{path}` | upload by signed link | public |
| GET | `/up` | health check | public |

## Live channels (`routes/channels.php`)
| Channel | Who may listen | Carries |
|---|---|---|
| `App.Models.User.{id}` | that user | Laravel default |
| `user.{id}` | that user | account, leave, ID and chat (`chat-message`) updates |
| `admin.notifications` | admin, superadmin | registrations, leave, ID requests, chat (`chat-message`) |
| `memos` | rule in `app/Broadcasting/MemoChannel.php` | published memos; posted, edited, removed announcements |

## Scheduled commands (`routes/console.php`)
| Command | When |
|---|---|
| `announcements:delete-expired` | every minute |
| `posts:publish-due` | every minute |
| `notifications:prune` | daily 00:10 |
| `chat:email-unread` | every 5 minutes; emails employees whose HR messages stayed unread, only when HR switched it on ([[Chat]]) |

`php artisan mail:test {address}` sends a test email.
