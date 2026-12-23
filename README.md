# SafeClick — Secure Online Examination & Assessment Platform

<p align="center">
  <img src="design/brand/safeclick-logo.svg" alt="SafeClick Logo" height="44">
</p>

SafeClick is a modular PHP/Laravel online examination and assessment platform engineered for academic institutions, universities, and training teams. It deploys as a single Laravel application compatible with standard PHP/MySQL shared hosting (such as Hostinger Business) without requiring Redis or a persistent Node.js server.

---

## Core Features

- **Provisioned Multi-Role Access (`Admin`, `Teacher`, `Student`)**: Session-based authentication, password reset, login rate limiting, active-account gating, RBAC middleware, and record-level authorization policies.
- **Academic Hierarchy Management**: Subjects, Domains, Topics, Classes, Student Groups, and student enrollments.
- **Versioned Question Bank & Bulk Import**: Single-choice MCQ, multi-select MCQ, short-answer, and long/descriptive items with immutable `question_versions` snapshots and validated UTF-8 CSV preview/import wizard (optional `PhpSpreadsheet` XLSX adapter).
- **7-Step Exam Builder & Assignment**: Manual selection or randomized topic/difficulty pool rules, shuffling, negative marking, pass thresholds, UTC availability windows, attempt limits, deduplicated assignments, and non-persisting preview.
- **Server-Authoritative Exam Engine**: Transactional attempt initialization, per-attempt shuffled order, strict answer-key stripping (`BR-02`), revision-guarded autosave (`client_seq`), offline queue/recovery, idempotent `FOR UPDATE` submission, and scheduled expiry reconciliation.
- **Browser Secure Exam Mode**: User-gesture fullscreen request, 10-second interruption overlay on exit, scoped copy/paste/shortcut deterrence, visibility/focus telemetry logging, and teacher Live Attempts polling with review notes.
- **Evaluation, Results & Analytics**: Strategy-based objective marking, written grading queue with rubrics and bounds checks, controlled result release, Chart.js analytics with explicit denominators, and streaming formula-safe CSV exports.
- **Governance & Security**: Secret-scrubbed audit logs, configurable retention pruning, CSP/HSTS/XSS/CSRF/IDOR protections, and private local file storage (`serve => false`).

---

## Architecture Overview

Modular Laravel monolith organized under `app/Modules/`:

- `Auth` · `Academic` · `QuestionBank` · `Examination` · `AttemptEngine` · `Monitoring` · `Evaluation` · `Reporting` · `Transfer` · `Governance` · `Shared`

Detailed specifications:
- [Final Software Engineering Documentation](docs/SAFECLICK_FINAL_DOCUMENTATION.md)
- [System Architecture](docs/architecture/SYSTEM_ARCHITECTURE.md) · [Database Design & ERD](docs/architecture/DATABASE_DESIGN.md) · [UML & Sequence Diagrams](docs/architecture/DIAGRAMS.md)
- [Requirements Traceability Matrix](docs/REQUIREMENTS_TRACEABILITY.md) · [Project Status](docs/PROJECT_STATUS.md)
- [Phase 13 QA & Security Report](docs/testing/PHASE_13_QA_AND_SECURITY_REPORT.md) · [Final UI Consistency Report](docs/design/FINAL_UI_CONSISTENCY_REPORT.md)
- User Guides: [Administrator](docs/guides/ADMIN_GUIDE.md) · [Teacher](docs/guides/TEACHER_GUIDE.md) · [Student](docs/guides/STUDENT_GUIDE.md)

---

## Requirements & Installation

- **PHP**: `8.2+` (extensions: `mbstring`, `openssl`, `pdo`, `pdo_mysql` or `pdo_sqlite`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`)
- **Database**: MySQL 8.x / MariaDB 10.6+ (SQLite supported for isolated local testing)
- **Composer**: `2.x`

```bash
git clone <repository-url> safeclick
cd safeclick
composer install
cp .env.example .env
php artisan key:generate
```

---

## Environment Configuration

Key `.env` variables:

| Variable | Local Default | Production Requirement |
| :--- | :--- | :--- |
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `APP_TIMEZONE` | `UTC` | `UTC` |
| `DB_CONNECTION` | `mysql` | `mysql` |
| `SESSION_DRIVER` | `database` | `database` |
| `SESSION_SECURE_COOKIE` | `false` | `true` (HTTPS required) |
| `CACHE_STORE` | `database` | `database` |
| `QUEUE_CONNECTION` | `sync` | `sync` |
| `MAIL_MAILER` | `log` | Production SMTP mailer |

---

## Database Migrations & Safe Development Seeding

```bash
# Run schema migrations
php artisan migrate

# Seed system defaults + local development accounts (guarded to local/testing only)
php artisan db:seed
```

**Local Development Accounts** (`local`/`testing` environments only — never seeded in production):
- **Admin**: `admin@safeclick.local` / `SafeClick!Admin2025`
- **Teacher**: `teacher@safeclick.local` / `SafeClick!Teacher2025`
- **Student**: `student@safeclick.local` / `SafeClick!Student2025`

Start the local server:

```bash
php artisan serve
```

---

## Testing & Code Style

```bash
# Run PHPUnit unit, feature, exam-integrity, and security tests
php artisan test

# Verify Laravel Pint formatting
vendor/bin/pint --test
```

Latest verified suite: **`52 passed (639 assertions)`**, Pint **`passed`**.

---

## Shared Hosting Requirements (Hostinger Business)

- Point the web server document root strictly to **`public/`**.
- Never expose `.env`, `storage/`, `vendor/`, or database backups publicly.
- Configure a single cron job to run scheduled maintenance (`attempts:reconcile-expired` every minute, `logs:prune-expired` daily):
  ```cron
  * * * * * php /path/to/safeclick/artisan schedule:run >> /dev/null 2>&1
  ```
- Enable HTTPS/TLS and configure automated MySQL backups with periodic restore verification.
- Optional XLSX import/export requires `phpoffice/phpspreadsheet` (and PHP `zip`/`gd`/`xml` extensions); native CSV works out of the box.

---

## Security Limitations

- Browser-based Secure Exam Mode (fullscreen request, copy/paste deterrence, focus/visibility logging, 10-second exit overlay) is a **deterrence and detection mechanism**, not absolute cheating prevention.
- No web application can prevent operating-system hotkeys, secondary physical devices, or OS-level screenshots.
- Logged activity events are factual evidence for human instructor review, never automatic proof of misconduct.
- SafeClick intentionally excludes webcam, microphone, and biometric proctoring.

---

## Maintenance & Contributing

1. Run `composer audit` prior to every production release.
2. Follow SOLID principles, thin controllers, Form Requests, Policies, and modular `app/Modules/` boundaries.
3. Keep all business logic, timers, and scoring strictly server-side (never inside Blade templates or JavaScript).
4. Submit changes with automated PHPUnit tests and verify `vendor/bin/pint --test` passes.
