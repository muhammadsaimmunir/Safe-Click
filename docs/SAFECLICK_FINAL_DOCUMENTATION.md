# SafeClick — Final Software Engineering Documentation

**Project**: SafeClick — Secure Online Examination & Assessment Platform  
**Stack**: PHP `8.2+`, Laravel `^12.0`, MySQL/MariaDB (SQLite supported for local tests), Blade, Bootstrap 5, Modular Vanilla JS, Lucide SVG Icons, Chart.js  
**Documentation Date**: 2026-12-12  
**Verification Baseline**: `52 passed (639 assertions)` PHPUnit tests, Laravel Pint `passed`, 21-screen headless Chrome CDP audit (`0` console errors, `0` overflows)

> **Accuracy Statement**: This document reflects the **actually implemented** SafeClick codebase, migrations, routes, screenshots, and verified test reports. Unexecuted checks (`composer audit`, Firefox browser testing, production Hostinger MySQL load test, and live backup restoration) are explicitly identified rather than assumed complete.

---

## 1. Project Introduction
SafeClick is a web-based online examination and assessment platform built as a modular Laravel monolith compatible with standard PHP/MySQL shared hosting (Hostinger Business target). It serves three institutionally provisioned roles—**Administrator**, **Teacher**, and **Student**—across the complete assessment lifecycle: academic setup, versioned question authoring and bulk import, rule-based exam assembly, server-timed exam execution with browser-level integrity telemetry, mixed objective/written evaluation, controlled result release, analytics, formula-safe exports, and audit logging.

## 2. Problem Statement
Institutions conducting online exams on general-purpose form builders or unmanaged tools face key operational and integrity risks:
- Client-trusted timers, scores, or answer keys exposed in browser payloads.
- Modifying question-bank items corrupting active or historical student attempts.
- Uncontrolled self-registration or weak role isolation allowing unauthorized access.
- Missing recovery mechanisms during brief disconnects or page refreshes.
- Lack of structured written grading queues, pre-release review, or formula-safe exports.

## 3. Project Objectives
1. Deliver a complete, database-driven online examination platform covering `FR-01` through `FR-20`.
2. Enforce server-authoritative UTC timing, answer-key exclusion (`BR-02`), immutable question snapshots, and idempotent submissions (`BR-06`).
3. Provide transparent browser-based Secure Exam Mode controls (fullscreen entry, 10-second exit interruption overlay, visibility/focus telemetry) without exaggerated anti-cheating claims or invasive webcam/biometric capture.
4. Keep the architecture modular, SOLID-compliant, testable, and deployable on shared PHP/MySQL hosting without Redis or mandatory background daemons.

## 4. Project Scope and Limitations
**Implemented Scope**:
- Provisioned authentication, password reset, rate limiting, and RBAC (`Admin`, `Teacher`, `Student`).
- Academic hierarchy: Subjects, Domains, Topics, Classes, Student Groups, and Memberships.
- Question Bank (`single_mcq`, `multi_mcq`, `short_answer`, `long_answer`) with immutable versions and validated UTF-8 CSV import (optional `PhpSpreadsheet` XLSX adapter returns controlled guidance when uninstalled).
- 7-step Examination Builder, manual/random pool selection, deduplicated assignments, lifecycle states (`draft`, `published`, `closed`, `archived`), and preview.
- Student Exam Engine with server-authoritative UTC deadlines, per-attempt shuffled order, revision-safe autosave (`client_seq`), offline queue, and idempotent submission.
- Browser Secure Exam Mode telemetry, 10s interruption overlay, teacher Live Attempts polling, and contextual review notes.
- Objective strategy scoring, written rubric evaluation queue, audited grade revisions, controlled result release, Teacher/Admin/Student analytics (Chart.js), streaming formula-safe CSV exports, audit logs, and retention pruning.

**Out of Scope / Known Limitations**:
- No public self-registration, webcam/microphone proctoring, biometric capture, or OS-level kernel/hotkey lockdown.
- Cannot prevent secondary physical devices or OS-level screenshots.
- Native XLSX import/export requires optional `phpoffice/phpspreadsheet` (not installed in default footprint).
- Safe Exam Browser (SEB) integration is deferred to future work.

