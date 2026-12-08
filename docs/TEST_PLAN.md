# Local acceptance tests (perform before defense)

Use a test database/accounts and sample PDFs only. Backup existing records. In VS Code run `backend/check.php` and `tests/smoke.php` first. Use browser DevTools Network on your own machine to verify status codes, JSON and Fetch requests (not full page reloads).

| Test | Expected result |
|---|---|
| Register student and duplicate email | First succeeds; duplicate 409; no public admin/mentor registration |
| Log in as all three roles | Correct navigation and role, hashed passwords in DB |
| Wrong password | 401 and security log; correct login still works within limit |
| Request protected dashboard logged out | Redirect to /login; API 401 |
| Student POST to admin or mentor action (valid token) | 403; no record changes |
| Mutation without CSRF | 403; no record changes |
| Use second mentor/student to request another student's PDF or milestone | 404; no data disclosed |
| Name/tasks such as `<script>alert(1)</script>` | Displayed as literal text, never executed |
| Search with quotes or SQL metacharacters | No injection; only expected search results |
| Clock in twice | Second attempt 409; no duplicate |
| Clock out, submit tasks, mentor approves | Pending first; approved minutes counted only after approval |
| Admin correct approved timestamps | Valid correction pending; audit entry; reapprove; reject invalid/future or >24h shift |
| Weekly PDF with valid header and Monday | Accepted; duplicate week rejected |
| Non-PDF renamed .pdf or oversized PDF | 422 or PHP upload-size rejection; no usable stored record |
| Mentor grades weekly report | Student sees grade and feedback; >100 rejected |
| Assign milestone to own trainee | Appears on assigned student; second student cannot see it |
| Student submits valid PDF and notes | Pending; mentor can download and grade |
| Reject milestone; student resubmits; approve | Rejected is replaceable; approved cannot be resubmitted; progress updates |
| Admin edits milestone with reason | Updated title/deadline; audit and security entries |
| Student directory search / risk / mentor filter | GET /api/students with query; table updates without reload |
| Generate each PDF, select another student as mentor | Only assigned scope; unauthorized student_id denied; PDF opens and contains matching records |
| CSV export | Opens in spreadsheet; correct scoped records, formula-like cells protected |
| 9 failed login attempts in same fixed minute from same local IP (test only) | Ninth request 429 with Retry-After; new browser session does not bypass DB IP limit; wait until window expires |
| Admin security logs | Shows denied/limited requests and successful admin actions |
| 375 / 768 / 1200 px | No whole-page horizontal scroll; tables can scroll inside wrapper; mobile Offcanvas opens/closes |
| Chart.js with network available | Interactive doughnut/bar chart with real API values; fallback only when CDN unavailable |
| Git status | `.env`, storage PDFs, backups excluded; composer.lock committed if installed |

Record expected/actual results and screenshots from your real system. Check the milestone, rate limit, and report tables in phpMyAdmin. Do not report tests as passed until actually performed. A code syntax check does not prove SQL or endpoint behavior.
