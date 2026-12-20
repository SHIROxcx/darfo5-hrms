---
tags: [tests]
status: current
last_updated: 2026-12-18
related_files:
  - tests
  - phpunit.xml
  - tests/Pest.php
---

# Tests

90 test files, 667 test names (a test with a data set runs more than once). Last full run: 2026-12-18, **1312 passed, 5 skipped** (serial, about 3 to 11 minutes). `CaptchaTest` "limited to 120 a minute" failed once when the PC was slow (it needs 121 requests inside one minute) and passed when run alone. With `--parallel`, seven `PdsPdfContinuationTest` tests fail on "undefined function pdsPageHtml()": a helper defined in another test file.
Run: `php artisan test`, one file or name: `php artisan test --filter=Name`. Setup rules: [[Conventions]].

Read from the test source, not from a run. **No tests exist** for [[Service-Records]], [[Reference-Data]] or [[Roles]].

## Sign-in and account settings
See [[Sign-in]], [[Profile]].

### `tests/Feature/Auth/AccountStatusTest.php` (11)
- an employee who loses access is signed out on their next page
- a request from an employee who lost access gets a 401 instead of a redirect when it expects JSON
- an approved, active employee keeps working
- an employee without an employment profile is not locked out
- HR and superadmin accounts are never blocked by the approval flag
- a revoked employee is told why on the login page
- a person who has not verified their email is not signed out by the access check
- someone who has not verified their email yet can still reach the verification page
- a background request from a revoked employee still leaves the reason for the login page
- revoking an employee keeps their session long enough to tell them why
- revoking an HR account removes its sessions at once

### `tests/Feature/Auth/AdminTwoFactorRequiredTest.php` (8)
- an admin or superadmin without two-factor is sent to set it up
- the setup steps stay reachable while it is required
- the setup page tells an admin that it is required, and tells an employee nothing
- an admin with two-factor confirmed works normally
- employees are never asked for two-factor
- a request that wants JSON gets 403, not a redirect
- logging out still works
- with the switch off nothing changes

### `tests/Feature/Auth/AuthFormThrottleTest.php` (5)
- forgot password refuses the 4th try for one email, whatever its letter case
- sign-up refuses the 6th try for one email
- different emails from one address all pass
- the address ceiling stops a flood of different emails, but only after a whole office could have used it (2000 an hour for sign-up)
- an email that is not text does not crash the form

### `tests/Feature/Auth/AuthenticationTest.php` (6)
- login screen can be rendered
- users can authenticate using the login screen
- users with two factor enabled are redirected to two factor challenge
- users can not authenticate with invalid password
- users can logout
- users are rate limited

### `tests/Feature/Auth/CaptchaTest.php` (25)
- the captcha image is a PNG that is never cached, and it puts a fresh answer in the session
- the session keeps only a hash of the answer, never the letters, and the page never receives it
- without the image library the answer is drawn as an SVG instead, so login is never locked out
- the image address is limited to 120 a minute and does not exist when the captcha is switched off
- a right answer passes once, in any case and with spaces around it, and is then used up
- a wrong answer fails and also uses up the image, so it cannot be guessed again
- an answer after the time limit, with no image asked for, or in the wrong shape fails
- a right answer that arrives faster than a person can type is refused, and a normal one passes
- a filled trap box, which only a bot sees, refuses login and sign-up even with the right code
- the lines are as dark as the letters, so a brightness filter cannot wipe them away
- login needs the captcha: left empty or wrong it is refused in plain words and nobody is logged in
- login works with the right captcha and the right password
- the captcha is checked before the password, so a wrong password reveals nothing without it
- one captcha serves one login attempt: after a wrong password the same code is no good
- creating an account needs the captcha, and no account is made without it
- creating an account works with the right captcha
- the captcha is checked first when creating an account, so "this email is registered" cannot be probed without it
- with reCAPTCHA, login passes when Google says the answer is genuine, asking once with the secret key
- with reCAPTCHA, login and sign-up are refused when Google says no or cannot be reached
- with reCAPTCHA, an unticked box or a filled trap box is refused without asking Google
- with reCAPTCHA, the pages get the public site key and never the secret
- with a reCAPTCHA key missing, the picture code is used so nobody is locked out
- on Windows the call to Google trusts the Windows certificate list, and never switches checking off
- with the captcha switched off, login and sign-up work without it
- the login and sign-up pages are told whether to show the captcha

### `tests/Feature/Auth/EmailVerificationTest.php` (6)
- email verification screen can be rendered
- email can be verified
- email is not verified with invalid hash
- email is not verified with invalid user id
- verified user is redirected to dashboard from verification prompt
- already verified user visiting verification link is redirected without firing event again

### `tests/Feature/Auth/LoginInputTest.php` (9)
- an email that is not text is refused with a message, not a crash
- a password that is not text is refused with a message, not a crash
- a value that is not an email address is refused in plain words
- an email longer than 255 characters is refused
- a password longer than 255 characters is refused before it is checked
- a blank email or password still says it is required
- a normal login still works, even with the longest allowed email
- too many attempts are still throttled, whatever the email looks like
- attempts with a malformed email still count toward the throttle

### `tests/Feature/Auth/OtpSendTest.php` (4)
- opening the code page again keeps the code that was already sent
- "Resend code" sends a new code and the old one stops working
- a new code is sent when the old one has expired
- a code whose email could not be sent does not block the next try