## 5. Feasibility Analysis
- **Technical**: PHP 8.2+, Laravel 12, MySQL/MariaDB, Blade, Bootstrap 5, and vanilla JS require zero separate Node.js runtime or Redis server in production.
- **Operational**: Shared hosting cron (`attempts:reconcile-expired`, `logs:prune-expired`) supports automated reconciliation while synchronous request-time deadline guards ensure correctness even if cron lags.
- **Economic**: Open-source stack with single-server Hostinger Business hosting footprint minimizes ongoing infrastructure cost.
- **Legal / Privacy**: Minimal student data collection; zero biometric capture; published `/privacy` and `/terms` views; configurable audit-log retention pruning.

## 6. Development Methodology and SDLC
SafeClick followed an iterative, incremental **Agile SDLC** across 14 structured phases tracked in [PROJECT_STATUS.md](PROJECT_STATUS.md):
1. Requirements Engineering (`FR-01`–`FR-20`, SRS, Backlog, Risk Register)
2. Modular Architecture & Database Design (UML, ERD, ADRs)
3. UI/UX Design (Google Stitch design system, tokens, handoff)
4. Foundation & Environment Setup (Laravel 12, UI kit, seeders)
5. Authentication, RBAC & Administration
6. Question Bank & Bulk CSV Import
7. 7-Step Exam Builder & Assignment
8. Student Examination Engine & Autosave
9. Secure Exam Mode & Activity Monitoring
10. Evaluation, Written Grading & Result Release
11. Analytics, Exports & Audit Trails
12. Final UI/UX Integration & Chrome CDP Audit
13. Comprehensive QA & Security Hardening
14. Final Engineering Documentation & User Guides

## 7. Functional Requirements (`FR-01`–`FR-20`)
All 20 functional requirements are implemented and traced to actual modules, routes, and PHPUnit tests in [REQUIREMENTS_TRACEABILITY.md](REQUIREMENTS_TRACEABILITY.md):
- `FR-01` Authentication, `FR-02` Role-based access, `FR-03` User management, `FR-04` Academic structure
- `FR-05` Question management, `FR-06` Bulk import, `FR-07` Exam creation, `FR-08` Assignment
- `FR-09` Exam attempt, `FR-10` Autosave, `FR-11` Secure exam controls, `FR-12` Activity logging
- `FR-13` Interruption handling, `FR-14` Timer & submission, `FR-15` MCQ evaluation, `FR-16` Written evaluation
- `FR-17` Results, `FR-18` Export, `FR-19` Analytics, `FR-20` Audit trail

## 8. Non-Functional Requirements (`NFR-01`–`NFR-08`)
- `NFR-01` **Security**: OWASP-aligned controls, CSP/HSTS, CSRF, RBAC, IDOR checks, formula-safe CSV, private local disk (`serve => false`).
- `NFR-02` **Performance**: Indexed schema, streaming exports, baseline 30-student in-process benchmarks (`PHASE_13_QA_AND_SECURITY_REPORT.md`).
- `NFR-03` **Reliability**: Monotonic `client_seq` autosave guards, row-locked idempotent submission, refresh/offline recovery, cron expiry reconciliation.
- `NFR-04` **Usability**: Consistent SafeClick design tokens, Lucide SVG icons, zero emojis, reduced-motion CSS, 21-screen responsive audit.
- `NFR-05` **Compatibility**: Verified on headless Chrome; Edge & Firefox live fullscreen testing required before public launch.
- `NFR-06` **Maintainability**: Modular `app/Modules/` architecture, SOLID DI boundaries, Pint code-style compliance, 52 automated tests.
- `NFR-07` **Privacy**: Minimal data collection, secret scrubbing in audit logs, retention pruning, zero invasive proctoring.
- `NFR-08` **Availability**: Pending Hostinger Business provisioning, HTTPS, cron activation, and backup/restore verification.

## 9. Software Requirements Specification
Authoritative functional rules, policies, ambiguities, defaults, and assumptions are maintained in [SRS.md](requirements/SRS.md), including server UTC cutoff enforcement, negative marking floor at `0.00`, default timer continuation during fullscreen interruptions, and immutable question versioning.

## 10. User Stories and Acceptance Criteria
Full user stories (`US-01`–`US-21`) with Given/When/Then acceptance criteria are documented in [USER_STORIES_AND_USE_CASES.md](requirements/USER_STORIES_AND_USE_CASES.md).

## 11. Use-Case Diagrams and Specifications
Detailed actor use-case specifications (`UC-01`–`UC-16`) and the validated Mermaid Use-Case diagram are documented in [USER_STORIES_AND_USE_CASES.md](requirements/USER_STORIES_AND_USE_CASES.md) and [DIAGRAMS.md](architecture/DIAGRAMS.md).

