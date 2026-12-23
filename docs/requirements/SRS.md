# SafeClick — Software Requirements Specification (SRS)

**Document Version**: 1.0 (Phase 1 Implementation-Ready Baseline)  
**Project**: SafeClick — Secure Online Examination & Assessment Platform  
**Authoritative Sources**:
- [SafeClick_Project_Proposal_PHP.docx](SafeClick_Project_Proposal_PHP.docx)
- [SafeClick_Complete_Project_Documentation_PHP.docx](SafeClick_Complete_Project_Documentation_PHP.docx)

---

## 1. Introduction

### 1.1 Purpose
This Software Requirements Specification (SRS) establishes the complete, implementation-ready functional, non-functional, security, role-permission, business-rule, and policy baseline for SafeClick. It resolves specification ambiguities via explicit, documented defaults while preserving 100% of the authoritative scope (`FR-01`–`FR-20`).

### 1.2 Product Perspective & Architecture Constraints
SafeClick is a single-deployable PHP 8.x web application (Laravel recommended if Hostinger Business PHP/SSH/Composer compatibility is verified; structured custom PHP MVC only if unsupported) backed by MySQL or MariaDB, Bootstrap 5 + Blade views, modular vanilla JavaScript, Lucide SVG icons, and Chart.js.
- **Server-Authoritative Principle**: The PHP server is the sole authority for authentication, authorization, exam availability windows, remaining time, question/option randomization snapshots, autosave persistence, answer keys, objective scoring, and attempt finalization.
- **Browser-Side Responsibility**: JavaScript handles UI interactivity, periodic/on-change autosave triggers, visual countdown sync, fullscreen requests, and supported browser event listeners (`fullscreenchange`, `visibilitychange`, `focus`).

### 1.3 Scope Classification (Mandatory vs. Optional vs. Out-of-Scope)

| Classification | Included Capabilities |
| :--- | :--- |
| **Mandatory Core (MVP + Full Baseline)** | Role-based auth (`FR-01`–`FR-03`), academic structure (`FR-04`), manual MCQ & written question bank (`FR-05`), CSV bulk import with template & preview (`FR-06`), exam builder with scheduling, duration, marks, pass threshold, negative marking, attempt limits, randomization & assignment (`FR-07`–`FR-08`), student attempt engine with autosave & server timer (`FR-09`–`FR-10`, `FR-14`), Secure Exam Mode controls, event logging & 10-second interruption overlay (`FR-11`–`FR-13`), automatic MCQ grading (`FR-15`), manual written grading & feedback (`FR-16`), result release & viewing (`FR-17`), CSV export with formula neutralization (`FR-18`), Chart.js analytics (`FR-19`), and audit trail (`FR-20`). |
| **Optional (Scope-Permitted Extensions)** | Excel `.xlsx` question import and result export via `PhpSpreadsheet` (if Hostinger PHP extensions/dependencies verified); Multiple-select MCQ question type alongside single-answer MCQ; Student self-export of own released report (only if enabled by institution/teacher setting). |
| **Future Enhancements (Post-v1.0)** | Safe Exam Browser (SEB) integration for institutional kiosk mode; topic/difficulty question recommendation; AI-assisted question drafting with mandatory teacher approval; rubric-assisted written feedback; multi-language localization; authorized LMS API integrations; advanced item-analysis statistics. |
| **Explicitly Out of Scope / Non-Claims** | Absolute cheating prevention in a standard browser; blocking secondary devices (phones/second PCs); preventing OS-level shortcuts or external photography/screenshots in every environment; silent fullscreen restoration without user click; webcam/microphone/biometric proctoring; arbitrary web scraping bypassing logins, paywalls, `robots.txt`, or copyright. |

---

## 2. Role-Permission Matrix (`FR-02`)

Every server route, controller action, and data query must enforce both **Role-Based Access Control (RBAC)** and **Resource Ownership / Scope Checks** (IDOR prevention).