### `tests/Feature/Auth/OtpVerifyTest.php` (4)
- the right code verifies the signed-in person's own email
- a code cannot be used to verify someone else's email
- after five wrong codes even the right code is refused for a while
- the right code still works when the live update server is unreachable

### `tests/Feature/Auth/PasswordConfirmationTest.php` (2)
- confirm password screen can be rendered
- password confirmation requires authentication

### `tests/Feature/Auth/PasswordResetTest.php` (5)
- reset password link screen can be rendered
- reset password link can be requested
- reset password screen can be rendered
- password can be reset with valid token
- password cannot be reset with invalid token

### `tests/Feature/Auth/RegistrationAtomicTest.php` (1)
- an account whose sign-up fails halfway is not left behind

### `tests/Feature/Auth/RegistrationInputTest.php` (23)
- a complete, correct sign-up creates the account, profile and PDS record
- sign-up boxes stop at the same length as the matching PDS boxes
- sign-up boxes refuse one character more than the matching PDS box
- the work boxes stop at 255 characters
- the work boxes refuse more than 255 characters
- the email stops at 255 characters
- a name, mobile number or email in the right format is accepted
- a name, mobile number or email in the wrong format is refused
- the format messages are the PDS ones
- every name extension on the page is accepted
- a name extension that is not on the page is refused
- the employment type must be one of the choices on the page
- an unknown employment type is refused
- the salary grade must be a whole number from 0 to 33
- every required box says it is required, in plain words
- an email that is already registered is refused
- an employee number that is already registered is refused
- a password that is too short is refused
- a password that does not match its confirmation is refused
- a password longer than 64 characters is refused
- a password of exactly 64 characters is accepted
- sign-up uses the same password rule as password reset and settings
- the sign-up employment types match the ones on the page

### `tests/Feature/Auth/RegistrationTest.php` (2)
- registration screen can be rendered
- new users can register

### `tests/Feature/Auth/SessionActivityTest.php` (4)
- keep-alive answers 204 to a signed-in person
- keep-alive sends a guest to the login page
- idle logout signs the person out and explains why on the login page
- idle logout sends a guest to the login page

### `tests/Feature/Auth/SessionNoticeTest.php` (5)
- the login page receives the error flashed by an earlier request
- a form sent after the session expired goes to the login page with a message
- a background request after the session expired still gets 419
- there is no flash error when nothing was flashed
- the session lifetime is shared in minutes

### `tests/Feature/Auth/TwoFactorChallengeTest.php` (2)
- two factor challenge redirects to login when not authenticated
- two factor challenge can be rendered

### `tests/Feature/Auth/VerificationNotificationTest.php` (2)
- sends verification notification
- does not send verification notification if email is verified

### `tests/Feature/Settings/PasswordUpdateTest.php` (3)
- password update page is displayed
- password can be updated
- correct password must be provided to update password

### `tests/Feature/Settings/ProfileUpdateTest.php` (5)
- profile page is displayed
- profile information can be updated
- email verification status is unchanged when the email address is unchanged
- user can delete their account
- correct password must be provided to delete account

### `tests/Feature/Settings/TwoFactorAuthenticationTest.php` (4)
- two factor settings page can be rendered
- two factor settings page requires password confirmation when enabled
- two factor settings page does not requires password confirmation when disabled
- two factor settings page returns forbidden response when two factor is disabled

## PDS
See [[PDS]].

### `tests/Feature/Pds/ProfileSummaryTest.php` (9)
- gives the owner and HR the summary as a PDF, and turns everyone else away
- sends a guest to the login page
- lets HR open an applicant summary, and refuses everyone else
- throttles every summary route to 20 a minute
- prints the name, the headline and the personal details, with the newest job first
- leaves out N/A, cuts each box to what fits and says how many were left out
- escapes what people typed
- renders for an applicant who has filled in nothing, and says what they apply as
- adds the on-screen page outline only for the local preview

### `tests/Feature/Pds/PdfLimitsTest.php` (3)
- PDS previews are limited to 20 a minute for each person
- every employee-facing PDF route is throttled
- a bulk Service Record download is capped at 20 employees

### `tests/Feature/Pds/PdsAttachmentOwnershipTest.php` (5)
- keeps the employee's own attachment
- rejects another employee's attachment and leaves that file alone
- rejects a path that climbs into another employee's folder
- rejects a file in the employee's own folder that is not attached to one of their rows
- a rejected save leaves the employee's saved rows and files untouched

### `tests/Feature/Pds/PdsErrorMessagesTest.php` (5)
- a too-long value names the row and the box
- the row number counts from 1 for the row that is actually too long
- too many rows is reported without raw field names
- any other error in a row names the row too
- messages that were already written for people are left alone

### `tests/Feature/Pds/PdsExcelImportTest.php` (10)
- it reads a filled copy of the official 2026 form into PDS sections (fills the official blank template with dummy data; fails if a mapped cell is not in the template)
- it says what it could not read instead of guessing
- it turns typed places into the spelling of the Philippine lists
- it reads a dual citizenship and its country from the drop-down
- it refuses a file that is not the 2026 form
- it reads text, numbers, ticks and dates the way Excel stores them (`XlsxReader`)
- it lets a signed-in person read an upload and rejects other files
- it saves nothing when a file is read
- it needs a signed-in person
- it refuses an Excel file with an oversized part (over 5 MB) instead of loading it into memory

