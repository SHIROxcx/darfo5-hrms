---
tags: [decisions]
status: current
last_updated: 2026-12-16
related_files:
  - docs/superpowers/specs
---

# Decisions

Newest first. Entries before the vault were taken from commits, design notes and code comments.

| Date | Decision | Why |
|---|---|---|
| 2026-12-16 | Effects that load data or copy saved values into form state keep their pattern, marked `eslint-disable ... -- reason`, instead of being rewritten | there is no browser test suite and these effects drive PDS data entry; a blind rewrite risks lost input |
| 2026-12-16 | Lines a parity test reads as one line carry `// prettier-ignore` | the tests read the TypeScript source, so wrapping them would fail the tests |
| 2026-12-16 | `AppLogoIcon` takes no props | its `className` was never applied; forwarding it would recolour one outline path |
| 2026-12-09 | Memos and announcements keep their own tables; one read-only joined query feeds the lists and panels | no data moved, each keeps its rules |
| 2026-12-09 | Publish times are typed in Manila time, stored in UTC, published by a command every minute | works without a queue delay and survives restarts |
| 2026-12-09 | **Save draft** shows only beside **Now** | saving can never cancel a schedule by surprise |
| 2026-12-08 | Module and core notes may be detailed; only [[00-Index]] must stay short | the owner asked for as much detail as possible |
| 2026-12-07 | `docs/vault` is the working context for the project | stop re-scanning the code each session |
| 2026-12-07 | QR address on IDs is its own setting, `ID_QR_URL` | `APP_URL` is internal; a printed card cannot be corrected |
| 2026-12-01 | Dashboards redesigned "work first": panels, tiles, charts | the owner found the old screens inexperienced |
| 2026-11-27 | reCAPTCHA added as an option, picture code stays default | server may have no internet |
| 2026-11-26 | Limit sign-up and reset mainly by email, not IP | the office may share one IP |
| 2026-11-26 | Admin 2FA behind one switch, `REQUIRE_ADMIN_2FA` | easy to remove later |
| 2026-11-25 | MySQL tables forced to InnoDB in `config/database.php` | some servers default to MyISAM and migrations fail |
| 2026-11-25 | Theme redefines Tailwind green and gray scales | accessible colours without editing every screen |
| 2026-11-24 | Memos and announcements are file upload only; signatories removed | least work for HR |
| 2026-11-23 | Self-hosted picture captcha | no dependency on an outside service |
| 2026-11-23 | Deploy is a manual button, not automatic | office production server |
| 2026-11-21 | Announcements soft delete; shared append-only `record_events` | keep a history that cannot be edited |
| 2026-11-20 | PDS files moved to the private disk | personal data must not be reachable by URL |

## Standing choices seen in the code (date not recorded)
| Choice | Why | Note |
|---|---|---|
| Leave bell notifications are not queued | the row must exist before the live push arrives | [[Leave]] |
| CSC Form 6 freezes items 1–5 at filing and saves the PDF at decision | the printed record must not change later | [[Leave]] |
| A published memo cannot be edited, only withdrawn | readers already saw it | [[Documents]] |
| No ZIP code format check in the PDS | the box is read-only, so a check could lock someone out | [[PDS]] |
| The DA logo is attached inside emails | the server address is internal | [[Dashboard-and-Notifications]] |
| A failed deploy stays in maintenance mode | users never see a half-deployed build | [[Operations]] |
| Division, section and position are stored as text | (reason not recorded) | [[Reference-Data]] |

See [[Changelog]].
