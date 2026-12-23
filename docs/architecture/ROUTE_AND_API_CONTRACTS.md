# SafeClick — Route & API Contract Specifications

**Security Baseline**: Every route enforces HTTPS (production), CSRF tokens on state-changing requests (`POST`, `PUT`, `PATCH`, `DELETE`), server-side `FormRequest` validation, strict RBAC middleware, and resource ownership Policy checks (`FR-02`).

---

## 1. Middleware Groups

| Alias | Purpose |
| :--- | :--- |
| `web` | Encrypted cookies, session, CSRF verification, security headers (`X-Frame-Options`, `X-Content-Type-Options`, CSP) |
| `auth.active` | Ensures authenticated user exists and `users.status === 'active'` |
| `role:admin\|teacher\|student` | Enforces role membership (`403 Forbidden` on mismatch) |
| `throttle:auth` | Rate limit on login & password reset (e.g., 5 attempts / minute per email+IP) |
| `throttle:exam-write` | Generous authenticated burst limit on autosave & event logging |

---

## 2. Public & Authentication Routes

| Method & URI | Controller Action | Middleware | Purpose | FR |
| :--- | :--- | :--- | :--- | :--- |
| `GET /` | `LandingController@index` | `web` | Public landing & technical requirements overview | `NFR-04` |
| `GET /login` | `LoginController@show` | `web`, `guest` | Render login form | `FR-01` |
| `POST /login` | `LoginController@authenticate` | `web`, `guest`, `throttle:auth` | Verify credentials, regenerate session, redirect | `FR-01` |
| `POST /logout` | `LoginController@logout` | `web`, `auth` | Invalidate session & regenerate CSRF token | `FR-01` |
| `GET /forgot-password` | `PasswordResetController@requestForm` | `web`, `guest` | Request reset email | `FR-01` |
| `POST /forgot-password` | `PasswordResetController@sendLink` | `web`, `guest`, `throttle:auth` | Issue single-use hashed token | `FR-01` |
| `GET /reset-password/{token}` | `PasswordResetController@resetForm` | `web`, `guest` | Render new password form | `FR-01` |
| `POST /reset-password` | `PasswordResetController@reset` | `web`, `guest`, `throttle:auth` | Validate token & update `password_hash` | `FR-01` |

---

## 3. Admin Routes (`/admin/*`, Middleware: `web`, `auth.active`, `role:admin`)

| Method & URI | Purpose | Validation / Security Notes | FR |
| :--- | :--- | :--- | :--- |
| `GET /admin/dashboard` | Admin overview & real SQL summary metrics | Aggregated counts & active attempts | `FR-19` |
| `GET /admin/users` | Paginated, filterable user directory | Filter by role/status/search | `FR-03` |
| `POST /admin/users` | Create user account | Unique email, role enum, password policy, audit log | `FR-03`, `FR-20` |
| `PUT /admin/users/{user}` | Update user profile, role, or active status | Blocks deactivating/demoting sole active Admin | `FR-03`, `FR-20` |
| `GET /admin/academic` | Manage subjects, domains, topics, classes, groups | Consolidated hierarchy & enrollments | `FR-04` |
| `POST /admin/subjects` / `PUT /admin/subjects/{subject}` | Create/update/archive subject | Unique name; blocks delete if referenced | `FR-04` |
| `POST /admin/domains` / `POST /admin/topics` | Create/update/archive domains & topics | Valid parent FK | `FR-04` |
| `POST /admin/classes` / `POST /admin/classes/{class}/enroll` | Create class & enroll students | Validates teacher role & student role | `FR-04` |
| `POST /admin/groups` / `POST /admin/groups/{group}/members` | Create student group & manage members | Deduplicated membership | `FR-04` |
| `GET /admin/audit-logs` | Searchable immutable audit trail | Filter by actor, action, date range | `FR-20` |
| `GET /admin/settings` / `PUT /admin/settings` | Manage `system_settings` (timezone, retention, defaults) | Typed setting validation + audit log | `NFR-07`, `FR-20` |
| `GET /admin/reports` / `GET /admin/reports/export.csv` | System-wide analytics & authorized CSV export | Formula-safe CSV | `FR-18`, `FR-19` |

---

## 4. Teacher Routes (`/teacher/*`, Middleware: `web`, `auth.active`, `role:teacher`)