### `tests/Feature/Pds/PdsFileAccessTest.php` (15)
- the owner can open their own file
- another employee cannot open the file
- HR and superadmin can open an employee's file
- a guest is sent to the login page
- a missing file is not found
- a path that does not point inside a PDS folder is not found
- a path that climbs into another employee's folder is not found
- a missing or non-text path is not found
- attachments are stored on the private disk, not the public one
- the passport photo and signature are stored on the private disk and replaced cleanly
- a file the employee drops from a row is deleted from the private disk
- a signature drawn on screen (a transparent PNG) is accepted and stored privately with its transparency
- a signature must be a picture of at most 2 MB
- a signature of exactly 2 MB is accepted
- a passport photo must be a picture of at most 4 MB

### `tests/Feature/Pds/PdsFilesMigrationTest.php` (5)
- moves existing PDS files to the private disk and leaves other public files alone
- running it again changes nothing and loses nothing
- a file already on the private disk is not overwritten by a stale public copy
- does nothing when there are no PDS files
- rolling back puts the files back on the public disk

### `tests/Feature/Pds/PdsFilesTest.php` (4)
- path gives the absolute location on the private disk
- dataUri embeds a stored image
- dataUri gives null for nothing stored or a missing file
- the PDS PDF reads the photo and signature from the private disk

### `tests/Feature/Pds/PdsFormatChecksTest.php` (9)
- accepts a value in the right format
- rejects a value in the wrong format
- a wrong format says what is expected
- a wrong format inside a row names the row
- a blank optional box is fine, a blank required one still says required
- the other family-member names get the name check, with N/A allowed
- the spouse telephone gets the telephone check, worded for the spouse
- an old stored zip code does not block saving the personal information
- a reference name is checked like a person name

### `tests/Feature/Pds/PdsFormatsParityTest.php` (2)
- the browser ID table matches the server table
- the browser patterns match the server patterns

### `tests/Feature/Pds/PdsInputLimitsTest.php` (9)
- accepts a text value exactly at its limit
- rejects a text value one character over its limit
- rejects more rows than a section may hold
- accepts a section filled to its row cap
- rejects more tags than an other-information list may hold
- rejects an other-information tag that is not text
- rejects values outside a sensible range or format
- accepts the boundary values of the ranges
- rejects an existing-attachment path longer than the column

### `tests/Feature/Pds/PdsLimitsParityTest.php` (1)
- the browser limits match the server limits, field for field

### `tests/Feature/Pds/PdsOneRowPerEmployeeTest.php` (2)
- the migration stops and names the rows, deleting nothing, when duplicates already exist
- the database refuses a second row for the same employee

### `tests/Feature/Pds/PdsPdfContinuationTest.php` (8)
- prints no continuation sheet at capacity
- prints one continuation sheet at capacity plus one, holding the extra row
- prints several sheets for a large record
- each continuation sheet has as many rows as the official one
- the education sheet has as many rows as the official one
- extra education rows for one level go to C8
- every sheet carries the footer but only the four main pages carry a page number
- continuation sheets follow the order C5 to C11

### `tests/Feature/Pds/PdsPdfHtmlTest.php` (20)
- renders four pages for a user with no PDS data
- the view can be rendered more than once in one process
- the on-screen page outline appears only in preview mode
- page 1 uses the 2026 signature caption
- page 1 prints the signature date as dd/mm/yyyy
- page 1 prints thirteen children rows
- each of thirteen children is printed once and in order
- page 2 prints seven eligibility rows and twenty-four work experience rows
- page 2 prints the monthly salary with the peso prefix and the grade-step as stored
- page 2 prints Present for a job that is still held
- page 2 prints user text escaped
- page 2 uses the 2026 signature caption
- page 3 puts L&D first as item 29 and Voluntary Work second as item 30
- page 3 prints seventeen L&D, nine voluntary work and seven other-information rows
- page 3 uses the 2026 signature caption
- page 4 has no wet-signature wording and keeps the notary caption
- page 4 prints Date Accomplished and the date of issuance as dd/mm/yyyy
- page 4 prints three reference rows with the 2026 columns
- page 4 still renders when the date of issuance is free text
- the document carries the fit-to-page safeguard for long text

### `tests/Feature/Pds/PdsPdfHttpTest.php` (8)
- owner and admin get the PDS preview as application/pdf
- owner and admin download the PDS with the service filename
- another employee gets 403 on preview and download
- an unknown token returns 404
- html preview refuses another employee
- html preview returns the page for the owner
- dataFor returns every PDS section for the user
- filenameFor uses the surname and today in Ymd

### `tests/Feature/Pds/PdsPrintedWordingTest.php` (3)
- the Eligibility heading on page 2 is the one on the 2026 form
- question 40 is spelled as on the form
- the three "If YES" prompts under question 40 say "please specify", as on the form

### `tests/Feature/Pds/PdsSaveSafetyTest.php` (6)
- a save that fails halfway keeps the rows the employee already had
- files stored by a save that fails are removed again
- removing every row of a section clears it instead of crashing
- an employee number that another employee already has is refused with a message
- an employee can save their own employee number again
- a personal save that fails halfway does not change the name

### `tests/Feature/Pds/PdsUploadMessagesTest.php` (2)
- a certificate the server could not receive says so in plain words
- a photo or signature the server could not receive says so, not that the references are missing

