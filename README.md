# Internova V2 — Internship and Capstone Tracking System

ICT 07, Option C. PHP 8.1+ native OOP/MVC, PDO, MySQL/MariaDB (InnoDB), HTML5, local Bootstrap 5, Vanilla JS Fetch API and Chart.js. Royal Indigo & Violet theme. This complete source package is an upgrade of OJT Manager, not a second unrelated application.

## Existing installation (preserve accounts and data)

1. Stop the PHP server with Ctrl+C. Back up your entire old project folder, including its `.env`, `storage/`, and `.git/` if present. In phpMyAdmin select `ojt_manager` → Export → Quick → SQL → Export; keep the backup private and outside the project/repository.
2. Extract this ZIP. Open the extracted `internova-final` folder. Either copy its supplied files into the existing project folder (overwrite supplied source files only), or run from the new folder after copying your old `.env` and ALL contents of old `storage/` into it. If you have other custom source changes, merge them using VS Code Compare rather than silently overwrite them. Keep `.git/` if you are preserving repository history. The supplied ZIP contains no actual `.env` or private reports.
3. In XAMPP start MySQL and Apache. Visit http://localhost/phpmyadmin/. Click your EXISTING database `ojt_manager` (or your actual database named in `.env`) before clicking Import. Select `database_upgrade.sql` from this package, then Go. This creates five additional tables; it does not drop tables, delete data, change passwords, or recreate users. Re-running it is safe for the original schema. Do not import a backup or seed file over your existing database.
4. Open your upgraded folder in VS Code. Keep existing `.env` values. In Terminal → New Terminal (PowerShell), run the check command in section 3 below. Existing administrator credentials still work; do NOT run setup again unless no administrator exists.

## Fresh installation (only if you have no existing project database)

1. Install VS Code, XAMPP, Git. Start MySQL and Apache in XAMPP. Use PHP 8.1+ with `pdo_mysql`, `fileinfo`, `iconv` and `session` enabled.
2. In phpMyAdmin import `database_seed.sql` from this ZIP. It creates `ojt_manager` with all ten tables. If CREATE DATABASE permission is unavailable, create the database via an authorized account first.
3. In VS Code open the `internova-final` folder containing this README. PowerShell:

```powershell
Copy-Item .env.example .env
& 'C:\xampp\php\php.exe' backend/setup.php
```

The setup script prints a randomly generated administrator password for `admin@ojt.local`. Save it privately and change it through User accounts. It will not overwrite an existing account. For local default XAMPP, `.env` contains DB_HOST=127.0.0.1, DB_PORT=3306, DB_NAME=ojt_manager, DB_USER=root, DB_PASSWORD= (blank). Adjust if your setup differs. Never publish root credentials or real `.env`.

## 3. Check and run — required before opening the website

**Important:** Internova is a PHP and MySQL application. Every user running a local copy on their laptop must start the PHP server before opening the website. Opening a PHP file directly, using VS Code Live Server, or opening localhost without the correct server may result in a 404 or connection error.

1. Start MySQL in XAMPP (and Apache if you need phpMyAdmin). Complete the existing or fresh database setup above first.
2. Open the main project folder containing this README and the `backend` folder in VS Code. Select Terminal → New Terminal (PowerShell).
3. If PHP is available on PATH, verify the installation and run the checks:

```powershell
php -v
php backend/check.php
php tests/smoke.php
```

4. Start the PHP server using the following command (recommended when `backend/public` exists):

```powershell
php -d upload_max_filesize=5M -d post_max_size=8M -S 127.0.0.1:8000 -t backend/public backend/index.php
```

If your local project copy does not have a `backend/public` folder, you can use the following local-development command from the main project folder instead:

```powershell
php -S 127.0.0.1:8000 -t backend backend/index.php
```

The `backend/index.php` argument is the application's router. Do not omit it. The fallback command uses a broader document root and PHP's default upload limits; use the recommended public document root for the intended setup. Never expose the development server to the internet.

If PHP is not on PATH and XAMPP is installed at `C:\xampp`, use these commands instead for the recommended setup:

```powershell
& 'C:\xampp\php\php.exe' backend/check.php
& 'C:\xampp\php\php.exe' tests/smoke.php
& 'C:\xampp\php\php.exe' -d upload_max_filesize=5M -d post_max_size=8M -S 127.0.0.1:8000 -t backend/public backend/index.php
```

If XAMPP is installed elsewhere, substitute its PHP path. If using the fallback command, substitute the same PHP executable path for `php` as needed.

5. Once the terminal reports that the PHP development server has started, open http://127.0.0.1:8000/ in your browser. Press Ctrl+F5 after upgrading. Keep the terminal and MySQL running while using Internova. Use Ctrl+C to stop the server. Apache is for phpMyAdmin in this local setup, not the application port.

`check.php` checks PHP extensions, database connectivity, all required tables, active admin and writable private storage. A failure means fix the environment before proceeding. `tests/smoke.php` checks basic authorization, CSRF, password hashing and the native PDF fallback (not integration tests).

