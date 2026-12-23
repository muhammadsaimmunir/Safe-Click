# SafeClick — Product Backlog, Agile Plan, Risk Register & Team Matrix

**Project**: SafeClick — Secure Online Examination & Assessment Platform  
**Methodology**: Iterative Agile with verifiable incremental milestones (aligned with Complete Documentation Section 18 & Appendix B)

---

## 1. MVP Scope vs. Advanced Feature Scope

### 1.1 MVP Scope (Appendix B Core — Milestone Target: Early Demonstrable End-to-End Platform)
1. **Auth & RBAC Core (`FR-01`, `FR-02`, `FR-03`)**: Login, logout, password reset, strict Admin/Teacher/Student middleware & policies, Admin user CRUD, base audit logging (`FR-20`).
2. **Academic & Question Bank Core (`FR-04`, `FR-05`, `FR-06`)**: Subjects, topics, classes, manual single-answer MCQ creation, CSV template download, CSV validation preview & import.
3. **Timed Exam Builder & Assignment (`FR-07`, `FR-08`)**: Exam creation (duration, start/end window, attempt limit, pass threshold, negative marking, randomization) and assignment to classes/students.
4. **Student Attempt Engine (`FR-09`, `FR-10`, `FR-14`)**: Instructions & readiness check, frozen per-attempt question/option order, periodic & change-triggered autosave, reconnection restore, authoritative server timer, transactional idempotent submission.
5. **Objective Evaluation, Release & CSV Export (`FR-15`, `FR-17`, `FR-18`)**: Server-side MCQ auto-scoring, manual result release, student released result view, formula-safe CSV export.

### 1.2 Advanced Feature Scope (Post-MVP Mandatory & Optional Extensions)
1. **Secure Exam Mode (`FR-11`, `FR-12`, `FR-13`)**: Fullscreen request on user gesture, exam-page copy/paste/context-menu/selection restrictions, `visibilitychange`/`fullscreenchange`/`focus`/reconnect/shortcut logging, locked 10-second interruption overlay, user-operated Return to Fullscreen, teacher activity-log review.
2. **Written Evaluation & Rubrics (`FR-05`, `FR-16`)**: Short/long descriptive question authoring, pending written review workflow, teacher marks & feedback entry, rubric guidance, post-submission result recalculation.
3. **Analytics & Full Audit Trail (`FR-19`, `FR-20`)**: Live SQL-backed Chart.js dashboards (class averages, score distributions, question performance, participation summaries) and searchable Admin audit trail.
4. **Optional Scope Extensions**:
   - Excel `.xlsx` question import and result export via `PhpSpreadsheet` (if verified compatible with Hostinger Business PHP extensions).
   - Multiple-select MCQ question type.
   - Student self-export of released individual report (if enabled by institution setting).
5. **Deferred Future Enhancements (Post-v1.0)**: Safe Exam Browser integration, AI-assisted question drafting/recommendation, multi-language UI, authorized LMS APIs.

---

## 2. Incremental Agile Milestones & SDLC Phase Mapping