| Capability / Resource | Admin | Teacher | Student | Ownership & Scope Constraints |
| :--- | :---: | :---: | :---: | :--- |
| Sign in / Sign out / Reset own password | Yes | Yes | Yes | Own active account only (`status = active`). |
| Manage users (create, edit, deactivate, assign roles) | Yes | No | No | Admin cannot deactivate or demote self if sole active Admin. |
| Manage subjects, domains, topics, classes, groups | Yes | Limited | No | Admin full CRUD; Teacher may view assigned subjects/classes and optionally add topics if Admin setting permits. |
| Manage Question Bank (create, edit, archive) | View / Manage All | Yes (Own) | No | Teacher owns created questions; Admin can audit/moderate all. |
| Bulk import questions (CSV / optional XLSX) | View Imports | Yes | No | Imported questions scoped to importing Teacher (`created_by`). |
| Create, edit & configure exams | All | Own | No | Teacher can edit/delete only own unpublished/unattempted exams; Admin oversees all. |
| Assign exams to classes / groups / students | All | Own Exams | No | Teacher can assign only own exams to permitted classes/students. |
| Monitor live/historical exam attempts & activity logs | All | Assigned Exams | No | Teacher sees attempts & `activity_logs` only for exams they own. |
| Attempt assigned exams & autosave answers | No | No | Yes | Student can access only exams assigned to them/their class within window & attempt limit. |
| View server answer keys prior to submission | No | Own Questions | **Never** | Answer keys (`is_correct`) must never be serialized to student exam payload. |
| Grade written answers & record feedback | Oversee | Assigned Exams | No | Teacher grades written responses only for exams they own. |
| Release exam results | All | Own Exams | No | Controlled release flag/timestamp per exam. |
| View results & attempt details | All | Own Exams | Own Released | Student sees only own released results; never another student's attempt/result. |
| Export reports (CSV / optional XLSX) | All Authorized | Own Exams/Classes | Own (if enabled) | Server enforces query scoping and CSV formula sanitization. |
| View analytics dashboards | System-wide | Own Exams/Classes | Own Summary | Real database aggregations only; zero hardcoded figures. |
| View system audit trail (`FR-20`) | Yes | No | No | Immutable append-only audit events for Admin accountability. |

---

## 3. Functional Requirements (`FR-01` – `FR-20`)

### `FR-01` Authentication
- **Description**: Users sign in with email and password and sign out securely.
- **Validation & Security**: Passwords hashed via PHP `password_hash()` (Argon2id/Bcrypt) or Laravel `Hash` and verified via `password_verify()`. Login forms protected by CSRF tokens, session regeneration on login (`session_regenerate_id(true)`), session invalidation on logout, and rate limiting (e.g., max 5 failed attempts per email/IP window with temporary lockout/backoff). Deactivated users cannot log in. Password reset uses time-limited, single-use hashed tokens.

### `FR-02` Role-Based Access Control (RBAC)
- **Description**: System enforces Admin, Teacher, and Student roles on every request.
- **Validation & Security**: Middleware verifies role; authorization policies verify record ownership/assignment. Unauthorized requests return HTTP `403` (or redirect safely without leaking record existence).

### `FR-03` User Management
- **Description**: Admin can create, view, edit, deactivate/reactivate, and assign roles (`admin`, `teacher`, `student`) to user accounts.
- **Validation & Security**: Unique email enforcement, strong password policy on creation/reset, role enum validation, and audit-log recording on role/status changes. Soft deactivation preserves historical exam attempts and audit integrity (never hard-delete users with historical attempts).

### `FR-04` Academic Structure Management
- **Description**: Admin manages `subjects`, `topics` (with `domain` grouping), `classes` (assigned to a teacher), and student enrollments (`class_students` / groups).
- **Validation & Security**: Prevent duplicate subject names or duplicate student enrollments in the same class; restrict deletion if linked to active questions or exams (prefer archiving).

### `FR-05` Question Management
- **Description**: Teachers create, edit, categorize, and archive questions across supported types:
  - **Mandatory**: Single-answer MCQ, Short Written Answer, Long/Descriptive Written Answer.
  - **Optional**: Multiple-select MCQ.
- **Metadata**: Subject, domain, topic, difficulty (`easy`, `medium`, `hard`), default marks (`> 0`), tags, source attribution, and explanation.
- **Rules**: Single-answer MCQ requires 2–6 options with exactly 1 marked `is_correct`. Editing a question already referenced by finalized/in-progress attempts must not corrupt historical grading (see Section 5.9).

### `FR-06` Bulk Question Import
- **Description**: Teachers download a documented CSV template (`subject`, `domain`, `topic`, `difficulty`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `marks`, `explanation`) and upload CSV (mandatory) or XLSX (optional) files.
- **Workflow**: Upload -> Validate file (extension, MIME, size <= 5 MB, outside public web root) -> Parse & validate each row -> Display **validation preview** showing valid rows vs. row-level errors -> Teacher confirms commit of valid rows (or fixes file) -> Record summary in `imports` table.
- **Policy**: Only teacher-owned, open-licensed, or authorized source imports; zero arbitrary scraping.

