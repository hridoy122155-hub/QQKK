# qqkk0.sbs — cPanel Deployment Guide (PHP 8.2+ / MySQL InnoDB Primary)

Target URLs:
- **Main Website**: `https://qqkk0.sbs`
- **Separate Owner Admin Panel**: `https://qqkk0.sbs/admin`

## 1. Server Requirements & Required PHP Extensions
- Apache / LiteSpeed with `.htaccess` support (`mod_rewrite`, `mod_headers`)
- **PHP 8.2 or higher** (recommended: PHP 8.2 or 8.3 via cPanel **MultiPHP Manager**)
- Required PHP extensions: `pdo`, `pdo_mysql`, `json`, `mbstring`, `openssl`, `session`, `fileinfo`, `gd`
- **MySQL 8.0 / MariaDB 10.6+** with **InnoDB** engine
- Valid SSL certificate (HTTPS via cPanel AutoSSL / Let's Encrypt)

## 2. Primary MySQL Storage Architecture
- **Production Default (`DB_ENABLED=true`)**: All 20 backend business services, authentication, rate limiting, wallets, deposits, withdrawals, transactions, Daily Bonus, Jackpot, Demo PTS, notifications, settings, staff roles, and audit logs use **`MysqlCollectionStore`** (`DataService::store()`) over **MySQL InnoDB** with PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), real ACID transactions, and `SELECT ... FOR UPDATE` row-level locking (`qqkk_storage_collections` — table **#46**).
- **Fail-Closed Safety**: If `DB_ENABLED=true` and MySQL credentials are missing/placeholder or MySQL is unreachable, the app returns **HTTP 503** with a safe generic message and logs details privately to `storage/logs/php_errors.log`. It **never** silently falls back to JSON and **never** exposes SQL errors, DSNs, or credentials.
- **Explicit Dev/Fallback Only (`DB_ENABLED=false`)**: JSON file storage (`JsonStorage`) is ONLY active if you explicitly set `DB_ENABLED=false` in `.env`.
- **Relational Schema (`database.sql`)**: Includes **45 normalized relational InnoDB tables** + **`qqkk_storage_collections` (#46)** = **46 InnoDB tables total**.
- **Zero-Balance Clean Start & Compliance**: New accounts start at **0.00 BDT** and **0.00 PTS**. `api/real-bet.php` intentionally returns HTTP **`403 REAL_MONEY_DISABLED`**. Real-money balances are strictly isolated from virtual `DEMO PTS`.

## 3. Exact 10-Step cPanel Installation Instructions
1. **Upload ZIP**: In **cPanel → File Manager**, open `public_html/` and upload `qqkk-php-cpanel.zip`.
2. **Extract into `public_html/`**: Extract directly into `public_html/` so `index.php`, `config.php`, `.htaccess`, `database.sql`, `admin/`, `api/`, `config/`, `pages/`, `services/`, `tools/`, `assets/`, and `storage/` sit directly in `public_html/`.
3. **Create MySQL Database & User**: In **cPanel → MySQL Databases**, create the database and user and assign **ALL PRIVILEGES**.
4. **Import `database.sql`**: In **cPanel → phpMyAdmin**, select the database and import `database.sql` (**46 InnoDB tables**).
5. **Configure `.env` Credentials**: Copy `.env.example` (or `config/.env.example`) to `.env` inside `public_html/`. Keep `DB_ENABLED=true` and `APP_DEBUG=false`. Set `APP_URL=https://qqkk0.sbs`, `APP_TIMEZONE=Asia/Dhaka`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`. Set folder permissions to `0755` on `storage/`, `storage/data/`, `storage/logs/`, and `assets/uploads/` (files `0644`).
6. **Seed Catalog & Run MySQL Verification (cPanel Terminal / SSH)**:
   ```bash
   find . -name "*.php" -exec php -l {} \;
   php tools/seed_mysql_catalog.php
   php tools/mysql_verify.php
   ```
   Confirm `seed_mysql_catalog.php` reports `providers=13, games=38` and `mysql_verify.php` reports `FAIL=0`. *(Seeds catalog only—zero fake users or transactions.)*
7. **Configure Domain, PHP & HTTPS**: Select **PHP 8.2+** in **MultiPHP Manager** and enable AutoSSL for `qqkk0.sbs` and `www.qqkk0.sbs`.
8. **Complete Secure Owner Admin Setup**: Visit `https://qqkk0.sbs/admin/setup.php`, create your Owner Admin account (10+ char password). Setup permanently locks (`403`) immediately after creation.
9. **Test User & Admin Flows**:
   - On `https://qqkk0.sbs`, register a test user, confirm `0.00 BDT` & `0.00 PTS`, test logout/login, and confirm zero Admin links exist on the user site.
   - On `https://qqkk0.sbs/admin/login.php`, sign in as Owner Admin, verify isolated `QQKK_ADMIN_SESS` cookie (`/admin`, `SameSite=Strict`), configure real receiving numbers for **bKash**, **Nagad**, and **Rocket**, and verify Staff accounts receive `403` on Owner-only actions (`wallet_adjust`, `wipe_demo_records`).
10. **Verify Security Protections**:
    - `https://qqkk0.sbs/storage/data/games.json` → **403 Forbidden**
    - `https://qqkk0.sbs/config/.env.example` → **403 Forbidden**
    - `https://qqkk0.sbs/tools/mysql_verify.php` → **403 Forbidden**
    - `https://qqkk0.sbs/api/real-bet.php` → **403** (`REAL_MONEY_DISABLED`)
    - Normal user session hitting `https://qqkk0.sbs/admin/api.php` → **403 Forbidden**

## 4. Backup & Restore Procedures
- **Backup**: Export the full MySQL database (`phpMyAdmin → Export → SQL`) and compress `assets/uploads/` + `.env` **outside** `public_html/` before every update.
- **Restore**: Restore the `.sql` dump into the database via phpMyAdmin, extract `assets/uploads/` and `.env`, verify permissions (`0755`), and re-run `php tools/mysql_verify.php`.

## 5. External Credentials (Optional — Server `.env` Only)
Leave `false` until authorized merchant/provider contracts are issued: bKash (`BKASH_*`), Nagad (`NAGAD_*`), Rocket (`ROCKET_*`), SMS OTP (`SMS_*`), Game Aggregator (`GAME_AGGREGATOR_*`).
