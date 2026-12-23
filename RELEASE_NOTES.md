# SafeClick v1.0.0-rc1 — Release Notes

**Release Date**: 2026-12-12  
**Status**: Release Candidate (`v1.0.0-rc1`) — **Ready with Documented Limitations**

## Highlights
- Complete end-to-end online examination lifecycle (`FR-01` through `FR-20`) built on Laravel 12 (`^12.0`), PHP `8.2+`, MySQL/MariaDB, Blade, Bootstrap 5, Chart.js, and Lucide SVG icons.
- Server-authoritative UTC timing, answer-key exclusion (`BR-02`), immutable per-attempt question snapshots, revision-guarded autosave (`client_seq`), and idempotent submission (`BR-06`).
- Transparent browser-based Secure Exam Mode with fullscreen gate, 10-second exit interruption overlay, and teacher-reviewed activity telemetry (no webcam/biometric capture).
- Verified with **`53 passed (681 assertions)`** PHPUnit tests, Laravel Pint `passed`, and a 21-screen headless Chrome CDP visual/responsive audit.

## Key Artifacts
- Documentation: [SAFECLICK_FINAL_DOCUMENTATION.md](docs/SAFECLICK_FINAL_DOCUMENTATION.md)
- User Guides: [Admin](docs/guides/ADMIN_GUIDE.md) · [Teacher](docs/guides/TEACHER_GUIDE.md) · [Student](docs/guides/STUDENT_GUIDE.md)
- QA & Security: [PHASE_13_QA_AND_SECURITY_REPORT.md](docs/testing/PHASE_13_QA_AND_SECURITY_REPORT.md)
- Deployment: [HOSTINGER_DEPLOYMENT_GUIDE.md](docs/deployment/HOSTINGER_DEPLOYMENT_GUIDE.md) · [.env.production.example](.env.production.example)
- Acceptance Report: [FINAL_RELEASE_ACCEPTANCE_REPORT.md](docs/FINAL_RELEASE_ACCEPTANCE_REPORT.md)

## Known Limitations & Pre-Production Gates
- `composer audit` could not execute locally (`composer` binary absent from local `PATH`) — run before public deployment.
- Firefox is not installed on the local QA host; interactive desktop fullscreen checks in **Chrome, Edge, and Firefox** are required before live launch.
- Hostinger Business account telemetry, SMTP password-reset delivery, MySQL/InnoDB concurrency soak testing, and backup restoration drill remain pending stakeholder approval.
- Native XLSX import/export requires optional `phpoffice/phpspreadsheet`; CSV import/export works out of the box.