### `tests/Feature/Pds/PersonalSaveTest.php` (1)
- missing PCN reports the 2026 wording

### `tests/Feature/Pds/ProfilePersonalFormTest.php` (2)
- a correct personal form saves
- a value the PDS would refuse is refused here too

### `tests/Feature/Pds/WesHtmlTest.php` (3)
- the duration prints the full dates the employee entered
- a current job ends in Present
- a blank date prints as blank, never as today

### `tests/Feature/Pds/WorkExperienceSaveTest.php` (5)
- saves monthly salary and grade-step
- accepts an empty monthly salary and grade
- rejects a monthly salary that is not a plain number
- rejects a grade without a step
- keeps a stored grade without a step so other rows can still be saved

### `tests/Unit/PdsFormatTest.php` (11)
- text prints N/A for empty values
- text returns the trimmed string
- date formats a date string as dd/mm/yyyy
- date formats a date object as dd/mm/yyyy
- date prints N/A for empty values
- date leaves a plain year unchanged
- money prints a peso prefix and thousands separators
- money prints N/A when empty or not a number
- checkbox shows a check mark only when checked
- date prints free text that merely starts like a date exactly as typed
- date formats a date with a time part as dd/mm/yyyy

### `tests/Unit/PdsRowSplitterTest.php` (5)
- no rows give an empty main page and no sheets
- rows at capacity stay on the main page
- one row over capacity goes to one continuation sheet
- overflow fills several sheets in order
- a capacity below one is rejected

## Leave
See [[Leave]].

### `tests/Feature/LeaveApplicationHttpTest.php` (11)
- JO, COS and Pakyaw employees cannot open, preview or submit CSC Form 6
- JO/COS still see My Leave with the Wellness Leave modal only
- a Permanent employee opens the form with the 6.A types in form order
- 6.B details are validated per leave type
- the preview renders the unsaved application and saves nothing
- a submitted application notifies admins and superadmins and links to its review page
- another employee cannot view, edit or preview someone else's application
- a CSC Form 6 application cannot be approved without section 7
- approval saves section 7, charges only the days with pay and archives the final form
- days with and without pay cannot exceed the days applied for
- superadmins can open the leave dashboard and the review page

### `tests/Feature/LeaveApplicationServiceTest.php` (8)
- the modal files only Wellness Leave; Permanent staff also hold VL and SL credits
- only Permanent employees may file CSC Form 6
- a placeholder type is filed with no credit row, check or reservation
- Vacation Leave on CSC Form 6 keeps its credit check and pending reservation
- Forced Leave has no balance of its own and is charged against VL
- an existing Privilege Leave request still resolves and can be reviewed after PL is retired
- placeholder types cannot be filed through the simple modal
- the applicant snapshot uses the latest service record salary, else leaves salary null

### `tests/Feature/LeaveReviewEmailTest.php` (2)
- approving a leave queues an email to the employee with the type, dates, result and remarks
- denying a CSC Form 6 leave emails the reason for disapproval

## Applicants
See [[Hiring]].

### `tests/Feature/Applicant/ApplicantAccountTest.php` (18)
- the one sign-up page opens for a signed-out visitor, with the lists the past-employee questions use
- the old `/apply` address leads to the sign-up page opened on New applicant, and is for signed-out visitors only
- an applicant sign-up creates an approved account with the applicant role and no employee profile
- a new applicant's type is kept, with no further answers
- an applicant sign-up is checked like an employee one (no surname, bad mobile, bad email, weak password, no applicant type, unknown applicant type)
- an email that is already registered cannot apply again
- an applicant is sent to the job board from the dashboard and can open their own PDS
- an applicant can log out, and keep a session alive
- an applicant can save their PDS personal information without an employee number
- an applicant is refused every employee and HR page (data set of 18 requests, GET and POST)
- every sign-in page that is not on the applicant list is closed to an applicant (sweeps every GET page without a parameter; fails if the lock is widened)
- an applicant cannot listen for memos
- a signed-in applicant opening a public page (`/`, `/login`, `/register`, `/forgot-password`) is treated like anyone else, not shown Forbidden
- HR is not alerted when an applicant verifies their email, but is for an employee
- after the email code an applicant is sent to log in, an employee to the waiting page
- HR sees only applicants, newest first, and can search them
- HR sees each applicant's type and can filter by it (a made-up type is ignored; an applicant with no profile row shows no type)
- only HR may open the applicants list

### `tests/Feature/Applicant/ApplicantDemoSeederTest.php` (2)
- makes 5 new applicants and 5 past employees, each with a PDS, a resume and a letter of intent, and can run again
- is never run on the live server