| Milestone | SDLC Phases Covered | Key Incremental Outcome | Mapped FRs | Verification Gate |
| :--- | :--- | :--- | :--- | :--- |
| **M0 — Governance & Blueprint** | Phases 1–3 | Approved SRS, User Stories/Use Cases, Architecture/ERD/Routes, Google Stitch UI/UX & Brand Tokens | All (`FR-01`–`FR-20` baselined) | Document review & Stitch design sign-off |
| **M1 — Foundation & Auth** | Phases 4–5 | Hostinger check, Laravel/MVC skeleton, migrations, secure auth, RBAC, Admin user CRUD, audit log foundation | `FR-01`, `FR-02`, `FR-03`, `FR-20` | `AT-01`–`AT-03`, `AT-20` |
| **M2 — Academic & Question Bank** | Phase 6 | Subjects/topics/classes, MCQ & written question CRUD, CSV template & preview import | `FR-04`, `FR-05`, `FR-06` | `AT-04`–`AT-06` |
| **M3 — Exam Builder & Engine (MVP Complete)** | Phases 7–8 (+ MVP `FR-15`/`17`/`18`) | Exam builder, random selection, assignment, student attempt engine, autosave, server timer, submit, MCQ auto-grade, release & CSV export | `FR-07`, `FR-08`, `FR-09`, `FR-10`, `FR-14`, `FR-15`, `FR-17`, `FR-18` | `AT-07`–`AT-10`, `AT-14`, `AT-15`, `AT-17`, `AT-18` |
| **M4 — Secure Exam Mode** | Phase 9 | Fullscreen request, page restrictions, event logging, 10s interruption overlay, teacher activity review | `FR-11`, `FR-12`, `FR-13` | `AT-11`–`AT-13` (Browser Automation) |
| **M5 — Written Grading, Analytics & Optional Extensions** | Phase 10 | Written grading & feedback, recalculation, Chart.js analytics, full Admin audit UI, optional XLSX / multi-select MCQ | `FR-16`, `FR-19`, `FR-20` (+ optional `FR-05`/`06`/`18`) | `AT-16`, `AT-19`, `AT-20` |
| **M6 — Hardening & Hostinger Launch** | Phases 11–12 | Full PHPUnit + Security + Recovery + Browser compatibility suite, live Hostinger deployment, backups, user manual | All (`FR-01`–`FR-20`, `NFR-01`–`NFR-08`, `DEP-01`–`DEP-10`) | Full Regression & Live Smoke Tests |

---

## 3. Product Backlog (`PBI-01` – `PBI-27`)