### `FR-07` Exam Creation & Configuration
- **Description**: Teachers create exams with: title, description/instructions, duration (`duration_seconds`), availability window (`start_at`, `end_at`), attempt limit, pass threshold (percentage or marks), negative marking rule, shuffle questions flag, shuffle options flag, and result release mode.
- **Question Selection**: Supports manual selection from Question Bank and/or rule-based random selection constrained by topic, difficulty, and question count. Total exam marks computed on the server from selected `exam_questions`.

### `FR-08` Exam Assignment
- **Description**: Teachers assign published/scheduled exams to entire classes, groups, or individually selected students (`exam_assignments`).
- **Validation**: Prevent duplicate assignments for the same student/exam pair; teacher can assign only exams they created.

### `FR-09` Exam Attempt Initialization
- **Description**: Eligible students view assigned exams, read instructions and technical requirements, confirm readiness, and click **Start Exam**.
- **Server Behavior**: Verifies assignment (`BR-01`), active availability window (`BR-04`), and remaining allowed attempts. Creates `attempts` row (`status = in_progress`, `started_at = now()`), materializes and persists the student's frozen question order and per-question option order (`BR-03`), and returns questions **without** `is_correct` or `explanation` (`BR-02`).

### `FR-10` Answer Autosave & Reconnection
- **Description**: Student responses (selected option ID(s) or written text) autosave to the server periodically (every 15–30 seconds when dirty) and immediately on answer change (debounced), displaying explicit UI save status (`Saved`, `Saving...`, `Offline / Retrying`).
- **Server Behavior**: Validates attempt ownership, `in_progress` status, and unexpired server timer (`BR-05`). Persists answer with server timestamp. On page refresh or permitted reconnection, restores previously saved answers and remaining server time.

### `FR-11` Secure Exam Controls
- **Description**: On clicking **Start Exam** (user gesture), the exam room requests browser Fullscreen API and applies exam-page restrictions: disabling copy (`copy`), paste (`paste`), cut (`cut`), right-click context menu (`contextmenu`), and CSS `user-select: none` on question stems (while keeping written answer textareas editable for typing).
- **Honesty Constraint**: UI and documentation clearly treat these as deterrence/detection controls, acknowledging browser variation.

### `FR-12` Activity Event Logging
- **Description**: Client listens for `fullscreenchange`, `visibilitychange`, window `blur`/`focus`, connection `online`/`offline` reconnects, and detectable prohibited shortcut keydowns (`Ctrl+C`, `Ctrl+V`, `PrintScreen`, `F12`, etc.), sending structured events to `POST /attempts/{id}/events`.
- **Server Behavior**: Stores `attempt_id`, `event_type`, server `event_time`, and `details_json` in `activity_logs`. Teachers review event timelines per attempt; single events never auto-fail or auto-accuse a student (`BR-08`).

### `FR-13` Fullscreen Interruption Handling
- **Description**: If fullscreen exit is detected during an active Secure Exam Mode attempt, the UI immediately displays a locked interruption overlay with a **10-second countdown**. Autosave continues for pending buffered answers if connectivity exists. After the 10-second countdown completes, a user-operated **Return to Fullscreen** button becomes active. Clicking it triggers a fresh browser fullscreen request, logs a `fullscreen_restored` event, and resumes the exam view.

### `FR-14` Authoritative Timer & Transactional Submission
- **Description**: Remaining time is calculated exclusively on the server (`min(started_at + duration, end_at) - now()`). Client timer displays server-synced countdown and auto-triggers finalization when reaching `00:00`.
- **Server Finalization**: Uses a database transaction with row locking (`SELECT ... FOR UPDATE` on `attempts`) to mark `status = submitted` (or `auto_submitted`), record `submitted_at`, trigger `FR-15` objective evaluation, and guarantee idempotency (`BR-06`) so double-clicks, retries, or concurrent auto-submits never create duplicate `results`.

### `FR-15` Automatic MCQ Evaluation
- **Description**: Upon submission, server compares saved `answers.selected_option_id` against `question_options.is_correct`, applies configured marks and negative marking rules, and records `objective_score` in `results`.
- **Rule**: Exams with only MCQs transition to `graded` (awaiting release or released per exam policy); exams containing written questions remain `pending_review` for written marks (`BR-07`).

### `FR-16` Written Answer Evaluation & Feedback
- **Description**: Teachers view ungraded written responses per exam/attempt, inspect optional grading rubric guidance, assign `marks` (`0 <= marks <= question.marks`), and enter `feedback_text` (`teacher_feedback`).
- **Rule**: Saving written marks updates `answers.awarded_marks`, recalculates `results.written_score`, `total_score`, and `percentage`, and marks the attempt `graded` once all written questions in that attempt are scored.