### `tests/Feature/Applicant/ApplicantApplicationTest.php` (29)
- what a past employee answered at sign-up is already filled in on My Application (status, present division, unit and position, rate, first hired, stay choice, desired position, positions held)
- a past employee's survey answers are saved at sign-up, and a blank row is dropped
- a new applicant is asked nothing more, and past-employee answers sent with it are ignored
- someone who wants to stay is not asked for, and does not keep, positions they want
- someone open to both may choose no position
- a past employee's answers are checked (data set of invalid answers)
- an error in a past-position row names the row the person typed in, even after a blank row above it
- a person still working in a past position may leave the end year empty
- the sign-up page offers the divisions with their units, and the positions
- an applicant opens My Application with what they saved
- only an applicant may open or save My Application
- saving My Application replaces the positions held and keeps them when the person switches to new applicant
- My Application refuses bad answers and changes nothing
- saving My Application never touches another applicant
- an applicant adds a certificate with its file, kept on the private disk
- a training can be listed without a file
- a bad certificate is refused (data set: text file, program, over 5 MB, future date, zero hours, unknown kind)
- an applicant can keep only so many items (15)
- an applicant opens their own file; another applicant gets nothing
- removing an item deletes its file
- deleting an applicant's account deletes their uploaded files
- HR opens an applicant and sees the answers and the certificate
- HR cannot open an employee as an applicant, or a file under the wrong applicant
- only HR may open an applicant or an applicant's file
- an applicant uploads a resume and a letter of intent, titled automatically
- a new resume replaces the old one and deletes its file
- a resume needs a file, and only a PDF, JPG or PNG is accepted
- the resume and letter of intent do not count toward the limit of trainings and certificates
- HR sees the resume and letter of intent among the applicant documents and can open the file

The sweep tests GET pages only. A POST route that is not on the list is covered only by the data set above.

### `tests/Feature/NewHireRequirementsTest.php` (9)
- emails and notifies the applicant when HR hires them, and points a nonpermanent hire to the requirements
- says nothing about requirements to a permanent hire, and sends nothing when the hire is refused
- shows a hired person the hired banner data and the requirements, without the forms HR provides
- has no requirements for a permanent hire, an ordinary employee or an applicant
- lets HR see the same list on the employee profile, with the files sent
- lets the hired person upload a scan, and a new upload replaces the old file
- refuses a wrong file type, a big file, no file, an unknown requirement, and anyone who is not a nonpermanent new hire
- lets only the owner and HR open a file, and only the owner remove it
- removes the scanned requirements from the disk when the account is deleted

### `tests/Feature/PublicJobsTest.php` (7)
- shows the open jobs to a visitor who is not logged in, and no closed or past ones (a job closing today still shows)
- sends only what an advertisement says, never HR or application data
- does not find a job that is closed, past its closing day or missing
- sends a guest who presses Apply to the login page, and brings them back to the job after they sign in
- lets a signed-in applicant read the public pages and use Apply, and sends staff back to the public page
- sends an applicant who has not confirmed their email to confirm it before Apply
- counts the closing day in Manila time, not UTC (travels the clock across 31 Dec 10:00 and 18:00 UTC)

### `tests/Feature/Admin/JobPostingTest.php` (21)
- a guest is sent to the login page on every job route
- employees and applicants cannot open, post, edit or delete HR job screens
- HR and employees cannot open the applicant job screens or apply
- HR posts a job: it opens at once and records who posted it
- a status sent with a new job is ignored
- a job with no position, no slots or a bad salary grade is rejected
- HR edits, closes and reopens a job; a made-up status is rejected
- a job nobody applied to is deleted; one with applications is kept
- HR sees the postings with their applicant counts
- an applicant sees only jobs that take applications (open, not past the closing day, closing day itself counts)
- an applicant applies once (a second press changes nothing) and sees the status
- a closed job or one past its date refuses an application
- a closed job stays in the list of someone who already applied
- an applicant withdraws only their own application and only while Received
- an applicant is opened on the job board when they sign in
- the duties of a job are saved and all three text parts show on the details page
- the details of an open job open, and a closed one only for someone who applied (404 otherwise)
- guests, HR and employees are kept out of the applicant job details
- HR sees who applied and sets each application's status; a made-up status is rejected
- an application cannot be changed through another job's address
- deleting an account removes its applications

### `tests/Feature/Admin/HireApplicantTest.php` (12)
- a guest is sent to the login page; employees and applicants cannot hire
- hiring swaps the role to employee, makes the employee record, copies the employee number to the PDS and keeps the applicant's answers and job applications
- the new employee opens employee pages and is refused the applicant pages
- the new employee is in the Employees list and no longer in the Applicants list
- missing details, a made-up employment type, a salary grade over 33 and a taken employee number are refused and nothing changes
- an employee number and salary grade can be left empty
- an applicant who has not confirmed their email is refused
- a person is hired only once
- an ordinary employee or an HR account is a 404 on hire and on the applicant page
- the Hire window starts from the job applied to, a shortlisted one first
- after the hire the applicant page opens and offers no second Hire
- the superadmin role screen refuses to change an applicant's role

### `tests/Feature/Admin/RecruitmentTest.php` (7)
- guests, employees and applicants are kept out of the overview and the PDS preview
- applicants are counted by type, sex, age, eligibility and wanted position, and the people who have not filled the PDS in are counted as "Not filled in yet"
- jobs and applications are counted per job and by status
- the overview data holds totals only: no name or email
- HR gets the applicant's PDS as an inline PDF (the PDF builder is mocked)
- the PDS preview is a 404 for an employee or an HR account, and is throttled
- the HR applicant page lists the jobs the applicant applied to

## Employees
See [[Employees]].

### `tests/Feature/Admin/CompanyInfoTest.php` (5)
- HR can update an employee's company information
- an employment type the leave rules do not know is refused
- an employee number that another employee has is refused, and one's own number is accepted
- text longer than its box is refused instead of crashing
- an employee cannot edit company information, not even their own

