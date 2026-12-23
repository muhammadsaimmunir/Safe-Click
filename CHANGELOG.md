# Changelog

All notable changes to **SafeClick — Secure Online Examination & Assessment Platform** are documented in this file.

## [1.0.0-rc1] - 2026-12-12

### Added
- **Authentication & Administration (`FR-01`–`FR-04`)**: Provisioned login/logout, password reset, login rate limiting, active-account gating, RBAC (`Admin`, `Teacher`, `Student`), profile/password updates, final-admin guard, and full Admin Portal.
- **Academic Structure**: Subjects, Domains, Topics, Classes, Student Groups, enrollments, and memberships.
- **Question Bank & Bulk Import (`FR-05`–`FR-06`)**: Single-choice MCQ, multi-select MCQ, short-answer, and long/descriptive items with immutable `question_versions` snapshots and validated UTF-8 CSV preview/import wizard (optional `PhpSpreadsheet` XLSX adapter).
- **7-Step Exam Builder & Assignment (`FR-07`–`FR-08`)**: Manual and rule-based random pool selection, shuffling, pass thresholds, negative marking, UTC windows, attempt limits, deduplicated assignments, preview, and lifecycle locks.
- **Student Exam Engine & Autosave (`FR-09`, `FR-10`, `FR-14`)**: Transactional attempt start, persisted shuffled order, answer-key stripping (`BR-02`), revision-guarded autosave (`client_seq`), offline queue/recovery, idempotent `FOR UPDATE` submission, and scheduled expiry reconciliation.
- **Secure Exam Mode & Monitoring (`FR-11`–`FR-13`)**: Fullscreen request gate, 10-second interruption overlay, scoped copy/paste/shortcut deterrence, telemetry allow-listing/deduplication/rate limiting, and teacher Live Attempts polling with review notes.
- **Evaluation, Results, Analytics & Exports (`FR-15`–`FR-20`)**: Strategy-based objective marking, written grading queue with rubrics and bounds checks, controlled result release, Teacher/Admin/Student Chart.js analytics, streaming formula-safe CSV exports, secret-scrubbed audit trails, and configurable retention pruning.
- **Public Pages, Guides & Release Prep**: Stitch-aligned landing page, `/help/technical-requirements`, `/privacy`, `/terms`, branded `403`/`404`/`429`/`500` error pages, 19 Chrome CDP screenshots, [SAFECLICK_FINAL_DOCUMENTATION.md](docs/SAFECLICK_FINAL_DOCUMENTATION.md), role guides (`docs/guides/`), [.env.production.example](.env.production.example), [HOSTINGER_DEPLOYMENT_GUIDE.md](docs/deployment/HOSTINGER_DEPLOYMENT_GUIDE.md), and [FinalReleaseAcceptanceTest.php](tests/Feature/FinalReleaseAcceptanceTest.php).

### Fixed & Hardened
- Fixed `UserRole` enum comparison defect (`DEF-01`) on public/error dashboard return links.
- Added `Content-Security-Policy` and HTTPS-conditional `Strict-Transport-Security` headers (`DEF-02`).
- Disabled automatic local serving (`'serve' => false`) on private local storage disk (`DEF-03`).
- Hardened live monitoring polling JS HTML escaping and badge allow-listing (`DEF-04`).
- Eliminated double-escaped `&amp;` strings in `<x-sc.card title="...">` headings across 9 Blade views, tightened `.sc-table` padding, and capped Chart.js `maxBarThickness: 44`.
