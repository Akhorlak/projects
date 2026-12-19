# Great Heights College: School Management System

PHP 7.4+ · MySQL 5.7+/MariaDB 10.3+ · no Composer needed · built for shared hosting (cPanel).

## What was added to your project
| Area | Files |
|---|---|
| Core | `app/` (bootstrap, helpers, auth, result gate, Paystack, layout), `database/schema.sql`, `install.php` |
| Student portal | `portal/` (login, dashboard, results flow, subjects, fees, profile, settings, news) |
| Admin panel | `admin/` (students, bulk import, classes, subjects, terms, teachers & links, results review, remarks, grading, fees, payments, scratch codes, news, events, staff, settings, audit) |
| Teacher area | `teacher/` (assignments, mark entry, CSV upload) |
| Public | `news.php`, `news-view.php`, `events.php`, `event-view.php`, home page news/events now read from the database |
| Payments | `api/paystack-webhook.php` |
| Styling | `assets/css/panel.css`, `assets/js/panel.js` (replaces the old `portal.css`/`portal.js`) |

## Install (fresh database)
1. Create an empty MySQL database + user in cPanel.
2. Upload the project. Copy `config/config.sample.php` to `config/config.local.php` and fill in: DB details, a random `app_key` (`php -r "echo bin2hex(random_bytes(32));"`), `app_url`, Paystack keys. Better: put the file one level **above** the web root as `school_config.php`.
3. Visit `https://yourdomain/install.php`, create the super administrator, then **delete `install.php`**.
4. Sign in at `/admin/login.php`, then in this order: **Settings → Grading Setup → Classes & Arms → Subjects (assign to classes) → Sessions & Terms → Teachers → Fees → Scratch Codes (price)**.
5. Paystack dashboard → Settings → set the **Webhook URL** to `https://yourdomain/api/paystack-webhook.php`. Start with `sk_test_` keys.

## Daily workflow
Subject teacher enters marks → submits → **class teacher** (Teacher area → Compile) checks every subject is in, enters attendance + remarks, and **approves** the class → student: Results → pick term + session → Proceed → fees must be cleared → scratch code (or buy) → view / download PDF.
The administrator no longer approves; they assign teachers and class teachers, monitor progress (Results Review), can send a subject back, correct a score (reason required, logged), or reopen a class approval.

## Business rules (all enforced server-side in `app/results.php`)
Valid term (1-3) → session 2022-2027 → term configured & active → student enrolled that session → class approved by its class teacher (and released, if Settings → admin release is chosen) → fee rule (no balance may be outstanding) → prior unlock (never charged twice) → scratch code. The PDF download uses the identical check. Scratch codes are single-use, stored as HMAC hashes, rate-limited; purchased codes are issued only after Paystack verification (amount/currency/reference checked) and are idempotent across callback + webhook.

## Assumptions you should confirm
* Assessment structure defaults to **CA (40) + Exam (60)** and an A-F scale (70/60/50/45/40). Change in Grading Setup. Totals use only *active* components.
* Fee gating default: only fees for the **selected term/session** block results. Alternatives in Settings.
* Fees marked "whole session" block every term in that session until paid.
* Class position = rank by **average** of approved subject totals among classmates; shown only with ≥2 ranked students.
* Student login = admission number + password. Passwords are reset by staff (no email reset, shared-host mail is unreliable). New/reset passwords force a change at first login.
* The original "Assignments" menu/stat was removed because no such feature was specified.

## Testing
`SCHOOL_CONFIG=/path/test_config.php php tests/run.php` against a **throwaway** DB runs the gate, fee, grading, scratch-code and crypto tests. Manual checklist: see `docs/TESTING.md`.

## Backups
Back up the database and `uploads/` before every update. `database/schema.sql` only uses `CREATE TABLE IF NOT EXISTS`; future changes should ship as numbered migration files.

## Departments & per-student subjects (added later)
* **Classes & Arms → Departments:** create Science, Commercial, Arts, etc.
* **Student record / Bulk action on the Students list / CSV `department` column:** give each student a department.
* **Subjects → Assign:** choose "All students in the class (core)" for subjects everyone takes, or a department for stream-only subjects (e.g. Physics → Science).
* **Student record → "Subjects this student offers":** remove any single subject for one student (reason required). Blocked once marks exist for that subject. Restorable.
* Teachers only see (and must mark) students who actually take their subject; the student portal shows only their own subjects.
* **Existing installs:** back up, then run `php database/migrate_001_departments.php` once.

## Class teachers, approval and the report sheet (added later)
* **Teachers & Links → Class teachers:** assign one class teacher per class (or per arm) per session. Without one, that class can never be approved.
* **Teacher area → Class teacher duties → Compile:** shows every subject's submission status and returns a subject to its teacher if needed. Approval is allowed only when (1) every subject any student offers is submitted, (2) every student has a mark in each of their subjects, (3) attendance and a remark exist for every student. Approval locks the class; only an administrator can reopen it (reason required, audited).
* **Result sheet:** header with logo/photo, student block, subject table (CA/Exam/Total, **Previous Term**, **Cumulative Average = (previous + current) / 2**, grade, remark), summary strip, remarks, grading key, signature lines. Previous/cumulative columns are blank in First Term. For Third Term "previous" means Second Term; if your school averages all three terms instead, send a sample report card and the formula will be adjusted.
* **PDF:** students who can view a result get a *Download PDF* button; it is generated on your server (no external library).
* **Principal remark:** Admin → Principal Remarks (optional). Class-teacher remark and attendance come from the class teacher.
* **Existing installs:** back up, then `php database/migrate_002_class_teachers.php`. Results previously "approved" the old way are not auto-approved; have class teachers approve.

## Paystack on localhost
1. Paystack dashboard → Settings → API Keys & Webhooks → copy the **Test** secret and public keys into `config/config.local.php`.
2. The student needs an email address (Settings page) because Paystack requires one.
3. XAMPP/Windows SSL error ("certificate problem" in `storage/logs/php-error.log`): download `https://curl.se/ca/cacert.pem`, save it, and set `'curl_cainfo' => 'C:/xampp/php/extras/ssl/cacert.pem'` in the config.
4. Webhooks cannot reach localhost. The callback page still confirms payments; use *Re-verify* on the Payments page for any left pending.

## Fees: how balances work
Balance = fees billed to the student (their class, their session/term) − verified payments **against those same fees**. The offline form now only offers fees that apply to the chosen student, shows the balance first, and refuses amounts above it. Payments list marks any older payment attached to a non-matching fee as "Not applied".