### `tests/Feature/Admin/EmployeeListTest.php` (1)
- lists employees with only the fields the page shows, and no applicant

### `tests/Feature/Admin/EmployeeActionsGuardTest.php` (3)
- HR cannot change, revoke or delete an HR or superadmin account
- HR cannot delete or revoke their own account from the employee screen
- deleting an employee removes their uploaded PDS files and leaves other people's alone

## ID
See [[ID-Creation]].

### `tests/Feature/ArtaIdTest.php` (9)
- guests and employees cannot open the ARTA ID
- an unknown token is not found
- a superadmin can open the card preview, on the 6.8 by 5.3 inch print sheet
- the card shrinks long text so it cannot run under the QR code
- an unfinished card cannot be downloaded or printed, and says what is missing
- the QR code opens the one configured address, whatever address HR used
- scanning a card whose employee number has a slash finds the person
- scanning a card shows the holder HR recorded, not someone who typed the same number in a PDS
- HR downloads the printable sheet as a PDF named after the employee

### `tests/Feature/IdRequestTest.php` (17)
- guests and the wrong roles are kept out
- an employee sends a request and HR is told
- a request is refused while a detail on the card is missing
- a missing card detail points at the page and tab that fix it
- a missing photo points at the profile page
- the employee must confirm that the details are correct
- a request must say why the ID is needed
- the reason and the employee note are kept, and My ID shows them
- sending a returned request again can correct the reason
- only one request can be open at a time, and a claimed ID can be requested again
- HR marks an ID ready and then claimed, and the employee is told it is ready
- sending a request back needs a note, and the employee can fix it and send it again
- a status cannot skip or reverse a step
- an employee sees only their own request and their own card
- HR sees the waiting requests with the employee and the counts
- an employee sees their own earlier requests newest first, and nobody else's
- HR can open the whole ID record of the employee on a row

## Memos and announcements
See [[Documents]].

### `tests/Feature/AnnouncementTest.php` (23)
- an admin posts a file: the title is its name, the date is today, and employees are told by bell and email
- the history says the announcement was created, with its title
- an announcement needs its file, and nothing is posted or sent without one
- only one file is taken, and the written fields of the old form are ignored
- a typed title is used instead of the file name, and can be changed on its own
- the title is made from the file name: underscores become spaces, long names are cut, a bare extension gets a plain title
- the stored file keeps a readable name but takes its extension from what the file is, never from what it is called
- two files with the same name do not overwrite each other
- employees cannot post an announcement
- a file the server could not receive says so, with the size it does accept
- a file over 10 MB says it is too large
- a file type that is not allowed says which types are
- a list of files instead of one file is refused
- auto-delete needs a future date, and keeps the date only when it is switched on
- replacing the file removes the old one, takes the new title and records what changed
- saving without a new file keeps the file and the title, and an unchanged save writes no history
- the auto-delete choice can be changed on its own
- editing gives the same plain message when the new file is refused, and keeps the old one
- an announcement written before this change keeps its text and every file when it is edited without a new file
- employees cannot edit an announcement
- the announcement as the dashboards receive it has a readable file name and no written text
- the email names the announcement and points to its page, and carries no text when there is none
- the bell notice keeps working for an announcement that has no text

### `tests/Feature/Announcements/AnnouncementHistoryTest.php` (9)
- deleting an announcement keeps its record and text, and moves its files off the public disk
- an attachment whose file is already gone does not stop the archive and is left out of the record
- an announcement without attachments archives as before
- a deleted announcement no longer appears in the lists employees and the dashboard use
- the expiry command archives instead of deleting, and records "expired" with nobody as the user
- posting and editing write history, and an edit lists the fields it changed
- an announcement that is only a file archives with its file and shows in the history without text
- the history page lists archived announcements with who removed them and why, for admins only
- the history page is for admins and superadmins, not employees or guests

### `tests/Feature/Memos/MemoAccessTest.php` (18)
- an employee's list holds only published memos, newest first, with search and year filters
- a search with percent or underscore signs and a nonsense year are handled as plain text
- the list is paginated by 15 and sends only what the list shows
- the list gives each memo the address its preview loads, none for a memo without a file, and never the stored path
- the show page sends the memo and the file address
- a published memo without a stored file has no file address
- an employee gets 404 for a draft or a withdrawn memo, on the page and on the file route
- the employee pages show published memos to admins too, and nothing else
- an unapproved account is signed out and sent to login on the list, the page and the file
- the memo controllers still refuse an unapproved account with 403 if the sign-out middleware is bypassed
- a guest is sent to login on every memo route
- admins and superadmins see every memo on the admin file route
- the admin file route refuses employees, a memo with no file, and a deleted memo
- the file route serves an uploaded file with the right type and disposition for each kind
- a stored file of an unknown kind is only ever offered as a download
- the file route ignores any path in the query and serves only what the memo row says
- a memo row that points outside its own folder is never served
- a missing stored file is a plain 404

### `tests/Feature/Memos/MemoAdminPagesTest.php` (8)
- a guest is sent to login and an employee is refused on the memo pages
- the list shows memos newest first, 15 to a page, with the counts by status
- a list row carries only what the list shows
- the list can be filtered by status and searched by title
- the create form is given nothing but the kind of post
- saving a new draft goes on to the edit page of that draft
- the edit form gets the draft as saved, and a published memo cannot be edited
- the list treats array values and percent signs in the filters as plain text and does not fail

