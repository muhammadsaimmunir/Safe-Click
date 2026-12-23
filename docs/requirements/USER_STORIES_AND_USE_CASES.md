# SafeClick — User Stories & Use-Case Specifications

**Project**: SafeClick — Secure Online Examination & Assessment Platform  
**Authoritative Baseline**: [SRS.md](SRS.md)

---

## Part A: User Stories & Acceptance Criteria

### Epic 1: Authentication, RBAC & Account Governance (`FR-01`–`FR-03`, `FR-20`)

- **`US-01` — Secure Login & Logout** (`FR-01`, Priority: Must / P0)
  - *As a* registered user (Admin, Teacher, or Student), *I want to* log in with my email and password and log out cleanly *so that* my account and exam data remain protected.
  - **Acceptance Criteria**:
    - **Given** valid active credentials and a valid CSRF token, **When** I submit `POST /login`, **Then** my session ID regenerates, I am redirected to my role dashboard, and no password/hash leaks in responses.
    - **Given** 5 consecutive failed logins for an email/IP within the rate-limit window, **When** a 6th attempt occurs, **Then** the server returns HTTP `429` / temporary lockout notice and logs a lockout audit event.
    - **Given** a deactivated account (`status = inactive`), **When** login is attempted, **Then** access is denied with a generic error message.

- **`US-02` — Role-Based Route & Data Isolation** (`FR-02`, Priority: Must / P0)
  - *As a* platform security owner, *I want* every endpoint and view strictly guarded by role and ownership checks *so that* users cannot access unauthorized panels or other users' records.
  - **Acceptance Criteria**:
    - **Given** a Student session, **When** requesting `/admin/*` or `/teacher/*` or another student's `/attempts/{id}/*`, **Then** the server returns `403 Forbidden`.

- **`US-03` — Admin User Management** (`FR-03`, `FR-20`, Priority: Must / P0)
  - *As an* Administrator, *I want to* create, edit, deactivate/reactivate, and assign roles to accounts *so that* only authorized staff and students use the platform.
  - **Acceptance Criteria**:
    - **Given** an Admin submits a new user with a unique email and valid role, **When** saved, **Then** the password is stored securely hashed, the user appears in the directory, and `audit_logs` records `user_created`.
    - **Given** an Admin attempts to deactivate their own sole active Admin account, **When** submitted, **Then** the server rejects the action with a clear validation error.

---

### Epic 2: Academic Structure & Question Bank (`FR-04`–`FR-06`)

- **`US-04` — Manage Subjects, Domains, Topics & Classes** (`FR-04`, Priority: Must / P0)
  - *As an* Administrator, *I want to* manage subjects, domains, topics, classes, and student enrollments *so that* questions and exam assignments are organized cleanly.
  - **Acceptance Criteria**:
    - **Given** valid subject/topic/class inputs, **When** created or updated, **Then** duplicate names within the same scope are rejected and student enrollments persist in `class_students`.

- **`US-05` — Create, Edit & Archive Questions** (`FR-05`, Priority: Must / P0)
  - *As a* Teacher, *I want to* create, edit, categorize, and archive MCQ and written questions *so that* I can reuse verified questions across exams.
  - **Acceptance Criteria**:
    - **Given** a single-answer MCQ with 2–6 options and exactly 1 correct option, **When** saved, **Then** the question and `question_options` persist with topic, difficulty, marks, tags, source, and explanation.
    - **Given** a question already used in an exam with started attempts, **When** edited, **Then** existing attempt snapshots remain unaltered (see SRS Section 5.9).

- **`US-06` — Download CSV Template & Bulk Import with Preview** (`FR-06`, Priority: Must / P0)
  - *As a* Teacher, *I want to* download the official CSV template, upload a CSV (or optional XLSX) file, preview valid vs. invalid rows, and confirm import *so that* malformed data never corrupts my question bank.
  - **Acceptance Criteria**:
    - **Given** a CSV with 8 valid rows and 2 invalid rows (e.g., missing `correct_option` or negative marks), **When** uploaded, **Then** the preview screen displays row-level errors for the 2 bad rows and allows importing only the 8 valid rows (or cancelling) while recording an `imports` log entry.
    - **Given** a disguised executable (`.php` renamed to `.csv`) or oversized file (`> 5 MB`), **When** uploaded, **Then** server rejects it before parsing.

