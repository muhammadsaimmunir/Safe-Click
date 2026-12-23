# SafeClick — Architecture Decision Records (ADRs)

---

## `ADR-001`: Modular Laravel Monolith for Shared Hosting Compatibility
- **Status**: Accepted
- **Context**: SafeClick targets academic evaluation and Hostinger Business shared hosting (`DEP-01`, `DEP-02`), where permanent Redis instances or supervisor queue daemons cannot be assumed.
- **Decision**: Build SafeClick as a single Laravel PHP 8.x Modular Monolith (`app/Modules/*`) using MySQL/MariaDB for persistence, `database` session/cache/rate-limiter drivers, synchronous ACID transactions for critical workflows, and optional lightweight cron for housekeeping.
- **Alternatives Considered**: Microservices (rejected by constraints), mandatory Redis/Horizon workers (rejected due to shared-hosting incompatibility), raw custom PHP MVC (kept strictly as fallback only if Phase 4 hosting audit blocks Laravel).
- **Consequences**: Zero external daemon dependencies, clean OOP/SOLID module boundaries, and straightforward deployment via `public/` document root.

---

## `ADR-002`: Immutable Question Versioning & Attempt Snapshot Isolation
- **Status**: Accepted
- **Context**: Teachers may edit or archive questions in the Question Bank (`FR-05`) while or after students have attempted exams using those questions.
- **Decision**: Separate logical `questions` from immutable `question_versions` (and `question_options` bound to `question_version_id`). Exams pin `question_version_id` in `exam_questions`, and attempts freeze per-student ordering in `attempt_questions` and `attempt_option_orders`. Editing a used question creates a new `question_version` rather than mutating historical snapshots.
- **Alternatives Considered**: Mutating `questions` in place (rejected: corrupts historical answers and grading), cloning full question JSON blobs into every attempt (harder to query analytics per question).
- **Consequences**: Complete historical auditability and per-attempt order consistency (`BR-03`) with clean relational analytics across versions.

---

## `ADR-003`: Server-Authoritative UTC Timing & Hard Window Cutoff
- **Status**: Accepted
- **Context**: Client clocks can be manipulated or skewed across timezones (`BR-04`).
- **Decision**: All timestamps (`start_at`, `end_at`, `started_at`, `effective_end_at`, `submitted_at`, `saved_at`) are generated and persisted in **UTC** via an injectable `ServerClockInterface`. On attempt start, the server computes `effective_end_at = min(started_at + duration_seconds, exam.end_at)`. UI displays localized times and a countdown synced to `remaining_seconds`.
- **Alternatives Considered**: Relying on client-reported remaining seconds or storing local server timezone datetimes (rejected: vulnerable to clock tampering and DST bugs).
- **Consequences**: Deterministic deadlines, simplified unit testing via `FrozenTestClock`, and zero client-clock trust.

---

## `ADR-004`: Transactional Idempotent Submission & Stale-Write Autosave Guard
- **Status**: Accepted
- **Context**: Network retries, double-clicks, or simultaneous timer auto-submits can cause duplicate results (`BR-06`), while out-of-order autosave requests can overwrite newer student answers (`FR-10`).
- **Decision**:
  1. `AttemptSubmissionService` locks the `attempts` row (`SELECT ... FOR UPDATE`), returns existing results idempotently if already finalized, and relies on `UNIQUE(attempt_id)` on `results`.
  2. `AutosaveService` enforces a monotonic `client_seq` guard (`client_seq > stored_client_seq`) alongside `status = 'in_progress'` and `nowUtc() <= effective_end_at + 30s grace`.
- **Consequences**: Zero duplicate results and zero lost/clobbered answers under concurrent or flaky network conditions.

---

## `ADR-005`: Strategy Pattern for Selection, Objective Marking & Reporting
- **Status**: Accepted
- **Context**: SafeClick supports manual vs. rule-based random question selection (`FR-07`), single-answer vs. optional multi-select MCQ marking (`FR-15`), and CSV vs. optional XLSX import/export (`FR-06`, `FR-18`).
- **Decision**: Define narrow Strategy interfaces (`QuestionSelectionStrategyInterface`, `ObjectiveMarkingStrategyInterface`, `QuestionImportParserInterface`, `ReportExporterInterface`) bound in Laravel's DI container.
- **Consequences**: Open/Closed extensibility without conditional bloat in controllers or domain services, and isolated unit testability.

---

## `ADR-006`: Deterrence/Detection-Honest Secure Exam Mode
- **Status**: Accepted
- **Context**: Standard web browsers cannot prevent external devices, OS shortcuts, or silent fullscreen forcing (`Proposal §5`, `Docs §7`).
- **Decision**: Implement fullscreen request on user-gesture `Start Exam`, restricted page actions (`copy`/`paste`/`contextmenu`), supported event logging (`activity_logs`), and a locked 10-second interruption overlay with a user-operated **Return to Fullscreen** button (`FR-11`–`FR-13`). Activity logs are surfaced strictly as review evidence (`BR-08`), never automated cheating verdicts.
- **Consequences**: Honest security posture, predictable cross-browser behavior, and preserved academic due process.

---

## `ADR-007`: Formula-Safe CSV Baseline with Optional `PhpSpreadsheet` Adapter
- **Status**: Accepted
- **Context**: Bulk imports (`FR-06`) and result exports (`FR-18`) must work reliably on shared hosting while guarding against CSV spreadsheet formula injection and malicious file uploads.
- **Decision**: Implement native PHP CSV parsing/streaming as the mandatory baseline, neutralizing export cells beginning with `=`, `+`, `-`, `@`, `\t`, or `\r` with a leading `'`. Encapsulate XLSX behind optional `PhpSpreadsheet` adapters checked against hosting extensions. Store uploaded files strictly outside `public/`.
- **Consequences**: Guaranteed baseline import/export even on minimal PHP setups, with clean XLSX upgradeability.

---

## `ADR-008`: Database-Backed Sessions, Cache & Rate Limiting
- **Status**: Accepted
- **Context**: Shared hosting typically lacks Redis/Memcached.
- **Decision**: Configure Laravel's `SESSION_DRIVER=database`, `CACHE_STORE=database`, and database-backed rate limiter, with `HttpOnly`, `Secure` (in HTTPS), and `SameSite=Lax` cookie attributes.
- **Consequences**: Reliable session/throttle behavior across PHP processes on Hostinger without extra services.