### `tests/Feature/Memos/MemoDraftTest.php` (13)
- a guest is sent to login and an employee is refused on every memo route
- an admin saves a draft with only a file: the title is its name, the date is today, and the history says "created"
- the date is the office date, not the UTC one
- the title is made from the file name: underscores become spaces, long names are cut, a bare extension gets a plain title
- a memo needs its file, and the file is kept on the private disk
- a file the server could not receive says so and names the real limit
- a file over 10 MB, of the wrong kind, or a list of files is refused
- anything else sent with the file is ignored: not stored and not an error
- replacing the file of a draft takes the new title, removes the old file and records what changed
- a file with the same name changes only the file in the history
- an update without a file keeps the file and writes no history
- only a draft can be updated or deleted
- deleting a draft hides it, removes its file and records "deleted"

### `tests/Feature/Memos/MemoLimitsParityTest.php` (3)
- the browser text limits match config/memos.php, box for box
- the browser file size and file type limits match config/memos.php
- nothing about writing a memo or signatories is left in the limits

### `tests/Feature/Memos/MemoMigrationsTest.php` (3)
- every migration that creates a memo table asks for InnoDB
- a memo is only a file: the written-memo and detail columns and the signatory tables are gone
- memos are no longer numbered, so any number of them can be saved

### `tests/Feature/Memos/MemoNotificationTest.php` (10)
- sends the bell row and the email to approved, verified employees, not to the publisher or an unapproved account
- reaches everyone when there are more recipients than one chunk
- the database payload is exactly message and url
- the bell row is stored for real and the notification is not queued
- the email names the subject and links to /memos/{id}
- the email and the bell say nothing about the stored file
- the broadcast payload is only the message and the link
- a broadcast failure is logged and does not throw, and the notifications are already sent
- MemoChannel::join is true for an approved verified employee, an admin and a superadmin, false for an unapproved or unverified user
- the memos channel is registered for the private channel name

### `tests/Feature/Memos/MemoPublishTest.php` (13)
- publishing needs the memo file, and the message says so
- publish makes the memo published, records who and when, and leaves its title and file alone
- a memo is dated with the day it is published, in the office's time zone
- publish tells the employees once the memo is published, and not the publisher
- a failure while telling employees does not undo a publish that has been saved
- a published memo cannot be published, edited or deleted again
- the publish route publishes a draft, says so, and goes to the memo page
- saving or deleting a draft that was published a moment ago is refused and changes nothing
- withdraw needs a reason, hides the memo, removes its bell rows and records withdrawn
- only a published memo can be withdrawn
- restore brings a withdrawn memo back without notifying again
- only a withdrawn memo can be restored
- guests are sent to log in and employees are refused on publish, withdraw and restore

### `tests/Feature/Memos/MemoShowPageTest.php` (9)
- the page's props carry the memo and its events newest first with plain-word labels
- an event sends only what the timeline shows
- events that happened at the same moment keep their order, newest first
- a withdrawn memo shows its reason and who published it
- has_file is true when the file is stored and false for a draft that has none
- can follows the status and the role
- an unknown or trashed memo is 404
- the fixed memo paths still win over the memo page
- publishing from the page sends the admin to the published memo

### `tests/Feature/Memos/RecordEventTest.php` (5)
- records who did what to which thing, with details
- the logged-in user is used when none is given, and nobody when nobody is logged in
- the history of one record lists only its own events, newest first
- an event cannot be updated or deleted
- an event survives its user being deleted

### `tests/Feature/Posts/PostFeedTest.php` (6)
- the feed mixes both, newest first
- on the same day the one that went out last comes first, whichever kind it is
- drafts, withdrawn, waiting and removed posts are left out
- without memo access only announcements show
- both dashboards get the five newest posts
- HR sees both kinds with their statuses and counts

### `tests/Feature/Posts/PostFormPagesTest.php` (6)
- HR opens the new post screen for each type
- HR edits an announcement and sees its Manila publish time
- a scheduled memo opens with its Manila publish time
- an employee cannot open the edit screen
- deleting an announcement returns to the list
- the browser file limits for announcements match the server

### `tests/Feature/Posts/PostReadingTest.php` (5)
- the list shows both kinds and filters by type, search and year
- an approved employee opens an announcement
- an unapproved account is refused and a guest is sent to login
- a waiting or removed announcement is not found
- the email links to the announcement, and one queued without an id still has a link

### `tests/Feature/Posts/PublishTimeTest.php` (1)
- a Manila time is stored as UTC and shown as Manila again

### `tests/Feature/Posts/ScheduledAnnouncementTest.php` (13)
- a waiting announcement is not listed and tells nobody
- editing a waiting announcement sends nothing to employees
- the minute job publishes a due announcement once
- clearing the time on a waiting announcement publishes it now
- a time for an announcement that has already gone out is refused and nothing changes
- moving the time just as the job publishes does not hide it again
- removing one just as the job publishes it still takes it off open screens
- a time more than a year ahead is refused
- a past time is refused and nothing is posted
- auto-delete before the publish day is refused
- dates are judged in Manila time
- an employee cannot schedule an announcement
- announcement events use the private memos channel