---

### Epic 3: Exam Builder & Assignment (`FR-07`–`FR-08`)

- **`US-07` — Build & Configure Exam** (`FR-07`, Priority: Must / P0)
  - *As a* Teacher, *I want to* create an exam by configuring title, instructions, duration, start/end window, attempt limit, pass threshold, negative marking, and manual/random question selection *so that* assessments match course rules.
  - **Acceptance Criteria**:
    - **Given** topic, difficulty, and count constraints for random selection, **When** the teacher generates/saves the exam, **Then** the server verifies sufficient active questions exist or returns a descriptive shortfall error; `end_at <= start_at` or `duration <= 0` is rejected.

- **`US-08` — Assign Exam to Classes or Selected Students** (`FR-08`, Priority: Must / P0)
  - *As a* Teacher, *I want to* assign my exam to a class, group, or selected students *so that* only eligible students see and attempt it.
  - **Acceptance Criteria**:
    - **Given** a teacher owns an exam, **When** assigning to a class or student list, **Then** `exam_assignments` are created without duplicates; assigning another teacher's exam returns `403`.

---

### Epic 4: Student Exam Engine & Authoritative Timing (`FR-09`–`FR-10`, `FR-14`)

- **`US-09` — View Assigned Exams & Read Instructions** (`FR-09`, Priority: Must / P0)
  - *As a* Student, *I want to* see my assigned exams, availability status, and pre-exam instructions *so that* I understand duration, rules, and attempt limits before starting.
  - **Acceptance Criteria**:
    - **Given** an assigned exam outside its `[start_at, end_at)` window or with exhausted attempt limit, **When** viewing the exam card, **Then** the Start action is disabled with a clear reason (`Upcoming`, `Closed`, or `Attempts Exhausted`).

- **`US-10` — Start Attempt with Frozen Random Order & No Answer Keys** (`FR-09`, `BR-02`, `BR-03`, Priority: Must / P0)
  - *As a* Student, *I want* my exam attempt initialized securely with my assigned questions *so that* my question/option order stays consistent even if I refresh.
  - **Acceptance Criteria**:
    - **Given** an eligible student clicks **Start Exam**, **When** `POST /student/exams/{id}/start` succeeds, **Then** an `in_progress` attempt is created, its randomized question/option order is persisted, and `GET /attempts/{id}/questions` returns zero `is_correct` or `explanation` fields.

- **`US-11` — Periodic & On-Change Autosave + Reconnect Restore** (`FR-10`, Priority: Must / P0)
  - *As a* Student, *I want* my answers autosaved automatically and visibly *so that* browser refreshes or brief drops do not lose my work.
  - **Acceptance Criteria**:
    - **Given** an active attempt, **When** I select an option or type a written response, **Then** `POST /attempts/{id}/answers` saves within debounce/interval, updates the UI indicator to `Saved`, and restores saved answers plus authoritative remaining time upon page reload.

- **`US-12` — Authoritative Server Timer & Idempotent Submission** (`FR-14`, `BR-04`, `BR-06`, Priority: Must / P0)
  - *As a* Student/Teacher, *I want* exam time enforced by the server and submissions finalized cleanly *so that* clock tampering and double-submission bugs are impossible.
  - **Acceptance Criteria**:
    - **Given** `now() > effective_end`, **When** a late autosave arrives, **Then** the server rejects the answer update and triggers/returns finalization state.
    - **Given** two rapid `POST /attempts/{id}/submit` requests, **When** processed, **Then** only one `results` record is created inside a DB transaction.

---

### Epic 5: Secure Exam Mode (`FR-11`–`FR-13`)

- **`US-13` — Fullscreen Request & Page Interaction Restrictions** (`FR-11`, Priority: Must / P1)
  - *As an* Institution/Teacher, *I want* the exam room to request fullscreen on start and deter copy/paste/context-menu actions *so that* casual distractions and copying are discouraged.
  - **Acceptance Criteria**:
    - **Given** a student clicks **Start Exam** for a Secure Exam Mode assessment, **When** the exam room loads, **Then** browser fullscreen is requested on the user gesture and `copy`/`paste`/`contextmenu` events on question areas are blocked while written input remains functional.

