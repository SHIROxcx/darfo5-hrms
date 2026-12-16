---
tags: [module, planned, attendance]
status: planned
last_updated: 2026-12-08
related_files:
  - hr-policy-questions.md
  - docs/modules/_template.md
---

# Biometrics Attendance (DTR)

Daily time records from a biometric device. **No code yet.**

## Waiting on HR (`hr-policy-questions.md`)
- **Q15:** where records come from (device brand and model, manual entry, both); office hours, flexi-time, grace period; who reviews and approves DTRs.
- **Q6:** are tardiness and undertime taken from Vacation Leave, and how do minutes become days ([[Leave]]).

## Technical questions
- How does the device give out records: file export (USB), network pull, or vendor software and database?
- Which identifier does the device use, and does it match `employee_profiles.employee_number`?
- Does the official DTR form have to be printed (CSC Form 48)? Confirm with HR.

## Would build on
Employee numbers ([[Employees]]), holidays ([[Reference-Data]]), approved leave ([[Leave]]), CSV import pattern ([[Service-Records]]).

## Rule
Do not write attendance rules until HR has answered. See the `csc-hr-rules` skill.
