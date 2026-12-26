# qqkk0.sbs — MySQL Setup & Verification Guide

The application defaults to **MySQL InnoDB Primary Mode** (`DB_ENABLED=true`). It **never** silently falls back to JSON storage when MySQL credentials are missing or unreachable; instead, it fails closed with HTTP `503` and logs a secret-free diagnostic to `storage/logs/php_errors.log`.

A complete **46-table InnoDB schema** is included in `database.sql` (45 normalized relational tables + `qqkk_storage_collections` as table **#46**).

## 0. Database Version Compatibility
`database.sql` uses native `JSON` columns (8 columns) and `CHECK (...)` constraints (7 constraints), and `qqkk_storage_collections` is the final table (**#46**):
- **Required**: **MySQL 5.7.8+** (recommended **MySQL 8.0+**) or **MariaDB 10.2.7+** (recommended **MariaDB 10.6+**) with **InnoDB**.
- **Do not skip import errors**: if an import stops before table #46, `qqkk_storage_collections` will be missing and every page will fail with SQL error `1146`.

## 1. Create Database in cPanel
1. Open **cPanel → MySQL Databases**.
2. Create a new database (cPanel prefixes it automatically, e.g. `cpaneluser_qqkk`).
3. Create a database user with a strong password (e.g. `cpaneluser_dbuser`).
4. Assign **ALL PRIVILEGES** to that user on the new database.

## 2. Import Schema
1. Open **cPanel → phpMyAdmin**.
2. Select your new database.
3. Click **Import**, choose `database.sql`, and click **Go**.
4. Confirm **46 tables** exist with `InnoDB` engine and `utf8mb4_unicode_ci` collation, including `qqkk_storage_collections` (table #46).

## 3. Configure `public_html/.env`
Copy `.env.example` to `public_html/.env` (permissions `0600` or `0640`; fallback `public_html/config/.env` is also supported) and set real cPanel values:
```env
APP_NAME=qqkk0.sbs
APP_ENV=production
APP_DEBUG=false
APP_URL=https://qqkk0.sbs
APP_TIMEZONE=Asia/Dhaka

DB_ENABLED=true
DB_HOST=localhost
DB_PORT=3306
DB_NAME=cpaneluser_qqkk
DB_USER=cpaneluser_dbuser
DB_PASS=YOUR_STRONG_PASSWORD

QQKK_ENABLE_LICENSED_REAL_MONEY=false
SMS_OTP_ENABLED=false
```
*Important: save `.env` as UTF-8 without BOM (the loader also strips a leading BOM automatically). Never commit `.env` or set `APP_DEBUG=true` on a public domain.*

## 4. Verify Connection & Catalog (cPanel Terminal / SSH)
```bash
find . -name "*.php" -exec php -l {} \;
php tools/seed_mysql_catalog.php
php tools/mysql_verify.php
```
Expected result: `mysql_verify.php` prints the MySQL/MariaDB server version, confirms **46+ InnoDB tables** including `qqkk_storage_collections`, verifies transactional rollback atomicity, checks the 38 games, and exits with `FAIL=0`.

## 5. Architecture Notes
- `services/mysql_storage.php` provides `MysqlStorage` (PDO prepared statements with `ATTR_EMULATE_PREPARES => false`) and `MysqlCollectionStore` (ACID transactions + `SELECT ... FOR UPDATE` row locking against `qqkk_storage_collections`).
- `services/data_service.php` routes all reads, writes, and transactions directly to `MysqlCollectionStore` when `DB_ENABLED=true` (zero JSON file reads/writes in production).
- `DB_ENABLED=false` enables `JsonStorage` **only** when set explicitly in `.env` for local non-MySQL development.
- `api/real-bet.php` intentionally returns HTTP `403 REAL_MONEY_DISABLED`, keeping `DEMO PTS` isolated from BDT records.