- **`US-14` — Activity Event Logging** (`FR-12`, Priority: Must / P1)
  - *As a* Teacher, *I want* fullscreen exits, tab visibility changes, focus losses, reconnects, and detectable shortcuts logged with timestamps *so that* I can review evidence fairly.
  - **Acceptance Criteria**:
    - **Given** an active attempt, **When** `visibilitychange` (hidden) or `fullscreenchange` (exit) fires, **Then** `POST /attempts/{id}/events` records `event_type`, server `event_time`, and `details_json` in `activity_logs`.

- **`US-15` — 10-Second Interruption Overlay & User-Triggered Fullscreen Return** (`FR-13`, Priority: Must / P1)
  - *As a* Student/Teacher, *I want* a fullscreen exit to trigger a 10-second interruption screen followed by a **Return to Fullscreen** button *so that* interruptions are logged and require deliberate resumption.
  - **Acceptance Criteria**:
    - **Given** fullscreen is exited mid-exam, **When** detected, **Then** the locked overlay renders with a 10-second countdown, autosave continues for buffered changes, and after 10 seconds the student clicks **Return to Fullscreen** to re-enter fullscreen and resume.

---

### Epic 6: Evaluation, Results, Exports, Analytics & Audit (`FR-15`–`FR-20`)

- **`US-16` — Automatic MCQ Scoring** (`FR-15`, Priority: Must / P0)
  - *As a* Teacher, *I want* MCQs automatically graded on submission using server answer keys and negative marking settings *so that* objective scoring is instant and accurate.
  - **Acceptance Criteria**:
    - **Given** an MCQ-only attempt with configured marks and optional negative marking, **When** submitted, **Then** `results.objective_score` matches exact calculation floored at `0`.

- **`US-17` — Written Answer Grading, Feedback & Recalculation** (`FR-16`, Priority: Must / P1)
  - *As a* Teacher, *I want to* review written responses, enter marks and feedback, and recalculate totals *so that* descriptive exams are evaluated accurately.
  - **Acceptance Criteria**:
    - **Given** an attempt with written questions, **When** submitted, **Then** written marks stay `pending` until graded; entering valid marks (`0 <= marks <= max`) and feedback updates `results.written_score`, `total_score`, and `percentage`.

- **`US-18` — Controlled Result Release & Student Result View** (`FR-17`, Priority: Must / P0)
  - *As a* Student, *I want to* view my released scores, pass/fail status, and teacher feedback *so that* I can track my academic progress.
  - **Acceptance Criteria**:
    - **Given** `released_at IS NULL`, **When** a student views results, **Then** scores are hidden (`Awaiting Release`); once released, only the student's own released attempts appear.

- **`US-19` — Formula-Safe CSV Export (and Optional XLSX)** (`FR-18`, Priority: Must / P0)
  - *As a* Teacher, *I want to* export exam results as CSV (or optional XLSX) *so that* I can archive or import marks into institutional gradebooks safely.
  - **Acceptance Criteria**:
    - **Given** an authorized teacher exports `GET /teacher/exams/{id}/results/export.csv`, **When** downloaded, **Then** only that exam's results are exported and any student name/feedback starting with `=`, `+`, `-`, `@` is neutralized against Excel formula injection.

- **`US-20` — Real-Data Performance Analytics** (`FR-19`, Priority: Must / P1)
  - *As a* Teacher/Admin, *I want to* view Chart.js analytics for class averages, score distributions, question accuracy, and participation *so that* I can identify learning gaps.
  - **Acceptance Criteria**:
    - **Given** graded attempts exist, **When** loading analytics, **Then** Chart.js datasets reflect live SQL aggregations with zero hardcoded numbers.