## 12. System Architecture
SafeClick is a **10-module Modular Laravel Monolith** under `app/Modules/`, backed by a single MySQL/MariaDB database and shared-hosting compatible drivers (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`). See [SYSTEM_ARCHITECTURE.md](architecture/SYSTEM_ARCHITECTURE.md), [ROUTE_AND_API_CONTRACTS.md](architecture/ROUTE_AND_API_CONTRACTS.md), and [ADRS.md](architecture/ADRS.md).

## 13. UML Class Diagrams
Module class relationships, contracts, and strategy hierarchies are maintained in [DIAGRAMS.md](architecture/DIAGRAMS.md).

## 14. Sequence Diagrams
Validated Mermaid sequence diagrams for authentication, exam creation, attempt start, autosave, submission, written grading, and result release are maintained in [DIAGRAMS.md](architecture/DIAGRAMS.md).

## 15. Activity and State Diagrams
Teacher/student workflow activity diagrams and Exam/Attempt lifecycle state diagrams are maintained in [DIAGRAMS.md](architecture/DIAGRAMS.md).

## 16. Database ERD and Data Dictionary
Implemented across 14 Laravel migration files (`database/migrations/`):
- `0001_01_01_000000_create_users_table.php` (users, password_reset_tokens, sessions)
- `0001_01_01_000001_create_cache_table.php` & `0001_01_01_000002_create_jobs_table.php`
- `2026_12_12_000001_add_safeclick_columns_to_users_table.php` (`role`, `status`, `last_login_at`)
- `2026_12_12_000002_create_system_settings_table.php`
- `2026_12_12_000003_create_audit_logs_table.php`
- `2026_12_12_000004_create_academic_taxonomy_tables.php` (`subjects`, `domains`, `topics`)
- `2026_12_12_000005_create_classes_and_groups_tables.php` (`academic_classes`, `class_students`, `student_groups`, `group_memberships`)
- `2026_12_12_000006_create_exams_table.php`
- `2026_12_12_000007_create_question_bank_and_imports_tables.php` (`questions`, `question_versions`, `question_options`, `question_imports`)
- `2026_12_12_000008_create_exam_rules_assignments_and_lifecycle_tables.php` (`exam_questions`, `exam_selection_rules`, `exam_assignments`)
- `2026_12_12_000009_create_attempt_engine_and_results_tables.php` (`attempts`, `attempt_questions`, `attempt_option_orders`, `answers`, `exam_results`)
- `2026_12_12_000010_create_activity_logs_and_interruption_fields.php` (`activity_logs`, interruption columns)
- `2026_12_12_000011_create_teacher_feedback_and_grading_tables.php` (`teacher_feedback`)

Full ERD diagram and column-level data dictionary: [DATABASE_DESIGN.md](architecture/DATABASE_DESIGN.md).

## 17. Module Descriptions (`app/Modules/`)
| Module | Responsibility |
| :--- | :--- |
| `Auth` | Session auth, password reset, login throttling, RBAC middleware, profile, Admin User CRUD |
| `Academic` | Subjects, Domains, Topics, Classes, Student Groups, enrollments & memberships |
| `QuestionBank` | Question CRUD, filtering, archiving, immutable `question_versions` & options |
| `Examination` | 7-step Exam Builder, pool selection strategies, assignments, eligibility, lifecycle locks |
| `AttemptEngine` | Transactional attempt init, shuffled order, `BR-02` key-stripped payload, `client_seq` autosave, idempotent submission, expiry reconciler |
| `Monitoring` | Telemetry allow-listing, deduplication, rate limiting, teacher Live Attempts polling & review notes |
| `Evaluation` | Objective marking strategies, written grading queue, bounds checks, grade recalculation |
| `Reporting` | Teacher/Admin/Student DB analytics, Chart.js datasets, pre-release preview & controlled release |
| `Transfer` | CSV/XLSX import parser & preview wizard; streaming formula-safe CSV export (optional XLSX) |
| `Governance` | System settings, secret-scrubbed `DatabaseAuditLogger`, retention pruning cron |
| `Shared` | `ServerClockInterface` / `UtcServerClock` authoritative UTC clock boundary |

## 18. SOLID Principles and Actual Implementation
- **SRP**: Thin controllers delegate to focused services (`AttemptInitializationService`, `AutosaveService`, `AttemptSubmissionService`, `WrittenEvaluationService`, `ResultReleaseService`).
- **OCP**: Objective marking, question selection, import parsing, and report exporting are extensible via interfaces without altering orchestrators.
- **LSP**: `SingleChoiceMarkingStrategy`, `MultiSelectMarkingStrategy`, and `ExactMatchObjectiveMarkingStrategy` satisfy `ObjectiveMarkingStrategyInterface` uniformly.
- **ISP**: Narrow contracts (`ServerClockInterface`, `AuditLoggerInterface`, `SystemSettingsInterface`, `QuestionImportParserInterface`, `ReportExporterInterface`).
- **DIP**: Application services depend on contracts bound in Laravel's service container rather than concrete infrastructure classes.

## 19. Design Patterns and Justification
- **Strategy**: Objective marking, question selection (`Manual` vs `RuleBasedRandom`), import parsing (`CSV` vs `XLSX`), and report exporting (`CSV` vs `XLSX`).
- **Service Layer / Transaction Script**: Enforces atomic DB transactions and `FOR UPDATE` row locks for attempt initialization, autosave, submission, grading, and result release.
- **Policy-Based Authorization**: Laravel Policies (`UserPolicy`, `QuestionPolicy`, `ExamPolicy`, `AttemptPolicy`) enforce record-level ownership cleanly.
- **Immutable Snapshot / Versioning**: `question_versions` + `attempt_questions` + `attempt_option_orders` guarantee mid-exam edits never corrupt active or graded attempts.

## 20. UI/UX Design Process
Designed in Google Stitch using a restrained, accessible SaaS aesthetic (`#0F766E` teal, `#101828` midnight navy, `#2DD4BF` accent, `#F8FAFC` surface, Inter typography, Lucide SVG outline icons, zero emojis). Design specifications and Phase 12 audit notes are in [DESIGN_SYSTEM.md](design/DESIGN_SYSTEM.md) and [FINAL_UI_CONSISTENCY_REPORT.md](design/FINAL_UI_CONSISTENCY_REPORT.md).

## 21. Actual Application Screenshots
All screenshots below were captured from the running Laravel application using headless Google Chrome CDP (stored in `docs/design/screenshots/`):

- Public Landing (Desktop / Mobile): [01-public-landing-desktop.png](design/screenshots/01-public-landing-desktop.png) | [02-public-landing-mobile.png](design/screenshots/02-public-landing-mobile.png)
- Technical Requirements & Login: [03-public-technical-requirements.png](design/screenshots/03-public-technical-requirements.png) | [04-auth-login-desktop.png](design/screenshots/04-auth-login-desktop.png)
- Admin Portal: [05-admin-overview-desktop.png](design/screenshots/05-admin-overview-desktop.png) | [06-admin-users-desktop.png](design/screenshots/06-admin-users-desktop.png) | [07-admin-settings-desktop.png](design/screenshots/07-admin-settings-desktop.png)
- Teacher Portal: [08-teacher-overview-desktop.png](design/screenshots/08-teacher-overview-desktop.png) | [09-teacher-question-bank.png](design/screenshots/09-teacher-question-bank.png) | [10-teacher-exam-builder.png](design/screenshots/10-teacher-exam-builder.png) | [11-teacher-live-monitoring.png](design/screenshots/11-teacher-live-monitoring.png) | [12-teacher-analytics.png](design/screenshots/12-teacher-analytics.png)
- Student Portal & Secure Exam Room: [13-student-overview-desktop.png](design/screenshots/13-student-overview-desktop.png) | [14-student-overview-tablet.png](design/screenshots/14-student-overview-tablet.png) | [15-student-exam-instructions.png](design/screenshots/15-student-exam-instructions.png) | [16-student-exam-room.png](design/screenshots/16-student-exam-room.png) | [17-student-exam-interruption-overlay.png](design/screenshots/17-student-exam-interruption-overlay.png) | [18-student-results-detail.png](design/screenshots/18-student-results-detail.png)
- Branded Access Denied (`403`): [19-error-403-page.png](design/screenshots/19-error-403-page.png)

## 22. Testing Methodology and Verified Results
- **PHPUnit**: **`52 passed (639 assertions)`** in `4.58s` across Unit, Feature, Exam Integrity, Evaluation, Analytics, Monitoring, UI Polish, and Security suites.
- **Code Style (`vendor/bin/pint --test`)**: `passed`.
- **Browser Automation (Headless Chrome CDP)**: `21` screens checked across `1440px`, `768px`, and `390px` viewports (`0` JS exceptions, `0` unexpected `>= 400` responses, `0` broken visible images, `0 px` horizontal page overflow).
- **In-Process Service Benchmark** (`30` students, `25` questions, SQLite `:memory:`): attempt init `p50 24.78 ms`, autosave `p50 1.24 ms`, submit/score `p50 5.62 ms`, analytics `p50 26.52 ms`, CSV export `p50 0.12 ms`.

Full details, defect log (`DEF-01`–`DEF-04`), and not-executed checks: [PHASE_13_QA_AND_SECURITY_REPORT.md](testing/PHASE_13_QA_AND_SECURITY_REPORT.md).

## 23. Security and Privacy Mechanisms
- `password_hash`/Laravel hashed casts, CSRF tokens, parameterized Eloquent/SQL bindings, Blade escaping + hardened JS HTML escaping, RBAC + ownership policies, login rate limiting (5 attempts / 60s), attempt-event rate limiting (`throttle:attempt-events`), session regeneration on login & invalidation on logout.
- HTTP security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, HTTPS-conditional `Strict-Transport-Security`).
- Uploaded CSV files stored on private `local` disk (`storage/app/private`, `'serve' => false`) with UUID filenames, extension/MIME/size checks.
- CSV export formula-injection neutralization (`CsvReportExporter::sanitizeCell`).
- Secret scrubbing inside `DatabaseAuditLogger` and configurable log retention pruning.

