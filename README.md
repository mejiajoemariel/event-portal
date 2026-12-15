# Event Contributions Portal: Phases 1 to 8 (officers, collection sheets, attendance, reports, hardening)

Phase 1: the full database (17 tables), secure sign-in, nine roles with their own home menus, an admin screen
to manage accounts, forced first-login password change, sign-in lockout, and an audit log.

Phase 2 (admin student tools): upload the semester class list (CSV or Excel), add and edit students by hand,
withdraw and reinstate students, create student logins automatically, and manage school terms and system settings.
Phase 3 (money in): events, one fee per event split into installments with deadlines, program chair approval,
the treasurer's payment screen with printable official receipts, voiding with a reason, and exemptions.
Phase 4 (first usable release): the collection dashboard and unpaid/overdue list for the chair, treasurer, and auditor,
student photos (required at first sign-in), and the student's own pages: balance, schedule, receipts, and "Where the money goes".
Phase 5 (money out): disbursement requests, the 3,000 rule, the treasurer's conforme, release by the governor, liquidation with receipts,
budgets, and flags. Attendance and the full report set come in the next phases.

**Already running an earlier phase?** Upload the new files over the old ones and keep your `app/config.php`.
**Phase 5 needs one small database update.** After uploading the files, sign in as the administrator and open **System upgrade** on the home page, then press
"Apply the update". It adds 11 columns and keeps all your data. Until you do, the disbursement pages show a short notice and everything else keeps working.
(New installs that import this version's `schema.sql` already have the columns. If the page cannot apply the update, `database/upgrade_phase5.sql` does the same thing; run it once.)
Phases 2, 3, and 4 had no database changes, so you do not import `schema.sql` again and you do not run `install.php` again.

No Composer or SSH needed. Works on any Hostinger shared plan with PHP 8.2 or 8.3.

## 1. Folder layout

    portal/
      public/      -> the web-visible part (index.php, install.php, assets, .htaccess)
      app/         -> the code (never directly reachable from the web)
      storage/     -> future photos and receipts (never directly reachable)
      database/    -> schema.sql (import once)

## 2. Upload to Hostinger (hPanel > Files > File Manager)

Recommended (code outside the web folder):
- Open the folder of your domain. It contains `public_html`.
- Upload the `app`, `storage`, and `database` folders next to `public_html`.
- Upload everything inside `public` into `public_html`.

Simpler alternative (everything inside `public_html`):
- Upload the whole content of `public`, plus the `app`, `storage`, and `database` folders, all into `public_html`.
- The `.htaccess` files inside `app` and `storage` block web access to them. Check that after upload by opening
  yourdomain/app/config.sample.php in a browser. You must see "403 Forbidden".

## 3. PHP settings (hPanel > Advanced > PHP Configuration)

- PHP version 8.2 or 8.3.
- Extensions on: `pdo_mysql`, `mbstring` (usually on by default; the app tells you if one is missing).

## 4. Database

1. hPanel > Databases > Management: create a database and a user. Note the three names and the password.
2. Open phpMyAdmin, click your database, then Import, and choose `database/schema.sql`.
3. You should see 17 tables.

## 5. Connect the app

1. In `app`, copy `config.sample.php` to `config.php`.
2. Fill in the database name, user, and password (host stays `localhost`).
3. Keep `'debug' => false`.

## 6. First-time setup

1. Turn on SSL for the domain (hPanel > Security > SSL).
2. Open `https://yourdomain/install.php` and create the first administrator.
3. **Delete `install.php` from the server right away.** It refuses to run twice, but there is no reason to keep it.
4. Sign in, open "Users and roles", and create the officer accounts. Each person gets a one-time temporary
   password and must choose their own at first sign-in.

## 7. Phase 2: using the admin student tools

1. **Terms and settings:** check that the current term is right (for example 2nd Sem AY 2026-2027). Add the next term when it starts.
2. **Upload class list:** download the template, fill it in (or use your own sheet with the same column names), and upload it.
   You first see a check screen with counts, the sections found, and every problem row. Nothing is saved until you press Import.
   Rows with errors are skipped; good rows are imported.
3. **Student logins:** every imported student gets a login. Username = student no. First password = birthday written as
   YYYYMMDD (for example 20070314). They must choose their own password at first sign-in. Students with no birthday get no
   login until you open them and press "Create login", which shows a random one-time password.
4. **Edit, withdraw, reinstate:** open a student from the list. Withdrawing keeps all payment records, removes the student from
   targets and unpaid lists, and switches their login off. Reinstating reverses it.
5. Next semester: add the term, make it current, upload the new class list. Students already in the system are re-enrolled, not duplicated,
   and keep their login and history.

What the upload understands:
- CSV in UTF-8 (with or without BOM), the older Windows-1252 encoding that some Excel versions save, or UTF-16; commas, semicolons, or tabs.
- Excel `.xlsx` (first sheet). Older `.xls` files: open in Excel and Save As CSV UTF-8 or .xlsx.
- Accents and special characters (Peña, Muñoz, José Ñico, O'Brien-Dizon) are kept as typed.
- Column names are flexible: "Student No", "Student Number", "Last Name", "Surname", "Program", "Year and Section", "Birth Date" all work.
- Birthdays: YYYY-MM-DD is safest. Excel date cells work. A date such as 03/04/2007 is read as month/day/year and flagged for you to double-check.
- Section and course are saved in capital letters so that "bscs 1-a" and "BSCS 1-A" are the same section.
- Limits: 5 MB and 3,000 students per file. Split bigger lists.

If an upload fails on a small file, raise `upload_max_filesize` and `post_max_size` in hPanel > Advanced > PHP Configuration.
Reading `.xlsx` needs the PHP `zip` extension (normally on). Without it, use CSV.

## 8. Phase 3: events, fees, and payments

Who does what:
- **Admin, treasurer, or program chair** creates an event (Events and fees) and sets its fee. The fee is one amount for everyone,
  split into up to 6 installments, each with a deadline. "Fill in an even schedule" splits it for you; the last installment takes any remainder.
- **Program chair** approves the fee ("Approve fees"). Approval charges every enrolled student and opens the event for payments.
  Until then the fee can be edited. After approval it is locked. The chair can send it back for changes only while no payment exists.
- **Treasurer** records payments ("Record a payment"): search the student, open the account, enter the amount and date, save, and the receipt appears.
  Print it with the Print button. Anyone who joins or is reinstated later is charged automatically and starts with the earlier deadlines overdue.
- **Program chair or admin** can give a student an exemption (amount and reason). It is taken off the last installments first.
  It can never be more than what is still unpaid.
- **Treasurer** can void a receipt with a reason. It stays on record with who voided it and when, its number is never reused,
  and the student's balance is restored. Chair, auditor, and admin can view receipts and the Payments list but cannot change them.

Rules the system enforces:
- Money is handled in whole centavos, so there are no rounding errors (for example 33.33 + 33.33 + 33.34 = 100.00 exactly).
- Amounts such as `1,0.5` are refused instead of guessed. Commas are accepted only as thousands separators (`1,250.50`).
- A payment fills the oldest unpaid installment first and can never be more than the balance. Two cashiers cannot overpay the same student at the same time.
- Balances are always computed from the active payments. Nothing is typed in by hand.
- Payments are accepted only for enrolled students, only for approved fees, and only while the event is open. Closing an event stops new payments.
- The payment date can be today or up to 60 days back.
- The organization name printed on receipts is set in Terms and settings.
- Student photos arrive in Phase 4. Until then the screens show the student's initials.

## 9. Phase 4: dashboard, photos, and the student's view

Dashboard (chair, treasurer, auditor): pick one event or all events.
- **Collected** is the cash actually received. **Target** is what enrolled students owe after exemptions.
- **Expected by today** is the total of every installment whose deadline is today or earlier. **Overdue** is only what is late (deadline before today) and still unpaid.
- The two bars compare what has been collected with what should be in by today.
- Withdrawn students are not in the target. Their payments stay in the cash total, and the page says how much that is.
- The fund balance is collected cash minus expenses that were released (these appear once Phase 5 is in use).
- The "By section" table links to that section's list. "Most overdue" shows the eight students to follow up first.

Unpaid and overdue list: show Overdue only, Everyone with a balance, or Fully paid; filter by event, section, or name. The same filters can be downloaded
as a spreadsheet (CSV). Every download is written to the audit log. Names that start with = + - or @ are made safe so a spreadsheet will not run them as formulas.

Photos:
- After setting a new password, every student must upload a photo before using anything else. They also tick a consent box.
- The photo is checked (JPG, PNG, or WebP, 150 pixels or more, 5 MB at most), turned upright, cropped to a square, resized to 400 by 400, and saved again as a clean JPEG. Hidden data inside the file is discarded.
- Photos are kept in `storage/photos`, outside the public folder, and are shown only through a signed-in page. Allowed viewers: the student, treasurer, program chair, auditor, administrator,
  and a class president or adviser for their own section only.
- The administrator can remove a photo on a student's page (the student is asked for a new one at the next sign-in).
- The photo needs the PHP `gd` extension (normally on). Without it, only JPG or PNG files under 2 MB are accepted and stored as they are.
- Make sure `storage/photos` can be written by PHP (it is created automatically).

Student pages: the home page shows what the student has paid, the balance, and the next deadline. "My payments" shows each fee's schedule with its status and the student's own receipts.
"Where the money goes" is open to every signed-in member and shows only totals: collected, spent, fund balance, per-event figures, and each released expense (purpose, category, amount, date).
It never shows other students' names, balances, or the names of payees.

## 10. Phase 5: disbursements

Who does what:
- **Governor** files a request (event, category, purpose, who is paid, amount, cash advance or reimbursement) and attaches quotations or receipts.
  Below the limit (3,000 by default; the amount is a setting) the governor's own approval is enough. At or above the limit, the **program chair, vice governor, and org adviser must all approve**.
- **Treasurer** gives **conforme** on every request, after the approvals. The treasurer can decline with a reason.
- **Governor** then releases the funds, spends, attaches the receipts, and submits the **liquidation** with the amount actually spent.
  If less was spent, the difference must be returned to the treasurer, who confirms receiving it.
- **Auditor** can flag a request. The system also flags possible split requests: several small requests to the same payee within 7 days that add up to the limit.
  The chair or auditor clears a flag. **Chair and treasurer** set planned budgets per category; everyone involved can view them.
  The home page shows how many requests are waiting for each person.

Rules the system enforces:
- Changing a request (amount, payee, anything) **clears all approvals already given**, and the request starts again with the approvers its new amount needs.
  A rejected request can be revised and resubmitted. Once conforme is given, a request can no longer be edited, only withdrawn (until it is released).
- Nothing can be released without every required approval and the treasurer's conforme. Each approver role decides once. Simultaneous clicks cannot double-approve or double-release.
- Money is tracked **per event**. A request can spend only that event's collected cash, minus what was already spent and what is promised to other approved requests.
  Conforme is first come, first served: if two approved requests together are more than the fund holds, the second conforme is refused. Release is checked again against the cash in hand.
- A reimbursement needs a receipt before it can be approved. A liquidation needs at least one receipt. The amount spent can never be more than what was released.
- Until unspent cash is confirmed back, the fund still counts the full released amount as spent.
- Receipts: JPG, PNG, WebP, or PDF, up to 5 MB each and 10 per request. Pictures are re-saved as clean, smaller JPEGs. Files are kept in `storage/attachments` (make sure PHP can write there),
  are opened only by signed-in officers, and cannot be removed once a request is approved because they are part of the record.
- The amount limit applies when a request is filed or edited. Changing the setting later does not re-route requests already filed.
- Students see only released expenses on "Where the money goes": purpose, category, amount, date. Payee names, pending requests, and rejected requests are never shown.

## 10b. Update: student officers and collection sheets

**Upgrading an existing Phase 5 site:** upload the new files (keep your `app/config.php`), sign in as admin, open **System upgrade** and press **Apply the update**. It adds the new tables and is safe to repeat. (Fallback: import `database/upgrade_phase6.sql` in phpMyAdmin.) New installs already include everything in `database/schema.sql`.

**Officers use their own student account.** Admin > **Officer positions** > search the student > pick a position > Assign. Positions: Governor, Vice Governor, Treasurer, Auditor (one each per term) and Class president, Class treasurer (one each per section). A student holds one position; the section is taken from their enrollment. After the officer signs in again, a link at the top switches between **their student view** and **their officer role** (the audit log records which hat was used). "Copy positions from the last term" re-seats officers for a new semester. Staff-only accounts (for example the program chair or org adviser) still come from Users and roles.

**Collection sheets (class treasurer).** Collect by section > pick the installment > Start sheet. The sheet lists the section's students with what is due up to that installment (earlier unpaid amounts included). Tick a student when you hold the cash. Safeguards: you cannot tick yourself; fully paid students are locked; "Other amount" must be typed twice and cannot exceed the balance; one open draft per event and section; you must **count the cash and type it** (it is not pre-filled) and it must equal the ticks or nothing is saved; if a balance changed meanwhile (paid elsewhere) the submit is refused and names the student; receipts are issued all or nothing; two taps or two devices cannot create duplicates.

**Turnover.** The class treasurer hands the cash to the organization treasurer, who opens Collections and turnover > the sheet > types the cash received. If it differs from the receipts, a note is required. Until turnover, that money is shown as "waiting for turnover" and is not available for disbursement (Terms and settings can switch this off). After turnover the fund uses the cash actually received. The class treasurer may void a receipt on a submitted sheet until turnover; afterwards only the organization treasurer can.

## 10c. Phase 6: attendance

**Upgrading:** upload the new files (keep `app/config.php`), then admin > **System upgrade** > **Apply the update** (adds two tables). Fallback: `database/upgrade_attendance.sql`.

**Who records it.** The **Class President** (a student officer assigned under Officer positions) or a class adviser account (Users and roles, role "Class president / adviser", with a section) records attendance for their own section only.

**Taking attendance.** Take attendance > the event > Start attendance. One sheet per event and section. Each student shows their photo, so the officer can check who is really in the room. Tap **Present**, **Late** or **Absent**; **Excused** needs a short reason. "Mark all unmarked as Present" fills only students not marked yet and never overwrites. An event can only be started on or after its date.

**Closing.** Close attendance is refused until every student is marked, and needs a confirmation tick. A closed sheet is the official record and the officer cannot edit it. Only the program chair (or admin) can **reopen** it, with a reason that goes into the audit log.

**Reports.** Attendance reports (chair, adviser, auditor, admin) show each event by section, and each student's totals. The class president sees only their own section. Students see their own record under My attendance once the sheet is closed. Rate = (present + late) / everyone except excused. Only closed sheets count.

## 10d. Phase 7: reports and exports

No database change. Open **Reports** from the home page. Each report can be viewed on screen, printed (with signature lines), or downloaded as CSV (opens in Excel, Filipino and accented names are kept).

| Report | Who | Contents |
|---|---|---|
| Collection summary | chair, treasurer, auditor, org adviser, admin | target, collected, balance, % collected, fully paid, overdue; by event and by section |
| Fund statement | same | collected, waiting for turnover, turnover difference, cash in hand, spent, fund balance per event; spending list and totals by category |
| Collection sheets and turnover | chair, treasurer, auditor, admin | each class sheet: collector, total, counted, who received the cash and any difference note |
| Payment ledger | chair, treasurer, auditor, admin | every receipt (voided ones marked and left out of the total), filter by event and date |
| Attendance by event | chair, org adviser, auditor, admin; class president (own section) | status per student and totals per section |
| Attendance by student | same | totals per student |

CSV cells that start with = + - @ are prefixed so a spreadsheet cannot run them as formulas. Viewing and downloading reports is written to the audit log.

## 10e. Phase 8: hardening and go-live

No database change. New in the admin menu: **Go-live check and backup**.

- **Go-live check:** PHP version and extensions, HTTPS, debug off, install.php removed, storage writable, database up to date, last backup age, second administrator, staff on temporary passwords, students without logins, officers and class officers still missing. Red items must be fixed before real use.
- **Backup:** downloads every table as a .sql file (restore with phpMyAdmin > Import). Photos and receipt images are files, not in it; back up the storage folder from Hostinger File Manager. The download is logged.
- **Privacy notice:** public page linked from the sign-in page and every page footer, written for RA 10173.
- **Folder protection:** `database/` now has its own deny rule (the SQL files must never be downloadable). `app/` and `storage/` already had one.
- **Pilot:** see `PILOT-CHECKLIST.md`. Run one section and one event first.

Security review result: every page requires sign-in except sign-in, sign-out and the privacy notice; every form checks a CSRF token; all database queries use bound parameters; all output is escaped; students cannot open another student's receipt, account or photo; accounts lock after repeated wrong passwords; fake image uploads are refused.

## 11. What was tested

Phase 1 (78 checks), Phase 2 (90 checks), Phase 3 (154 checks plus unit checks for the money functions), Phase 4 (133 checks), and Phase 5 (217 checks plus 15 for the upgrade), all passing:
- Installer, sign-in, lockout, roles, forced password change, audit log, user admin (Phase 1).
- Phase 2: UTF-8, UTF-8 with BOM, Windows-1252, semicolon and Excel files; accents; commas inside quoted addresses; blank rows; duplicate and invalid rows;
  month/day/year warnings; Excel date cells and numeric student numbers; files with the wrong extension, garbage content, over 5 MB, over 3,000 rows;
  upload without a security token; cancelling; expired or tampered upload tokens.
- Re-importing the same list creates no duplicates and keeps students' own passwords.
- Manual add, edit (student no. cannot be changed even if the form is tampered with), withdraw, reinstate, password reset, accent-insensitive search,
  wildcard and SQL-injection characters in search, names containing HTML are shown as text.
- Terms: invalid school year refused, new term starts empty, earlier term records untouched, students not duplicated across terms, settings validated.
- No birthdays or passwords are written to the audit log. A 1,500-student import took about 2.5 seconds.
- Phase 3: access for every role on every new page; fee form errors (bad amount, mismatched installments, deadlines out of order); approval, locking, and send-back;
  payments spilling across installments; overpayment, zero, negative, text, bad-comma, future-date, and old-date amounts refused; closed events and withdrawn students refused;
  voids (who can, reasons, no reuse of numbers, balances restored); exemptions (limits, last-installment-first, audit); late joiners charged automatically;
  exact thirds and centavos; four cashiers paying the same student at once (only one succeeds); parallel receipts all get unique numbers;
  the payment ledger always equals the sum of receipts; students can open only their own receipts; names and notes containing HTML are shown as text;
  charging 1,500 students on approval took well under a second.
- Phase 4: dashboard and list numbers compared to the exact centavo for a worked example (exemption, withdrawn student, late joiner, two events, one released expense);
  event, section, search, and status filters; order of the most overdue; access for every role; spreadsheet export and formula safety; the photo gate (blocked until uploaded);
  rejected uploads (no consent, text or PHP renamed as .jpg, GIF, too small, over 16 megapixels, over 5 MB, no security token); a JPEG with PHP code hidden inside comes out clean;
  phone photos turned upright; who can and cannot open each photo; removal by the administrator; the student's own pages show only their own data;
  expenses appear only once released and never show the payee; names containing HTML are shown as text; 1,500 students with about 900 payments:
  dashboard, list, and export each load in well under a second, and all totals agree across events, sections, and students.
- Phase 5: upgrading a Phase 4 database in one click (and running it twice); every page and action for every role; the exact boundary (2,999.99 is governor-level, 3,000 and 3,000.01 need three approvals);
  each stage blocked until the one before it is done; changing the amount clears approvals; rejection, decline, withdrawal, and resubmission; reimbursement receipts;
  liquidation with unspent cash and its return; first-come conforme when two requests together are more than the fund; release refused when the cash is missing;
  split-request flags and auditor flags; budgets and over-budget highlighting; receipt uploads (accepted types, rejected types, fake PDFs, hidden code inside a picture, size and count limits, access by role);
  forbidden actions change nothing; three approvers clicking at the same moment, double-clicked conforme, release, and liquidation each happen once;
  the fund always equals collected minus spent minus promised; student pages show released expenses without payee names; names containing HTML are shown as text.

## 12. Notes and limits

- Installer works once only; weak passwords and duplicate or invalid usernames are refused.
- Five wrong passwords lock an account for 15 minutes; the correct password is refused while locked.
- Unknown usernames get the same message as wrong passwords (no account guessing).
- All 8 staff roles: forced password change, own menu, blocked from admin pages, audit access only for admin, auditor, and chair.
- Deactivated users lose access even in an open session; the last administrator cannot be deactivated.
- Forms without a valid security token are rejected; sign-out works; unknown pages return 404.
- Passwords are stored hashed; no password appears in the audit log; accented names (for example Mejía) are stored correctly.

## 9. Notes and limits

- Accounts are per person. When officers change, deactivate the old account and create a new one.
- Initial student passwords (birthdays) are guessable on purpose and are protected by the forced change at first sign-in and the sign-in lockout.
- The idle sign-out time (30 minutes) and the 3,000 disbursement threshold are rows in the `settings` table.
- Back up the database regularly (phpMyAdmin > Export), and keep a copy off the server.


## 10f. Pilot fixes (photos and own-fee payment)

- **Thumbnails:** lists, sheets and search results now load a small 96 px square copy of each photo (about 3 KB instead of about 40 KB). It is made automatically the first time a photo is shown, so existing photos need no re-upload. The full photo is still used on a student's own page. This needs the `gd` extension (hPanel > PHP Configuration > Extensions). Without it, the full photo is used.
- **Compact sheets:** collection and attendance rows use a 36 px photo and tighter spacing, and hide the student number on phones.
- **Class treasurer's own fee:** the system still blocks anyone from recording a payment for their own account. The class treasurer pays the Org Treasurer, who records it from Record a payment. If the Org Treasurer's own fee is due, the class treasurer of that section collects it. The sheet shows "Your own account - Pay the Org Treasurer" on your own row.

## 10g. Liquidation reports and the Secretary

- **New position:** Secretary (assign it in Officer positions, like the others). Run **System upgrade** once first. It adds the Secretary position and two tables for liquidation reports.
- **Secretary:** for each released request, opens **Liquidation reports**, adds one line per expense (date of purchase, store name, receipt or invoice number, what was bought, amount paid typed twice, receipt photo or PDF), then presses **Submit to the auditor**. A line without a receipt needs "No receipt available" ticked, and the auditor sees it marked. The total can never be more than the money released. If less was spent, the Secretary must explain, and the unspent cash goes back to the Treasurer.
- **Auditor:** opens **Liquidations to audit**, checks each receipt, then **Approve**, or **Return for correction** with remarks. A returned report goes back to the Secretary, who fixes it and resubmits (revision number goes up).
- **Treasurer:** confirms the return of unspent cash only after the auditor approves.
- **Governor:** still releases the money, but no longer submits the liquidation once the upgrade is applied.
- Requests liquidated before this upgrade keep their old record and are not audited. Everything is written to the audit log.

## 10h. Notifications (the bell)

- A bell with an unread count shows in the header on every page. Press it to see the notices, newest first. Opening a notice takes you to the request, liquidation report or collection sheet. **Mark all as read** clears the list. Notices clear by themselves when the task is done, and read notices are deleted after 60 days.
- **Who is told, and when:**
  - A new or resubmitted request (when it can be reviewed): Program Chair, Vice Governor and Org Adviser, for requests at or above the limit. A reimbursement notifies them once its first receipt is attached.
  - All approvals in: the Treasurer (conforme) and the Governor.
  - Rejected or declined: the Governor, with the reason.
  - Conforme given: the Governor (ready to release). Funds released: the Secretary (prepare the liquidation report).
  - Liquidation submitted: the Auditor. Returned: the Secretary. Approved: the Secretary, and the Treasurer when unspent cash is to be handed back.
  - Request flagged: Chair, Treasurer and Org Adviser.
  - Collection sheet submitted: the Treasurer (turnover waiting).
- Whoever does the action is never notified of their own action. Notices are for the person who holds the position this term (staff account or student officer).
- Run **System upgrade** once to add the notifications table. Before that, the bell is hidden and everything else works.
- In the portal only: no emails or texts are sent.

Update to 10g: each expense line now records the **store name** and **receipt / invoice no.** The same store and invoice number cannot be used in two different requests (letter case is ignored), but one invoice can cover several lines of the same request. The invoice number is optional only when "No receipt available" is ticked. Run **System upgrade** to add the two columns if you already installed the earlier version.

## 10i. Site activity

- **Site activity** (admin and Program Chair menus) shows: people **online now** (active in the last 5 minutes, with names), sign-ins and page views today, in the last 7 days and in total, the number of different people active each day, how many student accounts have signed in at least once, and a 14-day table.
- Sign-in counts come from the audit log, so they include the days before this update. Page views and daily visitors start counting from the day you apply the update. No IP addresses are stored for these counts.
- Run **System upgrade** once to add the counters. Before that the page asks for the upgrade and nothing else changes.

## 10j. Changes after the pilot (round 2)

- **Rejecting a reimbursement** no longer needs a receipt photo. Only approving does, because approvers must see the proof first.
- **Receipts are viewable:** the request page shows a preview of each picture (PDFs show a PDF tile). Tapping a picture opens it in a page that fits the screen, with **Open full size**, **Download** and **Back to the request**. PDFs open in the browser. Receipt thumbnails also show in the liquidation report. The site's security policy used to stop the browser's own picture viewer from laying out the image, which is fixed for receipt files only.
- **Vice Governor** can prepare liquidation reports exactly like the Secretary (add lines, submit, fix returned reports). Both are notified. The Auditor still audits. Note for your pilot: the Vice Governor is also one of the three approvers of requests of 3,000 or more, so the same person may approve a request and then prepare its liquidation. The Auditor's review is the check on that.
- **Org Adviser** now has the Program Chair's monitoring views, read-only: collection dashboard, unpaid list, payments and student accounts, events and fees, collection sheets, liquidations, reports (including the ledger and turnover), audit log, site activity and student photos. The adviser still approves disbursements. The adviser cannot approve fees, record payments, or change events.
- **Attendance sheet:** the "Excused" button now works under the site's security policy (it used inline code that the browser blocked).

### 10l. Activities and activity attendance
- **Program chair → Activities:** add each activity of an event (name, date and start time, venue). It can be edited until attendance is taken, then only the name and venue.
- **Attendance time = the activity's start time.** At that moment attendance opens by itself for every section, stays open for **20 minutes**, then closes by itself. Class presidents get a bell notice. Students not marked by then are recorded as Absent. A start time must be later than now when it is set.
- **Group photo:** the president must upload a photo of the section during the 20 minutes before submitting. Staff see it in the sheet and in Attendance reports (a sheet without one is flagged).
- **Student reports (disputes):** under My attendance, a student can report their own wrong mark within 24 hours of submission. The program chair accepts (the mark is changed) or rejects with a reason under **Attendance disputes**, which also counts accepted corrections per class president.
- Events without activities keep the old whole-event attendance.
- Database change: run **System upgrade** (or `php app/upgrade_cli.php`, or `database/upgrade_activities.sql`).

### 10m. View as class officer (program chair)
Program chair (and admin) → **View as class officer**: pick Class President or Class Treasurer and a section to see exactly their screens. It is read-only: anything tapped is not saved. A brown bar at the top shows the preview; press **Exit preview** to return. Starting and ending a preview is recorded in the audit log.

### 10n. Forgot password by email
- Each user adds an email under **My email** (top bar). A confirmation link is sent; the address counts only after it is opened. Students see a reminder on their home page until they do.
- **Forgot your password?** on the sign-in page: enter the username / student number. If the account has a confirmed email, a one-time link (valid 60 minutes) is sent. The answer is the same either way so no one can test which accounts exist. Limits: 3 links per account and 10 requests per network address per hour.
- Opening the link lets the user set a new password; it also clears any temporary lock. A "your password was changed" email follows.
- Mail is sent with PHP mail() from `mail.from` in app/config.php (default no-reply@jmtechnologies.net); links use `app.url` (default https://portal.jmtechnologies.net). With `debug` on, emails are written to storage/mail.log instead.
- Database change: System upgrade (or `php app/upgrade_cli.php`).

### 10o. Attendance summary
Menu **Attendance summary** (program chair, admin, auditor, adviser; class presidents and students see their own section, students under **Section attendance**): pick an event to see every student with Present / Late / Excused / Absent totals and one column per activity. Filter by section and by name or student number; **Download as CSV** keeps the filter. Only submitted (closed) attendance is counted; "—" means the section has no submitted sheet for that activity.