- **`US-21` — System Audit Trail & Teacher Activity Review** (`FR-12`, `FR-20`, Priority: Must / P1)
  - *As an* Administrator, *I want* critical administrative and assessment actions logged in an immutable audit trail *so that* system accountability is preserved.
  - **Acceptance Criteria**:
    - **Given** role updates, imports, result releases, or score overrides occur, **When** Admin opens Audit Logs, **Then** filterable timestamped records with actor, action, and target entity are shown.

---

## Part B: Complete Use-Case Specifications (`UC-01` – `UC-16`)

| UC ID | Use Case Name | Primary Actor | Mapped FRs |
| :--- | :--- | :--- | :--- |
| `UC-01` | User Authentication & Password Reset | Admin / Teacher / Student | `FR-01`, `FR-20` |
| `UC-02` | Manage Users & Roles | Administrator | `FR-02`, `FR-03`, `FR-20` |
| `UC-03` | Manage Academic Structure & Enrollments | Administrator | `FR-04` |
| `UC-04` | Manage Question Bank (CRUD & Archive) | Teacher | `FR-05` |
| `UC-05` | Bulk Import Questions (CSV / Optional XLSX) | Teacher | `FR-06`, `FR-20` |
| `UC-06` | Create & Configure Exam (Manual & Random Selection) | Teacher | `FR-07`, `FR-20` |
| `UC-07` | Assign Exam to Class / Group / Students | Teacher | `FR-08` |
| `UC-08` | Start Exam & Initialize Attempt + Secure Exam Mode | Student | `FR-09`, `FR-11`, `BR-01`–`BR-04` |
| `UC-09` | Answer Questions, Autosave & Reconnect | Student | `FR-10`, `BR-05` |
| `UC-10` | Handle Fullscreen Exit & 10-Second Interruption | Student / System | `FR-11`, `FR-12`, `FR-13`, `BR-08` |
| `UC-11` | Submit Attempt / Server Timer Auto-Finalize | Student / System | `FR-14`, `FR-15`, `BR-06` |
| `UC-12` | Review Attempt Activity Logs | Teacher | `FR-12`, `BR-08` |
| `UC-13` | Grade Written Answers & Recalculate Results | Teacher | `FR-16`, `BR-07`, `FR-10` |
| `UC-14` | Release & View Exam Results | Teacher / Student | `FR-17`, `FR-20` |
| `UC-15` | Export Exam Results (CSV / Optional XLSX) | Teacher / Admin | `FR-18`, `FR-20`, `BR-09` |
| `UC-16` | View Analytics Dashboards & System Audit Logs | Teacher / Admin | `FR-19`, `FR-20` |

### Detailed Use-Case Specifications

#### `UC-01`: User Authentication & Password Reset
- **Actors**: Unauthenticated User -> Authenticated Admin / Teacher / Student
- **Preconditions**: User account exists in `users` with `status = active`.
- **Main Flow**:
  1. User navigates to `/login`, enters email and password, submits with CSRF token.
  2. Server validates format, checks rate-limiter bucket, queries user by email, and verifies password via `password_verify()`.
  3. Server regenerates session ID, stores minimal identity/role in session, updates `last_login_at`, and redirects to role dashboard.
  4. On logout (`POST /logout`), server invalidates session and regenerates CSRF token.
- **Alternative / Exception Flows**:
  - *A1 (Invalid credentials)*: Return generic invalid credentials message; increment rate-limit counter; log failed attempt/lockout if threshold reached.
  - *A2 (Inactive account)*: Deny access; display generic account unavailable notice.
  - *A3 (Password reset)*: User requests reset link -> single-use hashed token stored with expiry -> user sets new password meeting complexity policy.
- **Postconditions**: Authenticated session established or securely terminated.

#### `UC-02`: Manage Users & Roles
- **Actors**: Administrator
- **Preconditions**: Authenticated as Admin (`FR-02`).
- **Main Flow**:
  1. Admin opens Users directory, clicks Create User (or Edit existing).
  2. Admin supplies name, unique email, role (`admin`/`teacher`/`student`), status, and initial password (for new user).
  3. Server validates input, hashes password, persists record, and logs `user_created` / `user_role_changed` / `user_deactivated` in `audit_logs`.
- **Exception Flows**:
  - *E1*: Duplicate email rejected with field validation message.
  - *E2*: Attempt to deactivate/demote the last active Admin rejected.
