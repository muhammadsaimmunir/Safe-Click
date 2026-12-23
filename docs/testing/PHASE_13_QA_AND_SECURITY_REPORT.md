# SafeClick — Phase 13 QA, Security Hardening & Release Readiness Report

**Date**: 2026-12-12  
**Role**: Independent Senior QA & Application Security Review  
**Environment**: Local Windows host, `PHP 8.2.12 (cli)`, Laravel `^12.0`, SQLite `:memory:` (automated tests & service benchmarks) + local dev server (`127.0.0.1:8766`) with headless Google Chrome CDP.

---

## 1. Test Plan & Scope

Covered functional (`FR-01`–`FR-20`), non-functional (`NFR-01`–`NFR-08`), security (OWASP-aligned), exam integrity, recovery, browser compatibility, and baseline service performance verification.

### Explicitly Not Executed / Environment Limitations
- **`composer audit`**: Could **not** be executed because `composer` / `composer.phar` is not installed in `PATH` or `C:\ProgramData\ComposerSetup\bin` on this machine. **Required before production release.**
- **Mozilla Firefox live test**: `C:\Program Files\Mozilla Firefox\firefox.exe` is **not installed** on this host. Marked **Not Executed**.
- **Interactive Real-Desktop Fullscreen (Chrome & Edge)**: Automated CDP verification ran in headless Chrome (`--headless=new`). Interactive user-gesture fullscreen prompts in visible Chrome, Edge, and Firefox windows remain a **required manual QA pass**.
- **Production MySQL/MariaDB Concurrency & HTTPS Soak Test**: Benchmarks below measured in-process PHP 8.2.12 service execution against SQLite `:memory:`. They **do not** prove production HTTP/TLS/MySQL multi-user capacity on Hostinger Business shared hosting.
- **Backup Restoration Drill**: Not executed against live production MySQL/Hostinger storage.

---

## 2. Defect Log & Remediation

| ID | Severity | Area | Root Cause | Remediation | Status |
| :--- | :---: | :--- | :--- | :--- | :---: |
| **DEF-01** | **High** | Routing / Error & Public Views | `auth()->user()->role` is a `UserRole` enum instance, not a string. `match (auth()->user()->role)` in `errors/layout.blade.php`, `layouts/public.blade.php`, `public/landing.blade.php`, and `public/technical-requirements.blade.php` always fell through to `student.dashboard`, sending Admins/Teachers into a `403` loop. | Replaced string `match` blocks with `url(auth()->user()->role->dashboardPath())`. Verified via `Phase13SecurityAndHardeningTest`. | **Fixed & Verified** |
| **DEF-02** | **Medium** | Security Headers (`NFR-01`) | `SecurityHeadersMiddleware.php` lacked `Content-Security-Policy` (CSP) and HTTPS-conditional `Strict-Transport-Security` (HSTS). | Added pragmatic CSP (`object-src 'none'`, `frame-ancestors 'self'`, `form-action 'self'`, `base-uri 'self'`) and HSTS (`max-age=31536000; includeSubDomains`) when `$request->isSecure()`. | **Fixed & Verified** |
| **DEF-03** | **Medium** | Private File Storage | `config/filesystems.php` kept Laravel 12 default `'serve' => true` on the `local` (`storage/app/private`) disk used for uploaded question CSVs. | Set `'serve' => false` on the `local` disk. | **Fixed & Verified** |
| **DEF-04** | **Low** | DOM Escaping (Monitoring UI) | `resources/views/teacher/attempts/index.blade.php` used `div.textContent` + `div.innerHTML`, which does not escape `"` or `'`. | Replaced `esc()` with full HTML entity escaping (`&`, `<`, `>`, `"`, `'`) and allow-listed `status_variant` badges via `Set`. | **Fixed & Verified** |

---

## 3. OWASP-Aligned Security Review Report

