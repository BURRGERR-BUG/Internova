# Internova V2 relational schema / ERD

All tables use InnoDB. Student and mentor identities reside in users, not repeated in each log. Report metadata and storage identifiers are separated from binary files. The following Mermaid diagram renders in GitHub or Mermaid-capable Markdown viewers.

```mermaid
erDiagram
 USERS ||--o| PLACEMENTS : student
 USERS o|--o{ PLACEMENTS : mentor
 USERS ||--o{ DAILY_LOGS : trainee
 USERS o|--o{ DAILY_LOGS : reviewer
 USERS ||--o{ REPORTS : trainee
 USERS o|--o{ REPORTS : reviewer
 USERS ||--o{ AUDIT_LOGS : actor
 USERS ||--o{ MILESTONES : creator
 MILESTONES ||--o{ MILESTONE_ASSIGNMENTS : defines
 USERS ||--o{ MILESTONE_ASSIGNMENTS : trainee
 MILESTONE_ASSIGNMENTS ||--o| MILESTONE_SUBMISSIONS : current_submission
 USERS o|--o{ MILESTONE_SUBMISSIONS : reviewer
 USERS o|--o{ SECURITY_LOGS : actor
 USERS {
 int id PK
 varchar name
 varchar email UK
 varchar password_hash
 enum role
 bool active
 }
 PLACEMENTS {
 int student_id PK, FK
 int mentor_id FK
 varchar agency
 int required_hours
 date start_date
 date end_date
 }
 DAILY_LOGS {
 int id PK
 int student_id FK
 date work_date
 datetime clock_in
 datetime clock_out
 text tasks
 enum status
 int reviewer_id FK
 varchar feedback
 }
 REPORTS {
 int id PK
 int student_id FK
 date week_start
 varchar title
 char storage_name UK
 varchar original_name
 int size_bytes
 enum status
 decimal grade
 int reviewer_id FK
 varchar feedback
 }
 AUDIT_LOGS {
 bigint id PK
 int actor_id FK
 varchar action
 varchar target
 varchar details
 varchar ip_address
 timestamp created_at
 }
 MILESTONES {
 int id PK
 int creator_id FK
 varchar title
 text description
 date due_date
 }
 MILESTONE_ASSIGNMENTS {
 int id PK
 int milestone_id FK
 int student_id FK
 }
 MILESTONE_SUBMISSIONS {
 int assignment_id PK, FK
 char storage_name UK
 varchar original_name
 int size_bytes
 text notes
 enum status
 decimal grade
 varchar feedback
 int reviewer_id FK
 }
 API_RATE_LIMITS {
 char bucket_key PK
 bigint window_start
 int hits
 }
 SECURITY_LOGS {
 bigint id PK
 int actor_id FK
 varchar action
 varchar route
 varchar ip_address
 timestamp created_at
 }
```

`database_seed.sql` / `database_upgrade.sql` are the authoritative DDL including all timestamps, unique constraints and indexes. Unique pairs: daily_logs(student_id, work_date), reports(student_id, week_start), milestone_assignments(milestone_id, student_id). API bucket keys represent independently scoped counters, not user identities; security actor is nullable for guests. Derived duration, approved totals, risk and milestone progress are computed, not stored as redundant attributes. Agency is a placement text field; no separate agency master data is assumed. The schema is designed for 3NF with these functional dependencies.
