# Internova V2 — Software Requirements Specification

## Scope
ICT 07 Option C. Centralized internship and capstone management with student, mentor and administrator roles. The application is intended for local project demonstration and can be adapted for institutional deployment after review.

## Functional requirements
- Student self-registration, login/logout; admin creates mentor/student accounts and edits profiles, resets passwords, activates/deactivates users. Account roles fixed after creation. Admin assigns agency, dates, mentor and required hours.
- Student clocks in and out using server time, submits tasks, uploads weekly PDF, sees approved and pending time, feedback and progress. One daily attendance shift and one weekly report per student. Mentor reviews only assigned trainees; admin can correct hours and log reason. Corrected hours return to pending.
- Mentor/admin assign capstone milestone with title, requirements, deadline and student. Student uploads a PDF and notes; mentor approves/rejects/grades and provides feedback. Rejection permits resubmission. Admin can correct deadline/requirements and evaluations, with audit entry. Milestone progress is separate from attendance hours.
- Server-side scoped AJAX directory filtering by name/email/agency, risk and mentor (admin selector), risk status based on approved hours and elapsed dates. Chart.js shows dynamic data from dashboard endpoint; offline fallback. Student overview refresh every 20 seconds when visible.
- PDF generation: student progress, DTR, weekly register, evaluations; mentor/admin can select scoped student or all. CSV summary for mentor/admin. Use FPDF if installed; native fallback otherwise.
- Bootstrap responsive navigation (Offcanvas on mobile), modal forms, Toast feedback, Cards, custom CSS variables and HTML5 validation. Server repeats input checks.
- Persistent API rate-limiting and security logging; administrative and review audit history. Access denial and rate limit events record actor if known, route, timestamp and IP. No passwords or file contents in security logs.

## Non-functional requirements
PHP 8.1+, MySQL/MariaDB InnoDB, PDO native prepared statements, separated templates/controller/repository/middleware, `.env` isolation, session-based RBAC, per-record scoping, password bcrypt, CSRF, output escaping, private PDF storage. At least 3 async core actions and 375/768/1200 responsive widths. Chart.js CDN needs network access. Reports validate extension, MIME, PDF signature and size; malware scanning and HTTPS must be added/configured before a public production deployment. Git repository must exclude secrets and files containing real student data.

## Assumptions
Default 500 hours configurable; one shift/day; no automatic meal break deduction; no school calendar modelling. Risk is a heuristic, not official policy. Late milestone submissions accepted for review. One submission retained per assignment, rejected PDF replaced on resubmission. Basic reports are not official certified forms. The institution determines grading policy and required hours.