### `tests/Feature/Posts/ScheduledMemoTest.php` (13)
- a scheduled memo is hidden and nobody is told before its time
- the minute job publishes a due memo once and tells employees
- a schedule cleared after the job picked the memo up does not publish
- a schedule moved later after the job picked the memo up does not publish on the old time
- whoever set the time is the publisher, even if someone else edited it afterwards
- a memo whose scheduler account is gone still publishes
- one memo that cannot publish does not stop the others
- HR saves a new memo with a time and it waits
- an empty time clears the schedule, and leaving it out keeps it
- a past time is refused and nothing is saved
- publish_now saves and publishes in one step
- a typed title becomes the subject, on a new memo and without a new file
- an employee cannot schedule

## Dashboard, notifications, mail
See [[Dashboard-and-Notifications]].

### `tests/Feature/DashboardTest.php` (6)
- guests are redirected to the login page
- authenticated users can visit the dashboard
- the employee dashboard gets the leave balances that employee may use
- the HR dashboard lists what is waiting, oldest first, without unverified or revoked accounts
- the HR dashboard counts employees by type, sex and age, including what is not recorded
- the employee dashboard shows only their own requests and published memos, and nothing meant for HR

### `tests/Feature/Mail/EmailDesignTest.php` (5)
- emails carry the HRIS name and the logo inside the message, never the app setting name
- the code email shows the code and a link that verifies the email, once
- the link of an account HR has already approved goes to the login page
- a link that is changed or older than an hour is refused
- the password reset email is in plain words with a button to the reset page

### `tests/Feature/Mail/MailSetupTest.php` (7)
- mail:test sends one message to the address and says which mailer it used
- mail:test warns that the "log" mailer delivers nothing
- mail:test refuses an address that is not an email address and sends nothing
- mail:test explains a connection that cannot be made, instead of a stack trace
- with MAIL_ALWAYS_TO set, every email goes to the test inbox and never to the real person
- without MAIL_ALWAYS_TO, email goes to the real person
- MAIL_ALWAYS_TO is read from the environment by config/mail.php and is empty by default

### `tests/Feature/NotificationReadAllTest.php` (1)
- read-all marks every unread notification of the signed-in user, and nobody else's

## Chat
See [[Chat]].

### `tests/Feature/Chat/ChatEmailTest.php` (10)
- nothing is sent while HR has the switch off, which is how it starts
- an employee is emailed how many HR messages are unread, once, only after 10 minutes; not again while still unread, even with new messages; again after they have read the chat
- no email to an employee who has read the messages or whose own reply came last
- only HR's messages are counted, not the employee's replies in between
- no email to someone who cannot sign in (waiting for approval, unverified, inactive), and their turn is not used up
- two runs of the command send one email
- the email says how many (singular and plural), greets by name, links to Messages and has no message text
- the command is scheduled every five minutes
- only HR and superadmin can switch it; guests, employees and applicants cannot; bad values are refused
- an applicant is emailed too when HR wrote to them and they have not read it

### `tests/Feature/Chat/ChatTest.php` (20)
- guests and the wrong side are turned away (HR has no chat of their own; an employee or an applicant cannot open HR's inbox or another person's chat)
- an applicant has the same chat: either side writes first, the bell and menu count work, HR finds them in the search with an Applicant tag, and the chat is kept when they are hired
- an employee writes to HR: every HR account gets one bell entry for the unread run, the sender none, and the live push carries no message text
- HR answers: the staff member's name is shown, and only that employee is told; another employee's page shows nothing
- a chat is marked read for the side that opens it, together with that person's bell entry; the inbox page alone marks nothing
- a pre-loaded page (`Purpose: prefetch`) does not count as read
- an HR account with an unread bell entry for a chat does not get a second one
- the shared unread count: HR counts chats, an employee 0 or 1
- empty, blank and over-2000-character messages are refused (both sides)
- 10 messages a minute are allowed, the 11th gets 429
- one account is stopped at 200 messages a day (minute counter cleared each time), the 201st gets 429
- the message is kept when the live server is down
- HR's inbox: newest first, unread flags, search by name, only the fields the list needs
- HR can open an employee's chat before anyone has written (nothing is created)
- HR gets 404 for someone who is not an employee (an applicant, another HR account), to open or write to
- the newest 50 messages load, more on request, and a silly limit is held at 500
- an HR staff member's messages stay, shown as plain "HR", after their account is deleted
- the Message button (`canMessage`) shows only to HR on an employee's profile
- HR's search lists every employee with no chat yet (those who can sign in first, with employee number, position and division; waiting for approval, unverified, revoked and inactive ones with the reason), the matching applicants separately with no more than id, name and photo, finds words in any order across first, middle and last name, and HR can still write to an employee who cannot sign in yet
- the list of people found is held to 10 employees; `%` is a plain letter in a search; `?q[]=` does not crash the page

## Other


### `tests/Feature/AppearanceTest.php` (3)
- the page is light until someone chooses otherwise
- the page arrives dark for someone who chose dark mode
- follow-my-device leaves the choice to the browser

### `tests/Feature/ExampleTest.php` (1)
- returns a successful response

### `tests/Feature/LocalPreviewAccessTest.php` (3)
- an employee cannot preview another employee's service record
- the owner can preview their own service record
- HR and the superadmin can preview an employee's service record

### `tests/Feature/PresentationDemoSeederTest.php` (2)
- it fills a complete PDS and every module, leaves nothing to be emailed, and adds nothing twice
- it refuses to run on the live server

### `tests/Unit/ExampleTest.php` (1)
- that true is true