- **Postconditions**: User account updated and audited.

#### `UC-03`: Manage Academic Structure & Enrollments
- **Actors**: Administrator
- **Preconditions**: Authenticated as Admin.
- **Main Flow**:
  1. Admin creates/edits `subjects`, `topics` (with `domain` & `topic_name`), and `classes` (assigned to a `teacher_id`).
  2. Admin enrolls/removes students in `class_students`.
- **Exception Flows**:
  - *E1*: Deleting a subject/topic/class linked to existing questions or exams is blocked; Admin is prompted to archive instead.
- **Postconditions**: Academic hierarchy ready for Question Bank and Exam Assignments.

#### `UC-04`: Manage Question Bank (CRUD & Archive)
- **Actors**: Teacher (or Admin overseeing)
- **Preconditions**: Authenticated as Teacher; at least one active topic exists.
- **Main Flow**:
  1. Teacher opens Question Bank, filters by subject/domain/topic/difficulty/type.
  2. Teacher selects Create Question, chooses type (Single MCQ, optional Multi-select MCQ, Short Answer, Long Answer), enters metadata, question body, marks, explanation, and options (marking correct choice(s)).
  3. Server validates fields and persists `questions` + `question_options`.
- **Alternative / Exception Flows**:
  - *A1 (Question already used in attempted exam)*: Modifying stem/options/marks creates a versioned copy or blocks destructive mutation so existing attempts remain consistent.
  - *A2 (Archive)*: Sets `status = archived`, hiding from future exam builders while preserving historical attempts.
- **Postconditions**: Question saved or archived without breaking historical integrity.

#### `UC-05`: Bulk Import Questions (CSV / Optional XLSX)
- **Actors**: Teacher
- **Preconditions**: Authenticated as Teacher; valid CSV/XLSX prepared from official template.
- **Main Flow**:
  1. Teacher downloads CSV template from Question Import screen.
  2. Teacher uploads file via `POST /teacher/questions/import`.
  3. Server checks extension, MIME type, size limit, and stores temp file outside `public/`.
  4. Parser validates headers and every row (subject/topic lookup or creation rule, difficulty enum, valid MCQ options, `correct_option`, positive marks).
  5. System renders **Import Preview** listing valid row count and row-by-row error details.
  6. Teacher confirms commit -> valid rows inserted inside a DB transaction; `imports` and `audit_logs` recorded.
- **Exception Flows**:
  - *E1 (Invalid file type/MIME or corrupt header)*: Abort immediately with actionable error message; temp file deleted.
  - *E2 (Zero valid rows)*: Commit button disabled; teacher downloads/fixes CSV.
- **Postconditions**: Valid questions committed atomically; import history logged.

#### `UC-06`: Create & Configure Exam
- **Actors**: Teacher
- **Preconditions**: Authenticated as Teacher; active questions exist in Question Bank.
- **Main Flow**:
  1. Teacher opens Exam Builder, sets title, instructions, `duration_seconds`, `start_at`, `end_at`, `attempt_limit`, `pass_threshold`, `negative_marking`, shuffle flags, Secure Exam Mode toggle, and release mode.
  2. Teacher selects questions manually and/or triggers server-side random selection by topic, difficulty, and count.
  3. Server validates rules (`start_at < end_at`, `duration > 0`, pool sufficiency), saves `exams` and `exam_questions`, and computes total marks.
- **Exception Flows**:
  - *E1*: Random pool has fewer questions than requested -> server returns shortfall details without partial broken exam.
- **Postconditions**: Exam saved in `draft` or `published` state.

#### `UC-07`: Assign Exam to Class / Group / Students
- **Actors**: Teacher
- **Preconditions**: Exam exists and belongs to Teacher.
- **Main Flow**:
  1. Teacher opens exam assignment panel, selects target classes, groups, or individual students.
  2. Server verifies teacher ownership (`exam.created_by == auth.id`), validates student/class IDs, and inserts deduplicated `exam_assignments`.
- **Exception Flows**:
  - *E1*: Exam in `draft` state warns teacher to publish before exam window starts (or prevents student visibility until published).
