# SafeClick — Hostinger Business Production Deployment Guide

**Target Stack**: Laravel `^12.0` · PHP `8.2+` · MySQL/MariaDB · Shared Hosting (no Redis, no persistent Node.js server, no Supervisor daemons)  
**Approval Gate**: **Do NOT deploy publicly, change DNS, send emails, or modify production infrastructure without explicit stakeholder approval.**

---

## 1. Pre-Deployment Hostinger Account Verification (Mandatory)

Confirm each item directly in **Hostinger hPanel / SSH** before uploading the release:

| Item | Command / hPanel Check | Required Minimum | Account Status |
| :--- | :--- | :--- | :--- |
| **PHP Version** | `php -v` & hPanel PHP Config | `PHP 8.2+` (8.2 or 8.3 recommended) | *To verify on target account* |
| **PHP Extensions** | `php -m` | `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl` (optional: `zip`, `gd` for XLSX) | *To verify on target account* |
| **Composer & SSH** | `ssh user@host`, `composer -V` | SSH + Composer 2.x (if absent, upload pre-built `vendor/`) | *To verify on target account* |
| **MySQL / MariaDB** | hPanel Databases / `SELECT VERSION();` | MySQL 8.x or MariaDB 10.6+ (InnoDB, `utf8mb4`) | *To verify on target account* |
| **Disk / DB Quota** | hPanel Plan Details | Sufficient quota for DB growth, uploaded CSV imports, & daily rotated logs | *To verify on target account* |
| **SSL / HTTPS** | hPanel Security -> SSL | Active TLS certificate (Let's Encrypt or custom) | *To verify on target account* |
| **Cron Jobs** | hPanel Advanced -> Cron Jobs | Ability to schedule 1-minute `artisan schedule:run` | *To verify on target account* |
| **Public Web Root** | hPanel Domains / Hosting | Domain document root set strictly to `public/` (or fallback root `.htaccess`) | *To verify on target account* |
| **Mail / SMTP** | hPanel Emails / SMTP details | Valid authenticated SMTP credentials for password reset emails | *To verify on target account* |
| **Backups** | hPanel Files -> Backups | Automated daily/weekly backups enabled & restore procedure verified | *To verify on target account* |

---

## 2. Release Package Preparation (Run Locally Before Upload)

1. Run dependency audit on a machine with Composer installed:
   ```bash
   composer audit --no-interaction
   ```
   Resolve any high/critical advisories before continuing.
2. Run code-style and automated tests:
   ```bash
   vendor/bin/pint --test
   php artisan test
   ```
3. **Frontend Assets**: SafeClick ships pre-compiled, self-hosted Bootstrap 5, Chart.js, CSS tokens, and modular vanilla JS directly inside `public/assets/`. **No separate production Node.js server or build step is required.**
4. Exclude from release archive/upload: `.env`, `storage/logs/*`, `storage/app/private/imports/*`, `storage/framework/cache/*`, `storage/framework/sessions/*`, `database/*.sqlite`, `node_modules/`, and `.git/`.

---

## 3. Server Directory & Public Web Root Configuration

Preferred secure layout (application code outside web root):
```text
/home/<user>/safeclick/          # Application root (NOT publicly served)
/home/<user>/domains/<domain>/public_html -> symlink or document root to /home/<user>/safeclick/public
```
If Hostinger requires placing files inside `public_html/`, copy [htaccess-hostinger-root.example](htaccess-hostinger-root.example) to `.htaccess` at the root so `.env`, `app/`, `bootstrap/`, `config/`, `database/`, `storage/`, `vendor/`, `tests/`, and `composer.*` return `403 Forbidden`.

### File Permissions
```bash
find /home/<user>/safeclick -type d -exec chmod 755 {} \;
find /home/<user>/safeclick -type f -exec chmod 644 {} \;
chmod -R 775 storage bootstrap/cache
chmod 600 .env
```

---

## 4. Production Environment & Database Setup

1. Copy `.env.production.example` to `.env` and fill real values:
   - Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=UTC`, `APP_URL=https://<domain>`.
   - Set `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`.
   - Set `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `LOG_DAYS=14`.
   - Configure real Hostinger MySQL credentials and SMTP credentials.
2. Install production-only Composer dependencies (skip `--dev` packages such as Faker/PHPUnit):
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```
3. Generate application encryption key:
   ```bash
   php artisan key:generate --force
   ```
4. Create database in hPanel (`utf8mb4_unicode_ci`) and run migrations + safe baseline defaults only (**never** run `DevelopmentSeeder`):
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=SystemSettingSeeder --force
   ```
   *(Note: `DatabaseSeeder` also guards `DevelopmentSeeder` behind `app()->environment('local', 'testing')`.)*

---

## 5. First Administrator Provisioning (No Demo Passwords)

Provision the first production Administrator interactively over SSH (`tinker`), using a unique strong password stored in your institutional password manager:

```bash
php artisan tinker
```
```php
\App\Models\User::create([
    'name' => 'Institution Administrator',
    'email' => 'admin@YOUR_INSTITUTION_DOMAIN',
    'password' => \Illuminate\Support\Facades\Hash::make('REPLACE_WITH_UNIQUE_20_CHAR_PASSWORD'),
    'role' => \App\Modules\Auth\Domain\UserRole::Admin,
    'status' => \App\Modules\Auth\Domain\AccountStatus::Active,
    'email_verified_at' => now('UTC'),
]);
```
Immediately sign in at `https://<domain>/login` and verify the password and Admin dashboard.

---

## 6. Framework Caching & Private Storage Verification

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Verify:
- `config/filesystems.php` keeps `'serve' => false` on the `local` (`storage/app/private`) disk.
- Do **not** run `php artisan storage:link` unless public uploads are intentionally required (SafeClick does not serve uploaded question CSVs publicly).

---

## 7. Scheduled Maintenance (Hostinger Cron)

Register **one** cron job in hPanel -> Advanced -> Cron Jobs:
```cron
* * * * * /usr/bin/php /home/<user>/safeclick/artisan schedule:run >> /dev/null 2>&1
```
This executes:
- `attempts:reconcile-expired` (**every minute**) — reconciles expired `in_progress` attempts.
- `logs:prune-expired` (**daily**) — prunes expired `activity_logs` and `audit_logs` per `System Settings` retention policy.

*(If Hostinger restricts 1-minute crons to 5-minute intervals, synchronous server-side deadline guards on every request still guarantee attempt expiry enforcement.)*

---

## 8. HTTPS Enforcement, Backup, Restoration & Rollback

- **HTTPS**: Enable Force HTTPS in Hostinger hPanel and confirm `Strict-Transport-Security` header returns on HTTPS requests.
- **Backups**: Take a full `mysqldump` + `.env` (stored off-server encrypted) before every release:
  ```bash
  mysqldump -u YOUR_DB_USER -p YOUR_DB_NAME | gzip > backup_$(date -u +%Y%m%d_%H%M%S).sql.gz
  ```
- **Restoration**: Test restoring a backup into a **staging** database before relying on it in production.
- **Rollback Procedure**:
  1. Put site in maintenance mode: `php artisan down`
  2. Restore previous release directory/tag and `.env` if changed.
  3. Roll back migrations **only if schema-safe** (or restore pre-deploy MySQL dump).
  4. Clear and rebuild caches: `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`
  5. Bring site back up: `php artisan up`

---

## 9. Staging Verification Checklist & Smoke Tests

Execute before announcing production availability:
- [ ] `GET /` returns `200` with `Content-Security-Policy`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, and `Strict-Transport-Security` (HTTPS).
- [ ] `GET /health` returns `200` confirming live MySQL connectivity.
- [ ] `GET /.env`, `GET /composer.json`, `GET /storage/logs/laravel.log` return `403` or `404`.
- [ ] `APP_DEBUG=false`: nonexistent URL renders branded `404`, unauthorized URL renders branded `403` with **zero stack traces**.
- [ ] Password-reset email arrives via configured SMTP and successfully resets a staging test account.
- [ ] Fullscreen entry, exit, 10s interruption overlay, and recovery tested interactively in **Chrome, Edge, and Firefox**.
- [ ] End-to-end staging check: Teacher creates question + exam -> Student sits & submits -> Teacher grades written item & releases -> CSV export opens cleanly without formula execution.
- [ ] Cron run confirmed (`php artisan schedule:run`) and `attempts:reconcile-expired` / `logs:prune-expired` execute cleanly.
- [ ] Staging MySQL concurrency test confirms no duplicate attempts or deadlock errors under simultaneous cohort exam starts.