| Control Area | Verification Evidence | Result |
| :--- | :--- | :---: |
| **SQL Injection** | Static scan confirmed zero unparameterized `whereRaw`/`orderByRaw`/`selectRaw` sinks; `QuestionImportService` uses `?` bindings; `AdminPortalQueryService` uses static expressions. Probe `' OR 1=1 --` tested cleanly. | **Pass** |
| **Cross-Site Scripting (XSS)** | Only `{!!` in all Blade templates is `icon.blade.php:71` (static hardcoded Lucide SVG paths). `<script>alert(1)</script>` search probe neutralized. Live monitor polling JS hardened (`DEF-04`). | **Pass** |
| **CSRF Protection** | Laravel web middleware group active on all mutating routes; `SESSION_SAME_SITE=lax`, `SESSION_HTTP_ONLY=true`. | **Pass** |
| **Broken Access Control / IDOR** | `role:*` and `active.account` middleware, policies (`UserPolicy`, `QuestionPolicy`, `ExamPolicy`, `AttemptPolicy`), and ownership checks tested across all 3 roles (`AuthorizationAndAdminTest`, `StudentExamEngineTest`, `EvaluationAndResultManagementTest`, `Phase13SecurityAndHardeningTest`). | **Pass** |
| **Role Escalation / Mass Assignment** | `PUT /profile` validates only `name`; student submitting `role=admin` remains `UserRole::Student`. | **Pass** |
| **Session & Auth Hygiene** | `AuthenticationService` calls `session()->regenerate()` on login, `invalidate()` + `regenerateToken()` on logout, `RateLimiter` blocks after 5 failed attempts, deactivated accounts blocked mid-session. | **Pass** |
| **Credential Exposure** | `User::$hidden` excludes `password` and `remember_token`; `DatabaseAuditLogger` scrubs secret keys (`ExporterAndRetentionTest`). | **Pass** |
| **Unsafe File Uploads** | `QuestionImportService` enforces `csv`/`txt`/`xlsx` allow-list, MIME check, 5 MB limit, non-empty check, UUID filename, `storage/app/private/imports` (`serve => false`), deletion on parse error; `.php` & empty `.csv` rejected. | **Pass** |
| **CSV Formula Injection** | `CsvReportExporter::sanitizeCell` prefixes leading `=`, `+`, `-`, `@`, `\t`, `\r` (and left-trimmed variants) with `'`. | **Pass** |
| **Security Headers** | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, HTTPS `Strict-Transport-Security`. | **Pass** |
| **Dependency Vulnerability Audit** | `composer audit` could not run (`composer` binary absent in local environment). | **Not Executed (Blocker)** |

---

## 4. Exam Integrity & Recovery Verification

| Test Case | Expected Behavior | Actual Observed Result | Status |
| :--- | :--- | :--- | :---: |
| Answer key exclusion (`BR-02`) | Student HTML & `/attempts/{id}/questions` JSON omit `is_correct`, `explanation`, `rubric_text` | Verified in `StudentExamEngineTest` & `Phase13SecurityAndHardeningTest` | **Pass** |
| Cross-question option injection | `selected_option_id` belonging to another question returns `422` | Returned `422` (`Phase13SecurityAndHardeningTest`) | **Pass** |
| Stale autosave revision (`BR-05`) | Older `client_seq: 1` after `client_seq: 2` must not overwrite DB | Returned `{"saved": false, "stale_ignored": true}`; DB kept seq `2` | **Pass** |
| Authoritative server deadline (`BR-04`) | Late autosave rejected; duration capped at exam `end_at`; cron reconciles expired attempts | Verified in `AttemptLifecycleAndDeadlineTest` & `StudentExamEngineTest` | **Pass** |
| Duplicate submission idempotency (`BR-06`) | Concurrent/repeated submits never duplicate `exam_results` | Verified in `StudentExamEngineTest` (`FOR UPDATE` row lock) | **Pass** |
| Immutable question versions | Editing a question cannot alter an in-progress/historical attempt | Verified in `QuestionBankAndImportTest` & `EvaluationStrategiesAndScoringTest` | **Pass** |
| Offline/session recovery | Answers persist server-side and recover after reload; offline queue handles reconnect | Verified in `StudentExamEngineTest` and Phase 12 Chrome CDP flow | **Pass** |