| ID | Backlog Item | Priority | FR / NFR | Dependencies | Target Phase | Acceptance Test |
| :--- | :--- | :---: | :--- | :--- | :---: | :---: |
| `PBI-01` | Hostinger Business compatibility audit (PHP 8.x, DB, SSH, Composer, extensions) | Must (P0) | `DEP-01`, `DEP-02` | None | Phase 4 | `AT-DEP-01` |
| `PBI-02` | Project bootstrap, environment config, DB migrations & brand layout shell | Must (P0) | `NFR-04`, `NFR-06` | `PBI-01` | Phase 4 | `AT-ENV-01` |
| `PBI-03` | Authentication, CSRF, session hardening, password reset & login rate limiting | Must (P0) | `FR-01`, `NFR-01` | `PBI-02` | Phase 5 | `AT-01` |
| `PBI-04` | RBAC middleware, ownership policies & Admin User Management | Must (P0) | `FR-02`, `FR-03` | `PBI-03` | Phase 5 | `AT-02`, `AT-03` |
| `PBI-05` | Immutable `audit_logs` service & Admin audit viewer | Should (P1) | `FR-20` | `PBI-04` | Phase 5 / 10 | `AT-20` |
| `PBI-06` | Academic structure CRUD (subjects, domains, topics, classes, enrollments) | Must (P0) | `FR-04` | `PBI-04` | Phase 6 | `AT-04` |
| `PBI-07` | Question Bank CRUD (Single MCQ, Short & Long written + versioning guard) | Must (P0) | `FR-05` | `PBI-06` | Phase 6 | `AT-05` |
| `PBI-08` | Official CSV template download & bulk CSV import with validation preview | Must (P0) | `FR-06`, `NFR-01` | `PBI-07` | Phase 6 | `AT-06` |
| `PBI-09` | Exam Builder (configuration, manual selection, rule-based random selection) | Must (P0) | `FR-07` | `PBI-07` | Phase 7 | `AT-07` |
| `PBI-10` | Exam Assignment to classes, groups & selected students | Must (P0) | `FR-08` | `PBI-09`, `PBI-06` | Phase 7 | `AT-08` |
| `PBI-11` | Student exam list, instructions page & readiness gate | Must (P0) | `FR-09`, `BR-01` | `PBI-10` | Phase 8 | `AT-09A` |
| `PBI-12` | Attempt initialization with frozen question/option order & stripped answer keys | Must (P0) | `FR-09`, `BR-02`, `BR-03` | `PBI-11` | Phase 8 | `AT-09B` |
| `PBI-13` | Periodic & on-change autosave API + offline queue & reconnect restore | Must (P0) | `FR-10`, `BR-05`, `NFR-03` | `PBI-12` | Phase 8 | `AT-10` |
| `PBI-14` | Server-authoritative timer & transactional idempotent submission | Must (P0) | `FR-14`, `BR-04`, `BR-06` | `PBI-12` | Phase 8 | `AT-14` |
| `PBI-15` | Automatic MCQ evaluation (marks + optional negative marking floor at 0) | Must (P0) | `FR-15` | `PBI-14` | Phase 8 / 10 | `AT-15` |
| `PBI-16` | Controlled result release & Student released-results / attempt history views | Must (P0) | `FR-17`, `BR-07` | `PBI-15` | Phase 8 / 10 | `AT-17` |
| `PBI-17` | Formula-safe CSV export of authorized exam results | Must (P0) | `FR-18`, `BR-09` | `PBI-15` | Phase 8 / 10 | `AT-18` |
| `PBI-18` | Secure Exam Mode: fullscreen request & copy/paste/context-menu restrictions | Must (P1) | `FR-11`, `NFR-05` | `PBI-12` | Phase 9 | `AT-11` |
| `PBI-19` | Secure Exam Mode: browser activity event listener & `activity_logs` API | Must (P1) | `FR-12`, `BR-08` | `PBI-18` | Phase 9 | `AT-12` |
| `PBI-20` | Secure Exam Mode: 10-second interruption overlay & user-click fullscreen return | Must (P1) | `FR-13` | `PBI-18`, `PBI-19` | Phase 9 | `AT-13` |
| `PBI-21` | Teacher live/completed attempt monitor & activity-log timeline viewer | Must (P1) | `FR-12`, `FR-17` | `PBI-19` | Phase 9 | `AT-12B` |
| `PBI-22` | Written evaluation queue, rubric view, marks & feedback + result recalculation | Must (P1) | `FR-16`, `BR-07` | `PBI-14` | Phase 10 | `AT-16` |
| `PBI-23` | Chart.js performance analytics (class averages, distributions, item accuracy) | Must (P1) | `FR-19` | `PBI-15`, `PBI-22` | Phase 10 | `AT-19` |
| `PBI-24` | Optional: Multiple-select MCQ support in bank, exam engine & scoring | Could (P2) | `FR-05`, `FR-15` | `PBI-07`, `PBI-15` | Phase 10 | `AT-OPT-01` |
| `PBI-25` | Optional: XLSX question import & result export via `PhpSpreadsheet` | Could (P2) | `FR-06`, `FR-18` | `PBI-01`, `PBI-08`, `PBI-17` | Phase 10 | `AT-OPT-02` |
| `PBI-26` | Security, recovery, load & cross-browser automation verification suite | Must (P0) | `NFR-01`–`NFR-05` | `PBI-03`–`PBI-23` | Phase 11 | `AT-SEC-01` |
| `PBI-27` | Hostinger Business deployment, HTTPS/cookies, cron, backups & handover docs | Must (P0) | `DEP-03`–`DEP-10`, `NFR-08` | `PBI-26` | Phase 12 | `AT-DEP-02` |

---

## 4. Risk Register (`RSK-01` – `RSK-10`)