### `FR-17` Results Viewing
- **Description**: Teachers view class-wide and per-student attempt details (scores, question responses, feedback, and `activity_logs`). Students view only their own attempt history, released marks, and teacher feedback (`released_at IS NOT NULL`).

### `FR-18` Result & Progress Export
- **Description**: Teachers export authorized exam results (and Admin exports authorized system reports) as UTF-8 CSV (with optional XLSX if `PhpSpreadsheet` is available).
- **Security**: Enforce teacher/admin ownership (`BR-09`), set proper `Content-Type` and `Content-Disposition: attachment` headers, and neutralize spreadsheet formula injection by prefixing cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with a single quote (`'`).

### `FR-19` Performance Analytics
- **Description**: Teacher and Admin dashboards render interactive Chart.js visualizations computed from live MySQL queries: class score averages, score distribution histograms, pass/fail breakdown, question-level accuracy/difficulty analysis, and exam participation summaries.

### `FR-20` System Audit Trail
- **Description**: Dedicated `audit_logs` records security- and governance-critical actions (`user_created`, `user_role_changed`, `user_deactivated`, `exam_published`, `exam_deleted`, `results_released`, `grade_overridden`, `export_generated`, `import_committed`, `login_failed_lockout`) with `actor_id`, `action`, `entity_type`, `entity_id`, `metadata_json`, `ip_address`, and `created_at`.

---

## 4. Non-Functional Requirements (`NFR-01` – `NFR-08`)

| ID | Category | Concrete Requirement & Verification Target |
| :--- | :--- | :--- |
| **NFR-01** | Security | HTTPS enforced in production; `HttpOnly`/`Secure`/`SameSite=Lax` cookies; `password_hash`; CSRF tokens on all non-GET state changes; Blade `{{ }}` auto-escaping; prepared statements/Eloquent bindings; strict RBAC + ownership checks; login/endpoint rate limiting; MIME/extension/size/content upload checks stored outside `public/`. |
| **NFR-02** | Performance | Indexed foreign keys and composite query indexes (`exam_id`, `student_id`, `attempt_id`); standard dashboard pages respond `< 500ms` and autosave endpoints `< 300ms` under simulated class load (50+ concurrent students) on local/staging benchmark. |
| **NFR-03** | Reliability | Periodic + change-triggered autosave; server-authoritative timing; DB transactions with row locking on submission (`FR-14`) to guarantee zero lost answers and zero duplicate results. |
| **NFR-04** | Usability | Responsive Bootstrap 5 layout; SafeClick brand tokens (`#101828`, `#0F766E`, `#2DD4BF`, `#F8FAFC`, Inter); Lucide SVG icons only (no emojis); keyboard-accessible controls; non-color-only status badges (icon + text label); distraction-minimized exam room with visible timer, save status, and explicit submit confirmation modal. |
| **NFR-05** | Compatibility | Verified on current desktop Chrome, Edge, and Firefox; gracefully degrades and documents browser differences in Fullscreen/Visibility API behavior. |
| **NFR-06** | Maintainability | Clean OOP/SOLID modular MVC: thin controllers, application services, contracts/interfaces, DI container bindings, DB migrations, PHPUnit automated tests, Git workflow. |
| **NFR-07** | Privacy | Minimal personal data (`name`, `email`, `role`, academic records); no webcam/microphone/biometric collection; defined retention policy (`audit_logs` & `activity_logs` retention configurable by Admin). |
| **NFR-08** | Availability | Compatible with Hostinger Business shared hosting backups & cron; documented DB backup/restore and deployment rollback procedures. |

---

## 5. Business Rules, Ambiguities & Documented Defaults

The authoritative documents reference several configurable exam policies without specifying default edge-case behavior. Below are the explicit **recommended defaults and assumptions** adopted for SafeClick v1.0 (configurable via `exams.settings_json` or Admin platform settings without altering original scope):

