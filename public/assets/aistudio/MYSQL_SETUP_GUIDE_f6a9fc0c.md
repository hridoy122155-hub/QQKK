# qqkk0.sbs — Future MySQL Setup & Migration Guide

The application ships in **JSON Storage Mode** (`DB_ENABLED = false`) so it launches immediately on any PHP 8.2 cPanel host without MySQL setup.

A complete, production-grade **30-table InnoDB schema** is already included in `database.sql`.

## 1. Create Database in cPanel
1. Open **cPanel → MySQL Databases**.
2. Create a new database (e.g., `cpaneluser_qqkk`).
3. Create a database user with a strong password.
4. Assign **ALL PRIVILEGES** to that user on the new database.

## 2. Import Schema
1. Open **cPanel → phpMyAdmin**.
2. Select your new database.
3. Click **Import**, choose `database.sql`, and click **Go**.
4. Confirm all 30 tables are created with `InnoDB` engine and `utf8mb4_unicode_ci` collation.

## 3. Configure Environment Variables
Edit `.env` (or `config.php` defaults):
```env
DB_ENABLED=true
DB_HOST=localhost
DB_PORT=3306
DB_NAME=cpaneluser_qqkk
DB_USER=cpaneluser_dbuser
DB_PASS=YOUR_STRONG_PASSWORD
```

## 4. Important Architectural Note on Migrating Domain Services
- `services/mysql_storage.php` provides the ready-to-use PDO singleton, prepared statement helpers, transactional wrapper, and `SELECT ... FOR UPDATE` wallet locking.
- `services/data_service.php` routes `transaction()` to MySQL when `DB_ENABLED=true`.
- **However**, current domain services (`wallet_service.php`, `deposit_service.php`, `withdrawal_service.php`, `bonus_service.php`, etc.) read/write via `JsonStorage` collection methods (`$store->read(...)` / `$store->write(...)`).
- Before switching a live production database from `DB_ENABLED=false` to `DB_ENABLED=true`, map each domain service's queries to prepared PDO SQL statements against the 30 tables in `database.sql` and run an automated migration script to copy existing `storage/data/*.json` records into MySQL.
