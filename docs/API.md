# Internova V2 API specification

Same-origin session cookie. GET returns JSON for `/api/*`; POST uses FormData with `X-CSRF-Token` from the HTML meta tag. Responses include `message`, optional `redirect`; dashboard/filter/list have their own payload. Errors: 401 unauthenticated/invalid credentials, 403 role or CSRF, 404 out-of-scope/missing record, 409 conflict, 422 invalid input, 429 rate limit, 500 server failure. No GET changes application records apart from security/rate counters.

| Method / route | Role | Inputs / result |
|---|---|---|
| POST /api/register | public | name,email,password; student only |
| POST /api/login | public | email,password; session and redirect |
| POST /api/logout | any session | clears session identity |
| GET /api/dashboard | all | scoped students, logs, reports, milestones, server_time, server_date; admin users,audit,security |
| GET /api/students | mentor/admin | q (name/email/agency), risk, mentor (id or 0); scoped students |
| POST /api/clock-in | student | server timestamp |
| POST /api/clock-out | student | server timestamp |
| POST /api/submit-log | student | id,tasks |
| POST /api/review-log | mentor/admin | id,status approved/rejected,feedback |
| POST /api/upload | student | week_start,title,report PDF |
| POST /api/grade | mentor/admin | id,grade,feedback |
| POST /api/save-user | admin | id=0 for create; name,email,password,active,role for new accounts |
| POST /api/placement | admin | student_id,mentor_id,agency,required_hours,start_date,end_date |
| POST /api/correct-log | admin | id,clock_in,clock_out,tasks,reason |
| GET /api/milestones | all | scoped milestone assignments and submission metadata |
| POST /api/milestone-create | mentor/admin | student_id,title,description,due_date |
| POST /api/milestone-edit | admin | assignment id,title,description,due_date,reason |
| POST /api/milestone-submit | student | assignment id,notes,report PDF; resubmission only if rejected |
| POST /api/milestone-review | mentor/admin | assignment id,status approved/rejected,grade 0–100,feedback; mentor pending only |
| GET /reports/{id} | scoped | weekly PDF attachment |
| GET /milestone-files/{id} | scoped | milestone PDF attachment by assignment id |
| GET /export | mentor/admin | scoped student CSV |
| GET /pdf/{type} | all | summary/dtr/weekly/evaluations; optional student_id; scoped PDF attachment |

Limits: API 120/minute per account+IP; login 8/minute per IP; registration 10/hour per IP. Limit responses include Retry-After. File size maximum 5 MiB, MIME application/pdf, .pdf extension and %PDF- header. Private downloads check role and record ownership.
