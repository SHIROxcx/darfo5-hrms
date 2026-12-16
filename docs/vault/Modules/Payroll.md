---
tags: [module, planned, payroll]
status: planned
last_updated: 2026-12-08
related_files:
  - database/seeders/RoleAndPermissionSeeder.php
  - docs/modules/_template.md
---

# Payroll

**No code yet.** The only trace is an unused `view payroll` permission, and the admin role's description mentions payroll ([[Roles]]).

## Questions
- Compute pay, or only show payslips produced elsewhere?
- Which employment types (permanent, JO, COS, Pakyaw)? Their pay rules differ.
- Which deductions, and where do the rates come from?
- Where does the salary table come from? Today a position has a salary **grade** only; amounts are typed in [[Service-Records]].
- Who prepares, checks and approves?
- What must be exported (bank, accounting)?

## Depends on
[[Service-Records]] (salary), [[Biometrics-Attendance]] (days and tardiness), [[Leave]] (leave without pay, still undecided).

## Rule
Payroll decides people's money: never assume a rate or rule.