**For other laptops:** Each laptop running a downloaded or cloned copy must complete its own local PHP and database setup and start its own server. The localhost address is not a shared public website. A shared online website requires separate PHP/MySQL hosting and production configuration.

## 4. FPDF library (recommended for the extra-credit reporting engine)

A dependency-free PHP PDF fallback is included so reports work even without Composer. For the guideline's named PHP reporting library, install Composer from https://getcomposer.org/download/ (choose XAMPP PHP when prompted). In the project terminal run:

```powershell
composer install
& 'C:\xampp\php\php.exe' backend/check.php
```

Enable any PHP extension Composer reports missing (e.g. gd/zlib if required by the resolved version) in XAMPP's php.ini, then reopen the terminal. The check should report `PASS FPDF installed`. FPDF then automatically replaces the basic report generator. Composer downloads are not bundled; internet is required to install it. Keep composer.lock after installation and commit it; do not commit vendor/. PDF core-font output transliterates characters outside Windows-1252; CSV remains UTF-8. These generated records are system summaries, not institution-certified DTR forms. Chart.js is loaded from the CDN, so use internet for the actual interactive charts; an offline progress display is included.

## 5. Demonstration workflow

1. Student registers, signs in, clocks in and out, submits tasks in Daily logs, and submits a valid weekly PDF (Monday, max 5 MB).
2. Admin signs in with existing/generated credentials. User accounts → New account → Mentor, create a mentor with a private unique password. Student progress → Edit placement, assign mentor/agency/required hours/start and end dates. Roles remain fixed after creation; the public registration form creates students only.
3. Mentor signs in, opens Student progress, searches names/agencies and filters risk. Reviews pending daily logs, grades weekly reports, and opens Capstone milestones → Assign milestone. Select assigned student, title, requirements, deadline.
4. Student opens Capstone milestones → Submit PDF; attach PDF and notes. Mentor opens Evaluate → approve or reject, enter grade 0–100 and feedback. Rejected work may be resubmitted; overdue submissions are accepted for mentor review. Approved milestones cannot be replaced by students. Admin can edit milestone metadata with an audit reason or revise an evaluation. One milestone assignment is created per selected student; use the form again for another student.
5. Admin corrects incorrect attendance (returns it to pending approval), edits account details, resets passwords, reviews security and audit logs. Only approved attendance counts. Student dashboard refreshes its data every 20 seconds while overview is visible, in addition to immediate action refreshes.
6. Generate reports → choose student scope (mentor/admin only) → download progress summary, DTR, weekly report register, or evaluation PDF. CSV export remains available to mentors/admins. Students see only their own records; mentors only assigned students.
7. On mobile, open the hamburger menu and choose a section; the Bootstrap Offcanvas closes automatically. Bootstrap Toast and Card components are used. Student filters request server JSON using Fetch and prepared SQL; calculated risk is filtered server-side after aggregation.

## 6. Technical details

Five original tables remain unchanged; five new normalized tables support milestones and security. Attendance has one shift per Philippine date; approved minutes are aggregated via PDO and SQL TIMESTAMPDIFF/SUM. Default target 500 hours is configurable, not official school policy. Risk is a project assumption: expected percentage is elapsed calendar days / scheduled days; at risk if trailing by more than 15 percentage points or the end date is reached before completion. It does not account for workday calendars. Milestone completion counts approved assignments independently of OJT hours.

Database-backed fixed-window rate limits: 120 API requests/minute per account+IP (guest+IP for anonymous), 8 login requests/minute per IP across sessions, 10 registration requests/hour per IP. 429 includes Retry-After. First limit exceedance, authentication/access denials, and successful administrator mutations are logged with timestamp and IP; controller audit logs contain detailed administrative/review actions. IP uses REMOTE_ADDR, not untrusted proxy headers. Shared NATs may share login limits. This is a local-project control, not a production DDoS defense. Establish retention/monitoring policies before real deployment.

Security includes server-side role checks, record scoping, CSRF headers, escaped text, bcrypt, prepared PDO, private PDF storage and file MIME/signature/size validation. PDF checks are not antivirus scanning. Production requires HTTPS, server configuration with only backend/public exposed and routing through backend/index.php, restricted storage, least-privilege DB credentials, backups and security review. Do not expose the development server or private records to the internet.




## 7. Validation status

PHP and JavaScript syntax checked; PHP smoke checks passed; native multipage PDF verified with PDF tools. Browser interface tested with mock JSON: all three roles, filter response rendering, milestone dialogs, report links, mobile Offcanvas, Toast and responsive widths 375/768/1200. No live MySQL driver/server or FPDF package was available in the creation environment; database writes, actual authorization endpoints, rate-limit SQL, installed FPDF and live Chart.js must be verified in your local XAMPP environment. Follow `docs/TEST_PLAN.md`. Example screenshots use illustrative records, not your data. No claim of full integration success or guaranteed grade is made.
