# SafeClick — Environment, Laravel Version & Hostinger Compatibility Report

**Phase**: Phase 4 — Project Foundation and Environment Setup  
**Selected Framework**: **Laravel 12 (`laravel/framework:^12.0`)**  
**Minimum PHP**: `PHP 8.2+` (Verified locally on `PHP 8.2.12`)

---

## 1. Framework Version Selection & Rationale

| Candidate | PHP Requirement | Decision | Rationale |
| :--- | :--- | :--- | :--- |
| **Laravel 12 (`^12.0`)** | `PHP ^8.2` | **Selected** | Compatible with local `PHP 8.2.12` and Hostinger Business PHP 8.2/8.3/8.4 options; includes PHPUnit 11.5+, Laravel Pint, clean `bootstrap/app.php` middleware/routing, and zero mandatory Redis/daemon requirements. |
| Laravel 13 (`^13.0`) | `PHP ^8.3` | Rejected | Incompatible with local XAMPP `PHP 8.2.12` and risks exceeding shared-hosting default PHP versions. |
| Custom PHP MVC | `PHP 8.x` | Deferred Fallback | Not required because Laravel 12 runs cleanly as a single-deployable shared-hosting monolith (`ADR-001`). |

---

## 2. Local Development Environment Audit (Observed)

| Component | Observed Local Version / State | Notes |
| :--- | :--- | :--- |
| **PHP CLI** | `PHP 8.2.12 (cli)` (`C:\xampp\php\php.exe`) | Verified `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `json`, `libxml`, `mbstring`, `mysqli`, `mysqlnd`, `openssl`, `pcre`, `PDO`, `pdo_mysql`, `pdo_sqlite`, `Phar`, `session`, `SimpleXML`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zlib`. |
| **PHP `zip` Extension** | Available (`C:\xampp\php\ext\php_zip.dll`) | Disabled by default in XAMPP `php.ini`; pass `-d extension=zip` for Composer or enable `extension=zip` in `php.ini`. Required only if optional `PhpSpreadsheet` XLSX is enabled later. |
| **Database** | `MariaDB 10.4.32` (`C:\xampp\mysql\bin\mysql.exe`) + `pdo_sqlite` | MariaDB installed via XAMPP (start MySQL service via XAMPP Control Panel before migrating to MySQL); `pdo_sqlite` enabled for fast isolated PHPUnit test runs. |
| **Composer** | `Composer 2.11.4` | Downloaded official `composer.phar` (not in global Windows `PATH`; documented in setup commands). |
| **Git** | `git version 2.56.1.windows.2` | Initialized at repository root with strict secret/build `.gitignore`. |
| **Node.js** | `v26.13.0` | Local tooling only; **not required in production** (SafeClick uses self-hosted/compiled static Bootstrap 5, Chart.js, and CSS assets in `public/assets/`). |

---

## 3. Hostinger Business Hosting Compatibility Matrix (`DEP-01` – `DEP-10`)

| Requirement | Hostinger Business Standard Capability | SafeClick Configuration & Verification Status |
| :--- | :--- | :--- |
| **PHP 8.2+** | Multi-PHP selector supports PHP 8.2 / 8.3 | Laravel 12 (`^8.2`) aligns cleanly. *Account-specific hPanel confirmation recommended before go-live (`DEP-01`).* |
| **Required Extensions** | Standard cPanel/hPanel PHP builds include `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` | Verified in `composer.json`. Optional `ext-zip`/`ext-gd` only needed if optional XLSX export is enabled; CSV works natively. |
| **MySQL / MariaDB** | InnoDB MySQL/MariaDB databases via hPanel | Schema uses InnoDB `utf8mb4_unicode_ci` with `DATETIME(3)` UTC timestamps. |
| **Composer & SSH** | Hostinger Business plans typically include SSH & Composer | If SSH/Composer is disabled on a specific account, upload pre-built `vendor/` via Git/SFTP artifact. |
| **Public Web Root** | Domain root or `public_html` redirect / symlink | Configure domain document root to `public/` (or root `.htaccess` rewrite to `public/` while blocking `.env`, `storage/`, `database/`, `vendor/`). |
| **Cron Jobs** | hPanel Cron Jobs supported | Optional single cron entry (`php artisan schedule:run`) every 5–15 minutes for expired attempt sweep & token cleanup (`ADR-001`). |
| **SSL / HTTPS** | Free Let's Encrypt SSL in hPanel | Production `.env` enforces `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`. |
| **No Redis / Daemons** | Shared hosting lacks persistent Redis/Supervisor | Configured `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`. |

---

## 4. Local Setup Instructions

### Prerequisites
- PHP `8.2+` (XAMPP `C:\xampp\php\php.exe` or system PHP)
- MariaDB / MySQL (e.g., XAMPP MySQL service) or SQLite for quick local testing
- Composer

### Step-by-Step Setup
1. **Environment File**:
   ```powershell
   Copy-Item .env.example .env
   ```
2. **Configure Database in `.env`**:
   - **MySQL / MariaDB (recommended local parity)**:
     ```ini
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=safeclick
     DB_USERNAME=root
     DB_PASSWORD=
     ```
     Create the database `CREATE DATABASE safeclick CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` in MariaDB.
   - **Quick Local SQLite Fallback** (if MariaDB is stopped):
     Set `DB_CONNECTION=sqlite` and ensure `database/database.sqlite` exists.
3. **Install Dependencies & Generate Key** (if fresh clone):
   ```powershell
   php -d extension=zip composer.phar install
   php artisan key:generate
   ```
4. **Run Migrations & Development Seeders**:
   ```powershell
   php artisan migrate --seed
   ```
   *(Seeds local development accounts only—never run development seeders in production.)*
5. **Run Application Locally**:
   ```powershell
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000`.
6. **Run Automated Tests & Code Style Check**:
   ```powershell
   php artisan test
   vendor\bin\pint --test
   ```