- **Postconditions**: Eligible students see the scheduled exam on their dashboard.

#### `UC-08`: Start Exam & Initialize Attempt + Secure Exam Mode
- **Actors**: Student
- **Preconditions**: Student authenticated, assigned to exam (`BR-01`), `start_at <= now() < end_at` (`BR-04`), completed attempts `< attempt_limit`.
- **Main Flow**:
  1. Student opens exam instructions page, reviews rules (duration, negative marking, Secure Exam Mode behavior, technical requirements), checks readiness confirmation, and clicks **Start Exam**.
  2. Client sends `POST /student/exams/{id}/start` and requests browser Fullscreen API as part of the click gesture (`FR-11`).
  3. Server checks eligibility/window/attempt limit; if an `in_progress` attempt already exists and is unexpired, resumes it; otherwise creates new `attempts` row, generates and persists frozen question/option order (`BR-03`), and returns exam room view.
  4. Exam room fetches questions via `GET /attempts/{id}/questions` (excluding `is_correct` and `explanation`, `BR-02`), displays server-synced timer, autosave badge, and applies page interaction restrictions (`copy`/`paste`/`contextmenu`).
- **Exception Flows**:
  - *E1 (Window closed or attempt limit reached)*: Server returns `403`/error notice; no attempt created.
  - *E2 (Fullscreen declined by browser/user)*: Logged as `fullscreen_denied` / triggers interruption policy notice.
- **Postconditions**: Active `in_progress` attempt persisted with server `started_at`.

#### `UC-09`: Answer Questions, Autosave & Reconnect
- **Actors**: Student
- **Preconditions**: Active `in_progress` attempt owned by Student; server `now() <= effective_end`.
- **Main Flow**:
  1. Student selects MCQ option or enters written text.
  2. UI updates save badge to `Saving...` and sends `POST /attempts/{id}/answers` (on debounced change and every 20s periodic sync).
  3. Server verifies ownership, `in_progress` status, and unexpired server timer (`BR-05`), upserts `answers` with `saved_at = now()`, and returns updated server `remaining_seconds`.
  4. If browser refreshes or reconnects after network drop, loading the exam room restores all saved `answers` and authoritative remaining time.
- **Exception Flows**:
  - *E1 (Network offline)*: JS queues unsaved changes in `sessionStorage`, shows `Offline — Retrying`, and flushes upon `online` event (`reconnect` event logged).
  - *E2 (Time expired on server)*: Server rejects new writes (`409`/`422`), triggers auto-finalization, and instructs client to redirect to submission summary.
- **Postconditions**: All valid responses reliably persisted on server.

#### `UC-10`: Handle Fullscreen Exit & 10-Second Interruption
- **Actors**: Student / Browser Exam Room
- **Preconditions**: Student is inside an active Secure Exam Mode attempt.
- **Main Flow**:
  1. Browser fires `fullscreenchange` (no longer fullscreen) or `visibilitychange` (tab hidden) / `blur`.
  2. Client immediately sends `POST /attempts/{id}/events` with event type and client metadata; server writes `activity_logs` with server `event_time`.
  3. For fullscreen exit, client displays a locked **Interruption Overlay** covering questions and starts a **10-second countdown** (`FR-13`) while continuing background autosave of pending answers.
  4. Once 10 seconds elapse, client enables **Return to Fullscreen** button.
  5. Student clicks **Return to Fullscreen** -> browser enters fullscreen -> client logs `fullscreen_restored` -> overlay closes and exam resumes.
- **Alternative / Exception Flows**:
  - *A1*: Server timer expires during interruption overlay -> exam auto-submits cleanly (`UC-11`).
- **Postconditions**: Interruption timeline accurately logged for teacher review (`BR-08`).