## 24. Deployment Architecture
Target hosting is **Hostinger Business** shared hosting (single PHP 8.2+ web app, document root mapped to `public/`, MySQL/MariaDB database, HTTPS/TLS enforced, no Redis or persistent Node.js daemon). Register two cron tasks:
- `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1` (runs `attempts:reconcile-expired` every minute and `logs:prune-expired` daily).

Detailed checklist: [ENVIRONMENT_AND_HOSTING.md](architecture/ENVIRONMENT_AND_HOSTING.md).

## 25. User Manuals
Role-specific operational guides are provided separately:
- [Administrator Guide](guides/ADMIN_GUIDE.md)
- [Teacher Guide](guides/TEACHER_GUIDE.md)
- [Student Guide](guides/STUDENT_GUIDE.md)

## 26. Maintenance Procedures
- Monitor `storage/logs/` daily rotated logs (`LOG_CHANNEL=daily`, `LOG_DAYS=14`).
- Schedule automated off-site MySQL backups and periodically verify restoration in staging.
- Run `composer audit` and update maintained Laravel/PHP patch versions on staging before promoting to production.
- Configure `log_retention_days` inside Admin -> System Settings so `logs:prune-expired` complies with institutional retention policy.

## 27. Project Limitations
- Browser-based Secure Exam Mode deters and records observable events; it **cannot** lock down OS controls, block external cameras/secondary devices, or guarantee absolute cheating prevention.
- Local QA lacked `composer` in `PATH` (`composer audit` pending) and Mozilla Firefox (not installed).
- Concurrent multi-user capacity has **not** yet been load-tested against live MySQL/InnoDB on Hostinger Business.

