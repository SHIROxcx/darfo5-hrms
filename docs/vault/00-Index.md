---
tags: [index]
status: current
last_updated: 2026-12-18
related_files:
  - CLAUDE.md
  - DOCUMENTATION.md
---

# DARFO5 HRMS vault

Read this first, then only the notes your task needs. File paths in the vault are from the repository root.

## The project

HR information system of DA Regional Field Office 5, planned for 500+ users. Described by the owner as "DA Inventory + HRMS": **only the HRMS part exists in this repository** (see [[Inventory]]).

Laravel 12, React 19 + TypeScript, Inertia, MySQL, Reverb. Hosted on an office Windows/IIS server.

Targets stated 2026-11-27: ready for employee data entry by February 2027; 4 to 6 months to finish, depending on data and added features.

## Core notes
| Note | Open it for |
|---|---|
| [[Architecture]] | stack, request flow, folders, middleware, files, background work |
| [[Frontend]] | pages, layouts, shared components, hooks, theme |
| [[Database]] | every table and column, relationships |
| [[API]] | every route with access, live channels, scheduled commands |
| [[Roles-and-Permissions]] | who can do what, where it is enforced |
| [[Workflows]] | status flows with diagrams |
| [[Conventions]] | naming, code rules, commands, testing, env var names |
| [[Operations]] | local setup, CI, deploy, backup, release state |
| [[Security]] | protections and open risks |
| [[Tests]] | every test file and test name |
| [[Decisions]] | dated design decisions |
| [[Changelog]] | dated changes |

## Modules
| Module | Menu / address | Status |
|---|---|---|
| [[Sign-in]] | `/login`, `/register` | in progress |
| [[Dashboard-and-Notifications]] | `/dashboard`, bell | in progress |
| [[Employees]] | Employee Management | done |
| [[Profile]] | `/profile`, `/settings` | in progress |
| [[PDS]] | Personal Data Sheet | done; Excel import added 2026-12-17, not deployed |
| [[Service-Records]] | on a profile | done |
| [[Leave]] | My Leave, Leave Management | in progress |
| [[ID-Creation]] | My ID, ID Requests | in progress, not deployed |
| [[Documents]] | Memos & Announcements | done; screens not yet looked at |
| [[Chat]] | Messages (employee and HR), the **Message** button on a profile | built 2026-12-18 on the development PC, not committed, not deployed |
| [[Reference-Data]] | Settings (HR) | in progress |
| [[Roles]] | User Management | in progress |
| [[Inventory]] | | planned, not in this repo |
| [[Biometrics-Attendance]] | | planned |
| [[Travel-Order]] | | planned |
| [[Hiring]] | `/register` (one sign-up page), public job openings `/jobs` (no login), job board and details, My Application, HR **Recruitment** (overview statistics, job postings, applicants, preview of PDS, resume, letter of intent), Hire | in progress: all built on the development PC, not committed, not deployed |
| [[Payroll]] | | planned |

**Status:** done = built and usable; in progress = built with known parts missing or a known bug; planned = no code.
Performance rating (SPMS) is also mentioned in `hr-policy-questions.md` (question 16) but has no note.

## Fix first
| Problem | Note |
|---|---|
| Blank **Abbreviation** in reference data gives a server error | [[Reference-Data]] |
| Deleting a user is permanent and erases their records, and an HR account's announcements | [[Database]] |
| Password screens say 8 characters, production needs 12 | [[Sign-in]] |
| Seven profile routes point at missing methods; account self-delete still works | [[Profile]] |
| Employee list and leave page load every row | [[Employees]], [[Leave]] |
| Set `ID_QR_URL` before printing real cards | [[ID-Creation]] |
| Before opening sign-up to the public: outside access with a real certificate, a working mail sender, a backup, a deploy | [[Hiring]], [[Operations]] |

All security items: [[Security]].

## Older documents
- `DOCUMENTATION.md`: long reference, dated 2026-09-30 and stale in places. Prefer this vault.
- `docs/guides/`: user guides written when a module is approved.
- `docs/superpowers/specs/`: design notes. `hr-policy-questions.md`: rules HR has not answered.
