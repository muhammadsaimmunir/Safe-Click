# SafeClick — Requirements Traceability Matrix

**Authoritative Sources**:
- [SafeClick_Project_Proposal_PHP.docx](requirements/SafeClick_Project_Proposal_PHP.docx)
- [SafeClick_Complete_Project_Documentation_PHP.docx](requirements/SafeClick_Complete_Project_Documentation_PHP.docx)

**Phase 1 Baseline Specifications**:
- [SRS.md](requirements/SRS.md)
- [USER_STORIES_AND_USE_CASES.md](requirements/USER_STORIES_AND_USE_CASES.md)
- [PRODUCT_BACKLOG_AND_PLANNING.md](requirements/PRODUCT_BACKLOG_AND_PLANNING.md)

**Phase 2 Architecture & Database Specifications**:
- [SYSTEM_ARCHITECTURE.md](architecture/SYSTEM_ARCHITECTURE.md)
- [DIAGRAMS.md](architecture/DIAGRAMS.md)
- [DATABASE_DESIGN.md](architecture/DATABASE_DESIGN.md)
- [ROUTE_AND_API_CONTRACTS.md](architecture/ROUTE_AND_API_CONTRACTS.md)
- [ADRS.md](architecture/ADRS.md)

**Phase 14 Final Engineering Documentation & Guides**:
- [SAFECLICK_FINAL_DOCUMENTATION.md](SAFECLICK_FINAL_DOCUMENTATION.md)
- [ADMIN_GUIDE.md](guides/ADMIN_GUIDE.md) · [TEACHER_GUIDE.md](guides/TEACHER_GUIDE.md) · [STUDENT_GUIDE.md](guides/STUDENT_GUIDE.md)
- [PHASE_13_QA_AND_SECURITY_REPORT.md](testing/PHASE_13_QA_AND_SECURITY_REPORT.md) · [FINAL_UI_CONSISTENCY_REPORT.md](design/FINAL_UI_CONSISTENCY_REPORT.md)

**Status Legend**:
- `Phase 1 Baselined` — Fully specified in SRS, User Stories, Use Cases, and Product Backlog.
- `Phase 2 Designed` — Architecture, module contracts, normalized ERD, routes, and ADRs finalized in Phase 2.
- `In Progress` — Under active implementation.
- `Implemented` — Code complete, awaiting verification.
- `Verified` — Acceptance criteria and automated/manual tests passed.

---

## 1. Functional Requirements (`FR-01` – `FR-20`)

