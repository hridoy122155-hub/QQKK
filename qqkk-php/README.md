# qqkk0.sbs — Standalone PHP 8.2 cPanel Application

This package is the standalone, single-authority **PHP 8.2+** backend and frontend application for **qqkk0.sbs**.

## Key Architecture Highlights
- **Single-authority PHP backend** (zero Firebase dependencies inside `qqkk-php/`).
- **Initial Storage Mode (`DB_ENABLED = false`)**: Persistent atomic JSON file storage with exclusive `flock(LOCK_EX)` transaction locking inside `storage/data/`.
- **Future MySQL Mode (`DB_ENABLED = true`)**: Complete 30-table InnoDB schema included in `database.sql` plus PDO/MySQL abstraction in `services/mysql_storage.php`.
- **Completely Isolated Admin Panel (`/admin/`)**: Separate session cookie (`QQKK_ADMIN_SESS`, scoped to `/admin`, `SameSite=Strict`), separate login, zero Admin links in the User Panel, and a one-time `admin/setup.php` that permanently locks after creating the first Owner Admin account.
- **Preserved QQKK Assets & Catalog**: All 38 games (`Crazy 777` at Row 5 Col 3 with `JILI`), 13 providers, 26 approved game artworks (25 PNG + `lucky-lottery-06.jpg`), 12 clean fallback gradient cards, and 7 approved promo/branding images.
- **Zero Fake/Demo Data**: No pre-seeded users, balances, deposits, withdrawals, transactions, betting records, notifications, or fake OTP.

## Directory Structure
- `index.php` — User Panel front controller (routes all 18 user pages)
- `login.php`, `register.php`, `logout.php` — User authentication entrypoints
- `config.php` — Core configuration (`.env` loader, storage flags, security constants, external integration flags)
- `database.sql` — 30-table MySQL 8.0+ / MariaDB 10.6+ schema (for future MySQL switch)
- `pages/` — 18 User Panel views
- `api/` — 7 User JSON API endpoints
- `admin/` — Isolated 23-module Admin Console (`setup.php`, `login.php`, `logout.php`, `index.php`, `views_ops.php`, `views_cfg.php`, `api.php`)
- `services/` — 16 backend domain & storage services
- `includes/` — Bootstrap, auth guards, helpers, security layer, header/footer shell
- `storage/data/` — Protected JSON collections (`games.json`, `game_providers.json` pre-loaded)
- `assets/` — Extracted `qqkk.css`, `admin.css`, `app.js`, `admin.js`, approved `images/`, approved `games/`

## Quick Documentation Map
- `CPANEL_DEPLOYMENT_GUIDE.md` — Step-by-step cPanel upload, PHP 8.2 selection, permissions, and first Owner setup
- `MYSQL_SETUP_GUIDE.md` — How to import `database.sql` and migrate from JSON storage to MySQL
- `SECURITY_AND_TEST_REPORT.md` — Complete security summary and honest QA/test status