#### `UC-11`: Submit Attempt / Server Timer Auto-Finalize
- **Actors**: Student (manual) or System (timer expiry)
- **Preconditions**: Attempt exists in `in_progress` state.
- **Main Flow**:
  1. Student clicks **Submit Exam** -> confirmation modal shows answered/unanswered count and states submission is final -> student confirms `POST /attempts/{id}/submit` (or client/server triggers at timer `00:00`).
  2. Server acquires DB transaction lock (`FOR UPDATE`) on `attempts` row.
  3. If status is already `submitted`/`auto_submitted`, server returns existing confirmation idempotently (`BR-06`).
  4. Otherwise, server updates `attempts.status` and `submitted_at`, invokes MCQ Auto-Evaluation (`FR-15`), inserts `results` row (setting `written_score = null` / `pending_review` if written questions exist, `BR-07`), and returns confirmation page.
- **Postconditions**: Attempt finalized transactionally; zero duplicate results.

#### `UC-12`: Review Attempt Activity Logs
- **Actors**: Teacher
- **Preconditions**: Teacher owns the exam; student attempts exist.
- **Main Flow**:
  1. Teacher opens Live/Completed Attempts for an exam and selects a student attempt.
  2. System displays chronological timeline of `activity_logs` (fullscreen exits, restorations, visibility losses, reconnects, shortcut attempts) alongside interruption count.
- **Postconditions**: Teacher uses logged evidence to inform academic review (`BR-08`).

#### `UC-13`: Grade Written Answers & Recalculate Results
- **Actors**: Teacher
- **Preconditions**: Attempt finalized containing at least one written question (`status = pending_review`).
- **Main Flow**:
  1. Teacher opens Grading Queue for an exam, selects an attempt or question-by-question view.
  2. Teacher reads student `answer_text` alongside question prompt/rubric, enters `marks` (`0 <= marks <= max_marks`) and `feedback_text`, submits `POST /teacher/answers/{id}/grade`.
  3. Server validates teacher ownership, mark bounds, persists `answers.awarded_marks` + `teacher_feedback`, recalculates `results.written_score`, `total_score`, `percentage`, and updates attempt status to `graded` when all written answers are scored.
- **Alternative Flow**:
  - *A1 (Post-submission recalculation)*: Teacher triggers Recalculate Results after editing an answer key error or updating marks -> transactionally updates `results` and logs `results_recalculated` in `audit_logs`.
- **Postconditions**: Attempt fully graded and ready for release.

#### `UC-14`: Release & View Exam Results
- **Actors**: Teacher, Student
- **Preconditions**: Grading complete (or MCQ auto-graded).
- **Main Flow**:
  1. Teacher clicks **Release Results** on exam dashboard -> server sets `results.released_at = now()` and logs `results_released` in `audit_logs`.
  2. Student navigates to Results / History -> sees only own released results, total score, percentage, pass/fail badge, and teacher feedback (plus answer review only if enabled).
- **Exception Flows**:
  - *E1*: Student attempts to access unreleased result or another student's result URL -> `403` / hidden.
- **Postconditions**: Results transparently communicated to eligible students.

#### `UC-15`: Export Exam Results (CSV / Optional XLSX)
- **Actors**: Teacher / Administrator
- **Preconditions**: Authenticated as owning Teacher or Admin; exam has finalized attempts.
- **Main Flow**:
  1. Teacher clicks **Export CSV** (`GET /teacher/exams/{id}/results/export.csv`).
  2. Server verifies ownership (`BR-09`), queries attempts/results, sanitizes all string cells against CSV formula injection, streams UTF-8 CSV with attachment headers, and logs `export_generated` in `audit_logs`.
- **Alternative Flow**:
  - *A1 (Optional XLSX)*: If `PhpSpreadsheet` is enabled on hosting, teacher may choose `.xlsx` export using the same authorized dataset.
- **Postconditions**: Safe, accurate report file downloaded.

#### `UC-16`: View Analytics Dashboards & System Audit Logs
- **Actors**: Teacher (exam/class scope), Administrator (system scope)
- **Preconditions**: Authenticated Teacher or Admin.
- **Main Flow**:
  1. User opens Analytics Dashboard -> server runs aggregate SQL queries (average, min/max, score buckets, pass rate, per-question accuracy, participation rate) and passes JSON datasets to Chart.js.
  2. Admin opens Audit Trail -> filters `audit_logs` by actor, action type, or date range.
- **Postconditions**: Actionable, real-data insights displayed without hardcoded figures.
