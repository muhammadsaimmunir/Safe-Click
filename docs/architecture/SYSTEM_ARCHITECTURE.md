# SafeClick — System Architecture & Modular Monolith Design

**Document Version**: 1.0 (Phase 2 Architecture Baseline)  
**Target Stack**: PHP 8.x + Laravel (Modular Monolith) + MySQL / MariaDB + Blade + Bootstrap 5 + Vanilla JS  
**Deployment Target**: Standard PHP/MySQL Shared Hosting (Hostinger Business) — zero permanent worker daemons or mandatory Redis.

---

## 1. Architectural Style & Shared-Hosting Constraints

SafeClick is structured as a **Modular Monolith** inside Laravel. Business capabilities are partitioned into cohesive domain modules under `app/Modules/`, communicating through explicit PHP interfaces (Contracts) and Application Services rather than tight coupling across controllers or Eloquent models.

### Shared-Hosting Compatibility Decisions
1. **No Mandatory Redis or Permanent Queue Workers**:
   - Sessions, rate limiting, and lightweight caching use Laravel's `database` (or `file`) drivers backed by MySQL/storage.
   - Scoring (`FR-15`), submission finalization (`FR-14`), CSV parsing/export (`FR-06`, `FR-18`), and audit logging (`FR-20`) execute synchronously inside deterministic HTTP requests and MySQL ACID transactions.
   - Optional Hostinger Cron (`schedule:run` every 5–15 minutes) handles only housekeeping tasks (expiring abandoned `in_progress` attempts past their grace deadline, pruning old password reset tokens, or scheduled log retention cleanup).
2. **Single Deployable Footprint**:
   - Web server document root maps to `public/`.
   - Uploaded question import files and generated exports reside under `storage/app/private/` (outside public web paths).

---

## 2. High-Level System Architecture Diagram

```mermaid
flowchart LR
    subgraph Client["Browser Client (HTML5 / Bootstrap 5 / Modular JS)"]
        UI["Role Views (Blade + Lucide SVG + Chart.js)"]
        ExamJS["Secure Exam JS (Timer Sync / Autosave Queue / Fullscreen & Event Listeners)"]
    end

    subgraph WebLayer["HTTP & Security Boundary (Laravel Public Entry)"]
        MW["Middleware (HTTPS, CSRF, Session Auth, RBAC, Rate Limit)"]
        Controllers["Thin Role Controllers (Public, Admin, Teacher, Student)"]
    end

    subgraph Modules["Modular Monolith Application Layer (app/Modules)"]
        Auth["Auth & Identity"]
        Academic["Academic Structure"]
        QBank["Question Bank"]
        ExamMgmt["Examination Management"]
        AttemptEng["Exam Attempt Engine"]
        Monitor["Secure Exam Monitoring"]
        Eval["Evaluation & Grading"]
        Report["Results & Analytics"]
        Transfer["Imports & Exports"]
        Gov["Audit & System Settings"]
    end

    subgraph Infra["Infrastructure & Persistence (Shared Hosting Compatible)"]
        DB[("MySQL / MariaDB (ACID Transactions, UTC Timestamps, Database Sessions/Cache)")]
        FS["Private File Storage (storage/app/private: Imports & Exports)"]
    end

    UI --> MW
    ExamJS --> MW
    MW --> Controllers
    Controllers --> Auth
    Controllers --> Academic
    Controllers --> QBank
    Controllers --> ExamMgmt
    Controllers --> AttemptEng
    Controllers --> Monitor
    Controllers --> Eval
    Controllers --> Report
    Controllers --> Transfer
    Controllers --> Gov

    Auth --> DB
    Academic --> DB
    QBank --> DB
    ExamMgmt --> DB
    AttemptEng --> DB
    Monitor --> DB
    Eval --> DB
    Report --> DB
    Transfer --> DB
    Transfer --> FS
    Gov --> DB
```

---

## 3. Module Breakdown, Responsibilities & Interfaces

Each module follows a clean internal layering:
- `Controllers/` — Thin HTTP adapters (FormRequest validation -> Application Service call -> Blade/JSON response).
- `Services/` — Application use-case orchestration and DB transaction boundaries.
- `Contracts/` — PHP interfaces for replaceable strategies and cross-module boundaries.
- `Domain/` — Value objects, state transition guards, and pure scoring/timing rules.
- `Models/` & `Repositories/` (where query complexity warrants) — Eloquent persistence & parameterized queries.
- `Policies/` — Authorization checks (`FR-02`, IDOR prevention).