| Method & URI | Purpose | Validation / Security Notes | FR |
| :--- | :--- | :--- | :--- |
| `GET /teacher/dashboard` | Teacher overview, upcoming exams & grading queue | Scoped to `created_by = auth.id` | `FR-19` |
| `GET /teacher/questions` | List/filter teacher's questions | Filter by topic, difficulty, type, status | `FR-05` |
| `POST /teacher/questions` | Create question + options | Validates MCQ option count (2–6) & correct flag | `FR-05` |
| `PUT /teacher/questions/{question}` | Update question (creates new `question_version` if used) | Policy checks ownership | `FR-05` |
| `PATCH /teacher/questions/{question}/archive` | Soft-archive question | Preserves historical versions | `FR-05` |
| `GET /teacher/questions/import` | Show import UI & template link | | `FR-06` |
| `GET /teacher/questions/template.csv` | Download documented CSV import template | Static column headers + example row | `FR-06` |
| `POST /teacher/questions/import` | Upload CSV/XLSX & generate validation preview | Extension, MIME, size <= 5MB; stored outside `public/` | `FR-06` |
| `POST /teacher/questions/import/commit` | Commit validated rows from preview | DB transaction + `imports` & `audit_logs` | `FR-06`, `FR-20` |
| `GET /teacher/exams` | List teacher's exams | Scoped to owner | `FR-07` |
| `POST /teacher/exams` | Create exam with manual or rule-based selection | Validates UTC window, duration, pool sufficiency | `FR-07`, `FR-20` |
| `PUT /teacher/exams/{exam}` / `POST /teacher/exams/{exam}/publish` | Update draft or publish exam | Requires `>= 1` question to publish | `FR-07` |
| `POST /teacher/exams/{exam}/assign` | Assign exam to class, group, or students | Ownership policy + deduplication | `FR-08` |
| `GET /teacher/exams/{exam}/attempts` | Monitor live/completed attempts & activity logs | Scoped to exam owner | `FR-12`, `FR-17` |
| `GET /teacher/attempts/{attempt}` | View attempt responses & `activity_logs` timeline | Ownership check | `FR-12`, `FR-16` |
| `POST /teacher/answers/{answer}/grade` | Grade written response & save `teacher_feedback` | `0 <= marks <= max_marks`; updates `results` | `FR-16` |
| `POST /teacher/exams/{exam}/recalculate` | Recalculate exam results after key/mark edits | Audited transaction (`SRS §5.10`) | `FR-15`, `FR-16` |
| `POST /teacher/exams/{exam}/release` | Release graded results to students | Sets `released_at` + audit log | `FR-17`, `FR-20` |
| `GET /teacher/exams/{exam}/analytics` | Exam score distribution & question item stats | Real SQL aggregations for Chart.js | `FR-19` |
| `GET /teacher/exams/{exam}/results/export.csv` | Export authorized exam results as CSV | Formula-injection safe (`'`), audited | `FR-18`, `BR-09` |
| `GET /teacher/exams/{exam}/results/export.xlsx` | Optional XLSX export (if `PhpSpreadsheet` installed) | Returns `501` / hidden if library disabled | `FR-18` |

---

## 5. Student & Attempt Engine Routes (Middleware: `web`, `auth.active`, `role:student`)

| Method & URI | Purpose | Request / Response Contract | FR |
| :--- | :--- | :--- | :--- |
| `GET /student/dashboard` | Student overview & recent released results | Scoped to `auth.id` | `FR-17` |
| `GET /student/exams` | List assigned exams with computed availability | Server UTC window & attempts count | `FR-09`, `BR-01` |
| `GET /student/exams/{exam}/instructions` | Pre-exam rules, technical check & readiness form | Policy verifies assignment | `FR-09` |
| `POST /student/exams/{exam}/start` | Start new attempt or resume active attempt | Checks assignment, UTC window, attempt limit; redirects to Exam Room | `FR-09`, `FR-11` |
| `GET /attempts/{attempt}` | Render distraction-minimized Exam Room shell | Policy: `attempt.student_id == auth.id` | `FR-09`, `FR-11` |
| `GET /attempts/{attempt}/questions` | JSON payload of frozen questions/options + saved answers | **Contract**: Omits `is_correct`, `explanation`, `rubric_text`; includes `server_now_utc`, `effective_end_utc`, `remaining_seconds` | `FR-09`, `BR-02`, `BR-03` |
| `POST /attempts/{attempt}/answers` | Autosave single answer | **Req JSON**: `{attempt_question_id, selected_option_id\|selected_option_ids\|answer_text, client_seq}` -> **200 JSON**: `{saved_at_utc, client_seq, remaining_seconds}` (or `409` if expired/finalized) | `FR-10`, `BR-05` |
| `POST /attempts/{attempt}/events` | Record Secure Exam Mode event | **Req JSON**: `{event_type, details}` -> **201 JSON**: `{logged: true, event_time_utc}` | `FR-12`, `FR-13` |
| `POST /attempts/{attempt}/submit` | Finalize attempt transactionally & auto-score MCQs | Idempotent under `FOR UPDATE` lock; redirects or returns `{status, submitted_at_utc, redirect_url}` | `FR-14`, `FR-15`, `BR-06` |
| `GET /attempts/{attempt}/confirmation` | Submission confirmation & status page | Shows pending review vs. awaiting release | `FR-14`, `FR-17` |
| `GET /student/results` | List student's own released results & attempt history | Filters `released_at IS NOT NULL` | `FR-17` |
| `GET /student/results/{attempt}` | View released score, feedback (and review if enabled) | `403` if not owner or not released | `FR-17` |
| `GET /student/profile` | View student profile & enrolled classes | Read-only academic summary | `FR-04` |