| # | Ambiguity Area | Recommended Default & Policy Behavior | Configurable? |
| :--- | :--- | :--- | :--- |
| **5.1** | **Negative Marking (`FR-07`, `FR-15`)** | Default: **Disabled (`0`)**. When enabled per exam, teacher sets a penalty ratio/value (e.g., `-0.25` of question marks per wrong MCQ answer). Unanswered MCQs incur **0 penalty**. Total exam score is **floored at `0.00`** (no negative final exam score). Applies only to objective MCQs, never written answers. | Yes (per exam) |
| **5.2** | **Pass Threshold (`FR-07`, `FR-17`)** | Default: **50.0% of total exam marks** (or teacher-specified percentage `0–100%`). Pass/Fail status is computed server-side only after all written questions are graded (shows `Pending` until then). | Yes (per exam) |
| **5.3** | **Attempt Limits (`FR-07`, `FR-09`)** | Default: **`1` attempt** per student per exam. Only `submitted` / `auto_submitted` / `expired` attempts count against the limit; an `in_progress` attempt resumes rather than consuming a second attempt. If multiple attempts are permitted (`> 1`), highest score is highlighted in analytics while all attempts remain viewable. | Yes (per exam) |
| **5.4** | **Exam Availability Windows (`FR-07`, `FR-09`, `FR-14`)** | `start_at` and `end_at` stored in **UTC** and displayed in the institution's configured timezone. A student can **start** an exam only when `start_at <= now() < end_at`. **Hard Window Cutoff (default)**: When `now() >= end_at`, the exam closes for all active attempts even if `duration_seconds` has not elapsed (`effective_end = min(started_at + duration, end_at)`), with a clear warning shown in pre-exam instructions. | Yes (timezone / grace config) |
| **5.5** | **Result Release (`FR-17`)** | Default: **Manual Teacher Release (`manual`)** — results remain hidden from students (`released_at IS NULL`) until the teacher clicks **Release Results** (available once grading is complete, or per-attempt if partially graded). Optional per-exam toggle: **Immediate Auto-Release** for MCQ-only exams. Correct answers/explanations are hidden from students unless the teacher enables "Show answer review on release." | Yes (per exam) |
| **5.6** | **Fullscreen Interruption (`FR-11`, `FR-13`)** | Fullscreen exit displays a locked overlay for **10 seconds** (`countdown = 10s`), disables question interaction behind the overlay, and logs `fullscreen_exited`. After 10 seconds, **Return to Fullscreen** button unlocks. **Zero auto-termination** on a single exit (`BR-08`); optional configurable warning/flag threshold (default: flag attempt for teacher review at `>= 3` exits). | Yes (threshold configurable) |
| **5.7** | **Timer Continuation During Interruption (`FR-13`, `FR-14`)** | Default: **Timer continues running** on the server during fullscreen interruption and disconnection. Pausing the clock on fullscreen exit would allow students to gain extra time by exiting fullscreen. | Yes (institution policy option) |
| **5.8** | **Disconnection Recovery (`FR-10`, `FR-14`)** | While offline, JS queues unsaved answer changes in memory/sessionStorage and retries on `online` event while showing an "Offline — Changes queued" warning. On reconnect/refresh within `effective_end`, the student resumes the same `in_progress` attempt with all server-saved answers restored and remaining time synced from server. If `effective_end` elapsed while offline (plus a 30-second network-grace buffer for queued final submit), the server finalizes the attempt as `auto_submitted`. | Yes (grace buffer) |
| **5.9** | **Question Editing (`FR-05`, `FR-07`)** | **Snapshot/Versioning Rule**: When a question is added to an exam with `attempts_count == 0`, edits reflect directly. Once an exam has **any** started attempt, question text, options, and marks used in that exam are **frozen/immutable** for active/past attempts (or editing creates a new question version while existing `exam_questions` / attempts retain the original snapshot). Teachers may still archive unused questions safely. | Mandatory Integrity Rule |
| **5.10** | **Result Recalculation (`FR-15`, `FR-16`)** | If a teacher corrects an MCQ answer key error or updates written marks/feedback **after** submission, the system provides an explicit **Recalculate Results** action scoped to that exam, which recomputes `objective_score`, `written_score`, `total_score`, `percentage`, and `pass_status` transactionally and logs a `results_recalculated` event in `audit_logs`. | Mandatory Integrity Rule |

---

## 6. Authoritative Core Business Rules Summary (`BR-01` – `BR-09`)
1. **`BR-01`**: Students access only exams assigned to them and only within the allowed exam window.
2. **`BR-02`**: Answer keys (`is_correct`, `explanation`) are never transmitted to the student browser prior to submission and permitted release.
3. **`BR-03`**: Each attempt persists its own question order and option order.
4. **`BR-04`**: Server clock—not the student's device clock—governs availability and remaining duration.
5. **`BR-05`**: Every autosave request is authenticated, authorized for the student owner, and bound to an active `in_progress` attempt.
6. **`BR-06`**: Duplicate submissions cannot produce duplicate `results` records.
7. **`BR-07`**: Written question marks remain pending until teacher grading is completed.
8. **`BR-08`**: Secure Exam Mode activity logs are review evidence for teachers, never automatic proof of misconduct.
9. **`BR-09`**: Exports are strictly scoped to the requesting teacher's classes/exams or Admin-authorized scope.