---

## 5. Performance Benchmark Report (Baseline In-Process Measurements)

**Test Fixture**: `30` enrolled students, `25` single-choice MCQ questions (`50.00` total marks), `PHP 8.2.12 (cli)`, `SQLite :memory:` (no network, TLS, Apache, or MySQL disk fsync overhead).

| Operation | Samples | Min (ms) | p50 (ms) | p95 (ms) | Max (ms) | Avg (ms) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Attempt init (`25` question snapshot + shuffle) | 30 | 23.95 | 24.78 | 37.91 | 40.73 | 26.81 |
| Autosave write (single answer, `client_seq`) | 30 | 1.20 | 1.24 | 1.35 | 2.20 | 1.29 |
| Final submission & objective scoring | 30 | 5.38 | 5.62 | 6.10 | 10.64 | 5.90 |
| Teacher analytics aggregation (`30` attempts) | 10 | 25.58 | 26.52 | 27.28 | 29.03 | 26.81 |
| Streaming CSV export (`30` rows, formula-safe) | 10 | 0.12 | 0.12 | 0.16 | 8.10 | 0.93 |

> **Capacity Note**: These figures establish **code-level service efficiency only** with zero obvious N+1 bottlenecks at a 30-student class scale. Real concurrent HTTP capacity on Hostinger Business shared hosting (PHP-FPM workers + MySQL/InnoDB row locking + TLS) **must** be measured in staging before claiming production seat capacity.

---

## 6. Browser Compatibility Report

| Browser | Local Availability | Verification Status | Notes |
| :--- | :--- | :--- | :--- |
| **Google Chrome** | Installed (`chrome.exe`) | **Headless CDP Verified** (21 screens, 0 console errors, 0 overflows) | Manual visible-window fullscreen entry/exit/restoration check recommended before go-live. |
| **Microsoft Edge** | Installed (`msedge.exe`) | **Not Executed** | Manual desktop workflow & fullscreen API pass required before release. |
| **Mozilla Firefox** | Not Installed | **Not Executed** | Install or test on a staging machine prior to production release. |

---

## 7. Regression Test Report

- **Laravel Pint (`vendor\bin\pint --test`)**: `{"tool":"pint","result":"passed"}` (exit code `0`).
- **Full PHPUnit Suite (`php artisan test`)**: **`52 passed (639 assertions)`** in `4.58s` (exit code `0`).
  - Zero failed, skipped, or removed tests.
  - Added 7 new security/hardening tests in [Phase13SecurityAndHardeningTest.php](file:///d:/3rd%20Sem%20Projects/Safe%20Click/tests/Feature/Phase13SecurityAndHardeningTest.php).

---

## 8. Release Readiness Assessment

- **Application Code & Automated Tests**: **Ready for Staging Deployment.** All verified application, security-header, storage-flag, escaping, and routing defects (`DEF-01`–`DEF-04`) are resolved and covered by automated regression tests.
- **Public Production Release**: **NO-GO (Blocked Pending Operational Gates)** until:
  1. `composer audit` is executed on a machine with Composer installed and shows zero unresolved high/critical advisories.
  2. Production `.env` enforces `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, strong `APP_KEY`, real SMTP mail credentials, and verified MySQL/MariaDB credentials.
  3. Manual visible-window fullscreen checks pass in **Chrome, Edge, and Firefox**.
  4. Staging load check validates MySQL/InnoDB locking under simultaneous cohort exam starts/autosaves.
  5. Hostinger cron schedules (`attempts:reconcile-expired` every minute, `logs:prune-expired` daily) and DB backup/restore drill are verified.