## 28. Future Enhancements
- Optional `PhpSpreadsheet` XLSX package installation on verified hosting extensions.
- Optional Safe Exam Browser (SEB) header/key integration for institutional lab environments.
- Accessible math/LaTeX equation rendering and question media attachments.
- Two-factor authentication (TOTP) for Administrator and Teacher accounts.
- Automated staging load tests and CI/CD pipeline (`composer audit` + Pint + PHPUnit).

## 29. Planned Four-Member Team Responsibilities
The following reflects the **planned team workstream distribution** documented in [PRODUCT_BACKLOG_AND_PLANNING.md](requirements/PRODUCT_BACKLOG_AND_PLANNING.md) §6 (individual Git commit attribution is not asserted here):
- **Muhammad Saim Munir**: Backend Architecture, Database & Exam Engine.
- **Uzair Rashid**: Frontend, UI/UX (Stitch) & Secure Exam Interface.
- **Hasnain Khan**: Question Bank, Bulk Imports, Grading & Exports.
- **Hassan Farhan**: QA Engineering, Security Testing & Deployment.

## 30. Conclusion
SafeClick delivers a clean, maintainable, server-authoritative online examination platform satisfying all 20 documented functional requirements (`FR-01`–`FR-20`) and verified by 52 automated tests (639 assertions), Laravel Pint, and a 21-screen browser audit. Completing the remaining pre-production operational checks (`composer audit`, Edge/Firefox live fullscreen testing, MySQL staging load check, and Hostinger cron/backup verification) will prepare SafeClick for live institutional deployment.
