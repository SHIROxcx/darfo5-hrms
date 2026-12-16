---
tags: [module, planned]
status: planned
last_updated: 2026-12-08
related_files:
  - docs/modules/_template.md
---

# Inventory

The owner described the project as "DA Inventory + HRMS". **Nothing for inventory is in this repository:** no code, tables, routes or menu item (checked 2026-12-07).

## Not known (ask before anything)
- Is it a separate, existing system, or to be built here?
- What does it track: equipment, supplies, vehicles, ICT assets?
- Who encodes, who approves, who is accountable for an item?
- Are official forms required (for example property acknowledgement or inventory reports)?
- Must it share accounts and divisions with the HRMS?

## What the HRMS already has that it could reuse
Accounts and roles ([[Roles-and-Permissions]]), divisions and sections ([[Reference-Data]]), QR codes ([[ID-Creation]]), PDF printing, notifications ([[Dashboard-and-Notifications]]).

## Next step
Write a spec from `docs/modules/_template.md`; build with the `admin-module` skill.