### 3.1 `Auth` — Authentication and Identity (`FR-01`, `FR-02`, `FR-03`)
- **Responsibilities**: Login/logout, session regeneration, rate-limited authentication, password reset tokens, user CRUD, role assignment (`admin`, `teacher`, `student`), account activation/deactivation.
- **Contracts & Services**:
  - `AuthenticationService`: Handles credential verification (`Hash::check`), lockout throttling, and session lifecycle.
  - `UserManagementService`: Admin user CRUD with last-active-admin protection and audit emission.
  - `AuthorizationGuard`: Role middleware + Laravel Policies enforcing strict ownership.

### 3.2 `Academic` — Academic Structure (`FR-04`)
- **Responsibilities**: Managing `subjects`, `domains`, `topics`, `classes`, `groups` (`student_groups`), and `class_students` / `group_memberships`.
- **Contracts & Services**:
  - `AcademicStructureService`: CRUD and archival guards (prevents hard-deleting subjects/topics linked to questions).
  - `EnrollmentService`: Assigns students to classes/groups without duplicates.

### 3.3 `QuestionBank` — Question Bank (`FR-05`)
- **Responsibilities**: Creating, categorizing, editing, versioning, and archiving questions (`single_mcq`, optional `multi_mcq`, `short_answer`, `long_answer`) and `question_options`.
- **Contracts & Services**:
  - `QuestionVersioningService`: Creates immutable `question_versions` snapshots whenever a question is created or modified after use in any started attempt (`SRS §5.9`).
  - `QuestionQueryService`: Filtered search by subject, domain, topic, difficulty, type, and active status.

### 3.4 `Examination` — Examination Management (`FR-07`, `FR-08`)
- **Responsibilities**: Exam configuration (duration, UTC start/end window, attempt limit, pass threshold, negative marking, shuffle flags, Secure Exam Mode flag, release policy), manual/random question selection, and class/group/student assignments.
- **Contracts & Services**:
  - `ExamBuilderService`: Validates exam rules, invokes `QuestionSelectionStrategyInterface`, freezes `exam_questions` bound to `question_version_id`.
  - `ExamAssignmentService`: Deduplicated assignment to classes, groups, or individual students (`BR-01`).
  - `QuestionSelectionStrategyInterface`:
    - `ManualSelectionStrategy`
    - `RuleBasedRandomSelectionStrategy` (respects `exam_selection_rules`: domain/topic, difficulty, count)

### 3.5 `AttemptEngine` — Exam Attempt Engine (`FR-09`, `FR-10`, `FR-14`)
- **Responsibilities**: Eligibility checks, attempt initialization, per-attempt frozen question/option ordering (`BR-03`), stripping answer keys (`BR-02`), authoritative UTC deadline calculation (`BR-04`), stale-safe answer autosave (`BR-05`), reconnection restoration, and transactional idempotent submission (`BR-06`).
- **Contracts & Services**:
  - `ServerClockInterface` / `UtcServerClock`: Single source of UTC server time.
  - `AttemptInitializationService`: Resumes unexpired `in_progress` attempt or creates new attempt + `attempt_questions` + `attempt_option_orders`.
  - `AutosaveService`: Validates ownership, `in_progress` status, UTC deadline (with optional configurable submission grace), and monotonic sequence/timestamp guard.
  - `AttemptSubmissionService`: Acquires `FOR UPDATE` lock on `attempts`, finalizes status idempotently, invokes `ObjectiveEvaluationInterface`.

### 3.6 `Monitoring` — Secure Exam Monitoring (`FR-11`, `FR-12`, `FR-13`)
- **Responsibilities**: Recording supported browser telemetry (`fullscreen_exited`, `fullscreen_restored`, `visibility_hidden`, `visibility_visible`, `window_blur`, `prohibited_shortcut`, `network_offline`, `network_online`), validating attempt ownership on event endpoints, and surfacing timeline summaries for teacher review (`BR-08`).
- **Contracts & Services**:
  - `ActivityLogService`: Persists structured `activity_logs` with server UTC `event_time`.
  - `AttemptMonitoringQueryService`: Aggregates interruption counts and event timelines for teachers without making automated misconduct verdicts.