| ID | Risk Description | Likelihood | Impact | Mitigation Strategy | Owner |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `RSK-01` | **Hostinger plan lacks SSH/Composer or Laravel-compatible PHP version** | Medium | High | Run `DEP-01` check before Phase 4; keep domain/service logic decoupled so custom PHP MVC fallback remains viable if needed. | Backend & DevOps Lead |
| `RSK-02` | **Browser restrictions bypassed or inconsistent across browsers** | High | Medium | Frame Secure Exam Mode honestly as deterrence/detection (`BR-08`); rely on server timer/keys; test Chrome, Edge, Firefox; note SEB for future high-stakes use. | Frontend & QA Leads |
| `RSK-03` | **Student network drop or accidental refresh loses answers** | Medium | High | Debounced + periodic autosave, client `sessionStorage` retry queue, server state restoration, and 30s submission grace buffer. | Backend & Frontend Leads |
| `RSK-04` | **Double-submit / race condition creates duplicate results** | Medium | High | DB `UNIQUE(attempt_id)` on `results` + transactional `SELECT ... FOR UPDATE` idempotent submission handler. | Backend & DB Lead |
| `RSK-05` | **Malformed or malicious CSV/XLSX upload (XSS, formula injection, PHP payload)** | Medium | High | Strict MIME/extension/size check, store outside `public/`, preview-before-commit, Blade escaping, CSV formula prefix sanitization (`'`). | Backend & Security Lead |
| `RSK-06` | **IDOR or answer-key leakage in student API/HTML payloads** | Low | Critical | Dedicated student response DTOs stripping `is_correct`/`explanation`; enforce ownership & role middleware on every route + automated IDOR tests. | Security & Backend Leads |
| `RSK-07` | **Editing questions after attempts corrupts historical scores** | Medium | High | Enforce question snapshot/versioning once attempts exist (`SRS 5.9`); provide explicit audited Recalculate action when key fixes are needed. | DB & Backend Lead |
| `RSK-08` | **Client clock skew causes premature or late exam cutoffs** | High | Medium | Server clock is sole authority (`BR-04`); client displays synced countdown offset derived from server timestamps. | Backend & Frontend Leads |
| `RSK-09` | **Copyright or privacy violations in imports or monitoring** | Low | High | Enforce teacher-owned/open-licensed import policy; zero scraping; zero webcam/audio/biometric capture (`NFR-07`). | Project Lead / All |
| `RSK-10` | **Scope creep delays core MVP delivery** | Medium | Medium | Enforce Appendix B MVP milestone (`M3`) before optional XLSX, multi-select MCQs, or post-v1.0 enhancements. | Project Coordinator |

---

## 5. Definition of Done (DoD)

A Backlog Item, Milestone, or Phase is **Done** only when ALL of the following are verified:
1. **Requirements Met**: All mapped `FR`/`NFR`/`BR` rules and Given/When/Then acceptance criteria pass without weakening scope.
2. **Code Quality & Architecture**: Follows OOP, SOLID, DRY, KISS, thin controllers, dependency injection, and zero business logic in Blade or JavaScript.
3. **Security & Validation**: Server-side validation, CSRF protection, RBAC + ownership authorization, output escaping, and error handling implemented.
4. **UI/UX Compliance**: Uses SafeClick brand assets/tokens, Lucide SVG icons only (zero emojis), responsive Bootstrap 5, keyboard accessibility, and matches approved Stitch designs.
5. **No Fake Functionality**: Zero placeholder buttons, stubbed endpoints, or hardcoded analytics.
6. **Automated & Manual Tests**: Relevant PHPUnit (unit/feature/security) and/or browser automation checks executed after final edit with observed passing results.
7. **Documentation Updated**: `docs/REQUIREMENTS_TRACEABILITY.md`, `docs/PROJECT_STATUS.md`, and End-of-Phase 8-point report completed.

---

## 6. Proposed Four-Member Team Responsibility Matrix

Aligned with Complete Documentation Section 19 (5 workstreams distributed across the 4 team members with peer review on every deliverable):

| Team Member | Primary Workstream Ownership | Secondary / Peer Review Scope | Key Deliverables |
| :--- | :--- | :--- | :--- |
| **Muhammad Saim Munir** | **Backend Architecture, Database & Exam Engine** | Security review & Hostinger deployment | Laravel/MVC structure, migrations/ERD, Auth/RBAC, Exam Engine, Autosave, Server Timer, Scoring, Audit Trail |
| **Uzair Rashid** | **Frontend, UI/UX (Stitch) & Secure Exam Interface** | Usability & cross-browser compatibility | Brand tokens, Google Stitch wireframes, Blade/Bootstrap 5 views, Lucide/Chart.js UI, Secure Exam Mode JS & 10s overlay |
| **Hasnain Khan** | **Question Bank, Bulk Imports, Grading & Exports** | Requirements & documentation sync | Academic structure CRUD, Question Bank, CSV template & preview parser, Written grading UI, Formula-safe CSV/XLSX export |
| **Hassan Farhan** | **QA Engineering, Security Testing & Deployment** | End-to-end documentation & acceptance verification | PHPUnit & browser automation suites, IDOR/XSS/CSRF/SQLi checklists, recovery tests, Hostinger setup, User Guide |

*Note: All features require code/test review by at least one other team member prior to merging into the main branch.*
