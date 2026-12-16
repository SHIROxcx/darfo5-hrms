---
tags: [module, planned, travel]
status: planned
last_updated: 2026-12-08
related_files:
  - docs/modules/_template.md
---

# Travel Order (and travel pass)

An employee asks for official travel; approvers sign; a form is printed. **No code yet.**

## Intended flow (an example from the owner, not confirmed)
Employee → Division Chief → ORED Director → HR ([[Workflows]]).

## Missing before it can be built
- **Roles:** Division Chief and Director do not exist ([[Roles-and-Permissions]]).
- **Who is chief of which division:** nothing links a person to a division as its head; `employee_profiles.division` is plain text.

## Questions
- Confirm the chain. Is HR an approver or only a recipient?
- What happens on disapproval: ends, or returns for editing?
- Who signs when an approver is away (officer in charge)?
- Does it differ for the chief's own travel, or for travel outside the region?
- Is "travel pass" a different document from "travel order"?
- Get the official form(s) and numbering rule.
- Do travel days affect attendance ([[Biometrics-Attendance]])?

## Would reuse
Approval and notification pattern from [[Leave]], Blade + Browsershot PDF (`official-form-pdf` skill), `record_events` for history.