### 3.7 `Evaluation` — Evaluation and Grading (`FR-15`, `FR-16`)
- **Responsibilities**: Automatic objective MCQ scoring, pending written answer review workflow, rubric guidance display, teacher marks & `teacher_feedback` persistence, and post-submission result recalculation (`SRS §5.10`).
- **Contracts & Services**:
  - `ObjectiveMarkingStrategyInterface`:
    - `SingleChoiceMarkingStrategy` (supports positive marks, negative marking penalty on wrong answer, `0` on unanswered)
    - `MultiSelectMarkingStrategy` (optional extension)
  - `ObjectiveEvaluationService`: Evaluates objective answers against frozen `question_version` options and floors exam objective score at `0.00`.
  - `WrittenGradingService`: Validates teacher ownership & mark bounds (`0 <= marks <= max_marks`), updates `teacher_feedback`, and triggers `ResultRecalculationService`.

### 3.8 `Reporting` — Results and Analytics (`FR-17`, `FR-19`)
- **Responsibilities**: Controlled result release (`released_at`), student attempt history & released result views, teacher result detail views, and live SQL aggregations for Chart.js dashboards.
- **Contracts & Services**:
  - `ResultReleaseService`: Releases exam results (manual or MCQ auto-release) and logs `results_released` in `audit_logs`.
  - `AnalyticsService`: Computes class averages, min/max, score distribution buckets, pass/fail counts, participation rates, and per-question accuracy from real DB queries.

### 3.9 `Transfer` — Imports and Exports (`FR-06`, `FR-18`)
- **Responsibilities**: Official CSV template download, secure file upload validation, preview-before-commit question importing, and authorized result exporting.
- **Contracts & Services**:
  - `QuestionImportParserInterface`:
    - `CsvQuestionImportParser` (mandatory)
    - `XlsxQuestionImportParser` (optional adapter via `PhpSpreadsheet`)
  - `QuestionImportService`: Validates extension/MIME/size/rows, renders preview DTO, commits valid rows in DB transaction, records `imports` history.
  - `ReportExporterInterface`:
    - `CsvReportExporter` (mandatory, applies spreadsheet formula-injection neutralization prefix `'`)
    - `XlsxReportExporter` (optional adapter via `PhpSpreadsheet`)

### 3.10 `Governance` — Audit and System Settings (`FR-20`, `NFR-07`)
- **Responsibilities**: Append-only system audit trail (`audit_logs`) and institution-wide configuration (`system_settings`: timezone display, default pass threshold, interruption flag threshold, retention rules).
- **Contracts & Services**:
  - `AuditLoggerInterface` / `DatabaseAuditLogger`: Cross-cutting contract injected into Auth, QuestionBank, Examination, Evaluation, Reporting, and Transfer services.
  - `SystemSettingsService`: Typed access to `system_settings` with safe defaults.

---

## 4. SOLID Principles Applied to SafeClick Components

| Principle | Concrete Application in SafeClick |
| :--- | :--- |
| **Single Responsibility (SRP)** | `AttemptInitializationService` only validates eligibility and builds frozen attempt snapshots; `AutosaveService` only validates and persists answers; `AttemptSubmissionService` only locks and finalizes attempts; controllers only parse `FormRequest`s and return responses. |
| **Open/Closed (OCP)** | Adding `.xlsx` support or a new MCQ scoring rule requires adding a new implementation of `ReportExporterInterface`, `QuestionImportParserInterface`, or `ObjectiveMarkingStrategyInterface` without modifying `ExamResultExportController` or `ObjectiveEvaluationService`. |
| **Liskov Substitution (LSP)** | `CsvReportExporter` and `XlsxReportExporter` both honor `ReportExporterInterface::export(ExamResultDataset $data): StreamedResponse` with identical authorization, cell formatting, and safety guarantees. `UtcServerClock` and `FrozenTestClock` both honor `ServerClockInterface` seamlessly in production vs. PHPUnit tests. |
| **Interface Segregation (ISP)** | `AuditLoggerInterface` exposes only `log(...)`; `ServerClockInterface` exposes only `nowUtc()`; `QuestionSelectionStrategyInterface` exposes only `selectQuestions(...)`. Services depend only on the narrow contract they consume rather than a monolithic "ExamManagerInterface". |
| **Dependency Inversion (DIP)** | High-level application services (`ExamBuilderService`, `AttemptSubmissionService`, `QuestionImportService`) depend on abstractions (`QuestionSelectionStrategyInterface`, `ObjectiveMarkingStrategyInterface`, `QuestionImportParserInterface`, `AuditLoggerInterface`) bound via Laravel's Service Container (`AppServiceProvider`), making unit testing with fakes trivial and infrastructure adapters swappable. |