| ID | Requirement | SRS Ref | User Stories | Use Cases | Backlog (`PBI`) | Phase & Milestone | Acceptance Test | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **FR-01** | Authentication | SRS §3 (`FR-01`), [PUBLIC_AND_AUTH_SCREENS.md](design/PUBLIC_AND_AUTH_SCREENS.md) | `US-01` | `UC-01` | `PBI-03` | Phase 5 (`M1`) | `AT-01` (`AuthenticationTest`: login/logout, session regen, rate limit, reset) | **Verified** (Phase 5) |
| **FR-02** | Role-based access | SRS §2, §3 (`FR-02`), [ADMIN_PORTAL_SCREENS.md](design/ADMIN_PORTAL_SCREENS.md) | `US-02` | `UC-02` | `PBI-04` | Phase 5 (`M1`) | `AT-02` (`AuthorizationAndAdminTest`, `FoundationAndUiTest`: RBAC & 403) | **Verified** (Phase 5) |
| **FR-03** | User management | SRS §3 (`FR-03`), [ADMIN_PORTAL_SCREENS.md](design/ADMIN_PORTAL_SCREENS.md) | `US-03` | `UC-02` | `PBI-04` | Phase 5 (`M1`) | `AT-03` (`AuthorizationAndAdminTest`: CRUD, role assign, final-admin guard) | **Verified** (Phase 5) |
| **FR-04** | Academic structure | SRS §3 (`FR-04`), [ADMIN_PORTAL_SCREENS.md](design/ADMIN_PORTAL_SCREENS.md) | `US-04` | `UC-03` | `PBI-06` | Phase 5/6 (`M1`/`M2`) | `AT-04` (`AuthorizationAndAdminTest`: subjects, domains, topics, classes, groups) | **Verified** (Phase 5) |
| **FR-05** | Question management | SRS §3 (`FR-05`), §5.9, [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-05` | `UC-04` | `PBI-07`, `PBI-24` | Phase 6 (`M2`) | `AT-05`, `AT-OPT-01` (`QuestionBankAndImportTest`, `ObjectiveMarkingAndCsvParserTest`) | **Verified** (Phase 6) |
| **FR-06** | Bulk import | SRS §3 (`FR-06`), [CSV_IMPORT_SPEC.md](architecture/CSV_IMPORT_SPEC.md), [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-06` | `UC-05` | `PBI-08`, `PBI-25` | Phase 6 (`M2`) | `AT-06`, `AT-OPT-02` (`QuestionBankAndImportTest`, `ObjectiveMarkingAndCsvParserTest`) | **Verified** (Phase 6) |
| **FR-07** | Exam creation | SRS §3 (`FR-07`), §5.1–5.4, [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-07` | `UC-06` | `PBI-09` | Phase 7 (`M3`) | `AT-07` (`ExamSelectionAndEligibilityTest`, `ExamBuilderAndAssignmentTest`: 7-step builder, pool sufficiency, schedule & immutability) | **Verified** (Phase 7) |
| **FR-08** | Assignment | SRS §3 (`FR-08`), [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-08` | `UC-07` | `PBI-10` | Phase 7 (`M3`) | `AT-08` (`ExamBuilderAndAssignmentTest`, `ExamSelectionAndEligibilityTest`: deduplicated class/group/student targets & ownership) | **Verified** (Phase 7) |
| **FR-09** | Exam attempt | SRS §3 (`FR-09`), §5.3–5.4, [STUDENT_AND_EXAM_ROOM_SCREENS.md](design/STUDENT_AND_EXAM_ROOM_SCREENS.md) | `US-09`, `US-10` | `UC-08` | `PBI-11`, `PBI-12` | Phase 8 (`M3`) | `AT-09A`, `AT-09B` (`StudentExamEngineTest`, `AttemptLifecycleAndDeadlineTest`: eligibility, persistent order & `BR-02` key strip) | **Verified** (Phase 8) |
| **FR-10** | Autosave | SRS §3 (`FR-10`), §5.8, [STUDENT_AND_EXAM_ROOM_SCREENS.md](design/STUDENT_AND_EXAM_ROOM_SCREENS.md) | `US-11` | `UC-09` | `PBI-13` | Phase 8 (`M3`) | `AT-10` (`StudentExamEngineTest`, `AttemptLifecycleAndDeadlineTest`: `client_seq` stale guard, refresh/session recovery) | **Verified** (Phase 8) |
| **FR-11** | Secure exam controls | SRS §3 (`FR-11`), [SECURE_MODE_COMPATIBILITY.md](architecture/SECURE_MODE_COMPATIBILITY.md), [STUDENT_AND_EXAM_ROOM_SCREENS.md](design/STUDENT_AND_EXAM_ROOM_SCREENS.md) | `US-13` | `UC-08`, `UC-10` | `PBI-18` | Phase 9 (`M4`) | `AT-11` (`SecureMonitoringTest` + Chrome CDP E2E: fullscreen entry/denial/unsupported, scoped restrictions) | **Verified** (Phase 9) |
| **FR-12** | Activity logging | SRS §3 (`FR-12`), [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-14`, `US-21` | `UC-10`, `UC-12` | `PBI-19`, `PBI-21` | Phase 9 (`M4`) | `AT-12`, `AT-12B` (`SecureMonitoringTest` + Chrome CDP E2E: dedup, rate limit, Live Attempts & timeline) | **Verified** (Phase 9) |
| **FR-13** | Interruption handling | SRS §3 (`FR-13`), §5.6–5.7, [STUDENT_AND_EXAM_ROOM_SCREENS.md](design/STUDENT_AND_EXAM_ROOM_SCREENS.md) | `US-15` | `UC-10` | `PBI-20` | Phase 9 (`M4`) | `AT-13` (`SecureMonitoringTest` + Chrome CDP E2E: 10s lock, user click return, repeat exit, timer policy) | **Verified** (Phase 9) |
| **FR-14** | Timer and submission | SRS §3 (`FR-14`), §5.4, §5.7–5.8, [STUDENT_AND_EXAM_ROOM_SCREENS.md](design/STUDENT_AND_EXAM_ROOM_SCREENS.md) | `US-12` | `UC-11` | `PBI-14` | Phase 8 (`M3`) | `AT-14` (`AttemptLifecycleAndDeadlineTest`, `StudentExamEngineTest`: UTC cap, idempotent lock & cron reconciler) | **Verified** (Phase 8) |
| **FR-15** | MCQ evaluation | SRS §3 (`FR-15`), §5.1, §5.10, [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-16` | `UC-11` | `PBI-15`, `PBI-24` | Phase 8 (`M3`) / Phase 10 (`M5`) | `AT-15` (`EvaluationStrategiesAndScoringTest`, `EvaluationAndResultManagementTest`: single/multi strategies, floor & recalculation) | **Verified** (Phase 10) |
| **FR-16** | Written evaluation | SRS §3 (`FR-16`), §5.10, [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-17` | `UC-13` | `PBI-22` | Phase 10 (`M5`) | `AT-16` (`EvaluationAndResultManagementTest`: queue, rubric, blank-response handling, bounds & audit revisions) | **Verified** (Phase 10) |
| **FR-17** | Results | SRS §3 (`FR-17`), §5.2, §5.5, [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-18` | `UC-14` | `PBI-16` | Phase 8 (`M3`) / Phase 10 (`M5`) | `AT-17` (`EvaluationAndResultManagementTest`: pending guard, preview, release, student feedback & IDOR `403`) | **Verified** (Phase 10) |
| **FR-18** | Export | SRS §3 (`FR-18`), [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-19` | `UC-15` | `PBI-17`, `PBI-25` | Phase 11 (`M5`) | `AT-18` (`ExporterAndRetentionTest`, `AnalyticsExportsAndAuditTest`: formula-safe streaming CSV, optional XLSX 501 fallback, `403` scope) | **Verified** (Phase 11) |
| **FR-19** | Analytics | SRS §3 (`FR-19`), [TEACHER_PORTAL_SCREENS.md](design/TEACHER_PORTAL_SCREENS.md) | `US-20` | `UC-16` | `PBI-23` | Phase 11 (`M5`) | `AT-19` (`AnalyticsExportsAndAuditTest`: Teacher, Admin & Student DB aggregations + Chart.js views) | **Verified** (Phase 11) |
| **FR-20** | Audit trail | SRS §3 (`FR-20`), [ADMIN_PORTAL_SCREENS.md](design/ADMIN_PORTAL_SCREENS.md) | `US-03`, `US-21` | `UC-01`, `UC-02`, `UC-05`, `UC-06`, `UC-14`–`16` | `PBI-05` | Phase 5 (`M1`) – Phase 11 (`M5`) | `AT-20` (`ExporterAndRetentionTest`, `AnalyticsExportsAndAuditTest`, `FoundationServicesTest`, `AuthorizationAndAdminTest`) | **Verified** (Phase 11 Full Coverage & Retention) |

---

## 2. Non-Functional Requirements (`NFR-01` – `NFR-08`)

| ID | Category | SRS Reference | Verification Method & Target Phase | Status |
| :--- | :--- | :--- | :--- | :--- |
| **NFR-01** | Security | SRS §4 (`NFR-01`) | `AT-SEC-01`: `Phase13SecurityAndHardeningTest`, CSP/HSTS, `local.serve=false`, SQLi/XSS/CSRF/IDOR/upload/rate-limit checks ([PHASE_13_QA_AND_SECURITY_REPORT.md](testing/PHASE_13_QA_AND_SECURITY_REPORT.md)) | **Verified** (Phase 13; `composer audit` pending) |
| **NFR-02** | Performance | SRS §4 (`NFR-02`) | Indexed schema, streaming exports & 30-student in-process benchmark (`p50`: `24.8ms` init, `1.2ms` autosave, `26.5ms` analytics) | **Verified Baseline** (Staging MySQL test pending) |
| **NFR-03** | Reliability | SRS §4 (`NFR-03`) | Recovery tests (`AT-10`, `AT-14`): refresh, offline queue, stale `client_seq`, duplicate submit idempotency & cron expiry reconciler | **Verified** (Phases 8 & 13) |
| **NFR-04** | Usability | SRS §4 (`NFR-04`), [DESIGN_SYSTEM.md](design/DESIGN_SYSTEM.md), [FINAL_UI_CONSISTENCY_REPORT.md](design/FINAL_UI_CONSISTENCY_REPORT.md) | Stitch alignment, Lucide-only UI, zero emojis, reduced-motion CSS, keyboard focus & 21-screen Chrome responsive audit (`Phase12UiPolishAndPublicPagesTest`) | **Verified** (Phase 12) |
| **NFR-05** | Compatibility | SRS §4 (`NFR-05`) | Shared-hosting PHP 8.2/MySQL + Chrome CDP E2E fullscreen & unsupported-browser fallback checks ([SECURE_MODE_COMPATIBILITY.md](architecture/SECURE_MODE_COMPATIBILITY.md)) | **Verified** (Phases 9 & 12) |
| **NFR-06** | Maintainability | SRS §4 (`NFR-06`), [ENVIRONMENT_AND_HOSTING.md](architecture/ENVIRONMENT_AND_HOSTING.md) | SOLID/modular MVC architecture, DI contracts (`SafeClickServiceProvider`), migrations, Laravel Pint & PHPUnit full suite | **Verified** (Phases 4–12) |
| **NFR-07** | Privacy | SRS §4 (`NFR-07`) | Minimal data audit, zero webcam/biometric capture, `DatabaseAuditLogger` key redaction, `LogRetentionService` (`ExporterAndRetentionTest`) & public `/privacy` | **Verified** (Phases 11 & 12) |
| **NFR-08** | Availability | SRS §4 (`NFR-08`), [HOSTINGER_DEPLOYMENT_GUIDE.md](deployment/HOSTINGER_DEPLOYMENT_GUIDE.md) | Deployment guide, rollback, cron & backup/restore checklist prepared ([PRE_DEPLOYMENT_READINESS_REPORT.md](deployment/PRE_DEPLOYMENT_READINESS_REPORT.md)); live deploy awaits explicit approval | **Prepared (Awaiting Approval)** |

---

## 3. Core Business Rules (`BR-01` – `BR-09`)

| ID | Business Rule (SRS §6) | Enforced In | Test Coverage | Status |
| :--- | :--- | :--- | :--- | :--- |
| **BR-01** | Students access only assigned exams within active window | `UC-08`, `PBI-11`, `PBI-12` | `ExamEligibilityService`, `StudentExamEngineTest` | **Verified** (Phase 8) |
| **BR-02** | Answer keys never transmitted to student browser pre-submission/release | `UC-08`, `PBI-12` | `AttemptQueryService`, `StudentExamEngineTest` | **Verified** (Phase 8) |
| **BR-03** | Each attempt stores its own question order and option order | `UC-08`, `PBI-12` | `AttemptInitializationService`, `StudentExamEngineTest` | **Verified** (Phase 8) |
| **BR-04** | Server time controls exam availability and remaining duration | `UC-08`, `UC-11`, `PBI-14` | `AttemptLifecycleAndDeadlineTest` | **Verified** (Phase 8) |
| **BR-05** | Autosave requests authenticated, authorized, and bound to active attempt | `UC-09`, `PBI-13` | `AutosaveService`, `StudentExamEngineTest` | **Verified** (Phase 8) |
| **BR-06** | Duplicate submissions never create duplicate results | `UC-11`, `PBI-14` | `AttemptSubmissionService`, `StudentExamEngineTest` | **Verified** (Phase 8) |
| **BR-07** | Written marks remain pending until teacher review completes | `UC-11`, `UC-13`, `PBI-16`, `PBI-22` | `ObjectiveEvaluationService`, `WrittenEvaluationService`, `EvaluationAndResultManagementTest` | **Verified** (Phase 10) |
| **BR-08** | Activity logs are review evidence, never automatic misconduct proof | `UC-10`, `UC-12`, `PBI-19`, `PBI-21` | `AttemptMonitoringService`, `SecureMonitoringTest`, Chrome CDP E2E | **Verified** (Phase 9) |
| **BR-09** | Exports restricted to teacher's permitted classes/exams & Admin scope | `UC-15`, `PBI-17` | `ReportExportController`, `AnalyticsExportsAndAuditTest` | **Verified** (Phase 11) |

---

## 4. Hosting & Deployment Requirements (`DEP-01` – `DEP-10`)

| ID | Requirement | Verification Gate | Status |
| :--- | :--- | :--- | :--- |
| **DEP-01** | Verify Hostinger Business PHP 8.x, MySQL/MariaDB, storage, DB limits, SSL, backups, cron, SSH & Composer | `PBI-01` / Pre-Phase 4 | Local Audited; Hostinger hPanel Pending User Check |
| **DEP-02** | Confirm Laravel vs. custom PHP MVC fallback from `DEP-01` | `PBI-01` / Pre-Phase 4 | Laravel 12 (`^12.0`, PHP `^8.2`) Locked Locally |
| **DEP-03** | Create dedicated MySQL/MariaDB database and least-privilege DB user | Phase 12 (`PBI-27`) | Phase 2 Designed |
| **DEP-04** | Keep `.env` secrets outside public web root; never commit production secrets | Phase 4 & 12 (`PBI-02`, `PBI-27`) | Phase 2 Designed |
| **DEP-05** | Point web root to `public/`; block public access to `.env`, SQL backups, logs, uploads | Phase 12 (`PBI-27`) | Phase 2 Designed |
| **DEP-06** | Enable HTTPS and `HttpOnly`/`Secure`/`SameSite` session cookies | Phase 12 (`PBI-27`) | Phase 2 Designed |
| **DEP-07** | Run migrations/schema and securely provision initial Admin account | Phase 12 (`PBI-27`) | Phase 2 Designed |
| **DEP-08** | Configure cron only for required maintenance, cleanup, or notifications | Phase 12 (`PBI-27`) | Phase 2 Designed |
| **DEP-09** | Run full live smoke tests (auth, RBAC, import, attempt, autosave, timer, submit, export, backup) | Phase 12 (`PBI-27`) | Phase 2 Designed |
| **DEP-10** | Establish update cadence, error logging, backups, and rollback plan | Phase 12 (`PBI-27`) | Phase 2 Designed |
