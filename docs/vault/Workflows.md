---
tags: [workflows]
status: current
last_updated: 2026-12-09
related_files:
  - app/Actions/Fortify/CreateNewUser.php
  - app/Http/Controllers/OtpController.php
  - app/Services/LeaveService.php
  - app/Services/IdRequestService.php
  - app/Services/MemoService.php
  - app/Actions/ServiceRecords/ImportServiceRecords.php
---

# Workflows

Diagrams show states; the module notes hold the full rules.

## Account ([[Sign-in]], [[Employees]])
```mermaid
stateDiagram-v2
    [*] --> Unverified : sign up
    Unverified --> Pending : email code or link
    Pending --> Approved : HR approves
    Pending --> [*] : HR declines (account deleted)
    Approved --> Revoked : HR or superadmin revokes
    Revoked --> Approved : restore
    Approved --> Inactive : HR marks inactive
    Inactive --> Approved : HR marks active
```

| Step | Who | What happens |
|---|---|---|
| Sign up | applicant | terms, details, security code. Account, employee profile and PDS mobile number are created |
| Verify | applicant | 6-digit code (10 minutes) or emailed link. HR's screens update live |
| Approve | HR | needs verified email; bell and email to the employee |
| First log in | employee | allowed only when approved and not inactive |
| Revoke / inactivate | HR | the employee is signed out on the next request |

## Leave ([[Leave]])
```mermaid
stateDiagram-v2
    [*] --> pending : employee files
    pending --> approved : HR approves
    pending --> denied : HR denies
    pending --> cancelled : employee cancels
    approved --> cancelled : employee cancels
```

| Event | Credits | Told |
|---|---|---|
| File | `pending += days` | admins and superadmins (bell, live) |
| Edit while pending | hold recalculated | nobody |
| Approve | hold released, `used += charged days` | employee (bell, email, live) |
| Deny | hold released | employee (bell, email, live) |
| Cancel | hold released, or used days given back | HR screens (live) |

One approval step only. Wellness Leave: quick or bulk action. CSC Form 6: one reviewer fills all of section 7; the officials' names printed on it come from `LEAVE_*` settings.

## ID request ([[ID-Creation]])
```mermaid
stateDiagram-v2
    [*] --> pending : employee requests
    pending --> ready : HR prints
    pending --> returned : HR sends back (note)
    ready --> returned : HR sends back (note)
    returned --> pending : employee sends again
    ready --> claimed : HR marks claimed
    claimed --> [*]
```
One open request per person. A change made on a stale page is refused.

## Memo ([[Documents]])
```mermaid
stateDiagram-v2
    [*] --> draft : HR uploads
    draft --> draft : replace file
    draft --> scheduled : choose a time
    scheduled --> draft : clear the time
    draft --> [*] : delete
    draft --> published : publish (everyone told)
    scheduled --> published : its time, or Publish now (everyone told)
    published --> withdrawn : withdraw with reason
    withdrawn --> published : restore (nobody told again)
```
A published memo cannot be edited.

## Announcement ([[Documents]])
Upload with **Now** = posted at once and everyone is told. With **Later** it waits, unseen, until `posts:publish-due` posts it and tells everyone. Then: optional edit (nobody told again) → removed by hand or on the auto-delete date → archived (soft delete, files made private). No restore.

## Service record import ([[Service-Records]])
Download template → fill it → **Preview** (new, additional, not found, invalid) → **Import** within 15 minutes. Rows are always added, never replaced.

## PDS ([[PDS]])
No approval step. The employee saves a section and it is final at once. HR only reads and prints.

## Travel Order ([[Travel-Order]], planned, not built)
```mermaid
flowchart LR
    E[Employee] --> D[Division Chief] --> R[ORED Director] --> H[HR]
```
Given by the project owner as an example. **Confirm before building.** Needs roles that do not exist yet ([[Roles-and-Permissions]]).
