# qqkk0.sbs — Final Production Audit & Test Report

**Package**: `qqkk-final-cpanel.zip`  
**Target URLs**: `https://qqkk0.sbs` (User Website) & `https://qqkk0.sbs/admin/` (Isolated Owner Admin)  
**Target Hosting**: cPanel Shared Hosting, PHP 8.2+, MySQL 8.0 / MariaDB 10.6+ (InnoDB), Apache + `.htaccess`, HTTPS  
**Date**: 2026-12-24

---

## 1. Environment Limitations (Honest Disclosure)

The build container does **not** have `php`, `mysql`, `mariadb`, `apache2`, or a headless browser installed (`python3 3.11.2`, `node v22.24.0`, and `unzip` are available). Therefore:
- Static code checks, asset checks, schema inspections, web build (`vite build` + `tsc --noEmit`), JS unit tests, and ZIP integrity tests **were executed**.
- Live `php -l`, live MySQL import/PDO transactions, live Apache `.htaccess` rewrite/header checks, and live browser E2E checks **could NOT be executed here** and must be verified on cPanel after upload.

---

## 2. Key Fixes Applied in This Final Audit

1. **SMS OTP Completely Disabled (Web + PHP + API)**:
   - Removed the OTP `Send` button and `sendPhoneOtpClick()` modal/export from `index.html`, updated Security Center row to `Mobile number` (no OTP claim), and replaced SMS OTP error messages with honest mobile + password instructions.
   - Removed the SMS OTP notice banner from `qqkk-php/register.php`.
   - Hard-locked `SMS_OTP_ENABLED` to `false` in `qqkk-php/config.php` so `.env` cannot accidentally re-enable it.
   - Updated `qqkk-php/services/settings_service.php` status label to `Disabled (Password Login Only)`.
   - Added CSRF-protected JSON `register` and `login` endpoints in `qqkk-php/api/auth.php` (delegating to `AuthService::registerUser` and `AuthService::loginUser`, zero OTP).
   - Updated `qqkk-php/api/index.php` discovery list to include `demo.php`, `jackpot.php`, `oauth.php`, and `real-bet.php`.
   - Updated `.env.example` and `config/.env.example` comments.
2. **MySQL Persistence Fix (Categories & Banners)**:
   - Fixed `GameService::ensureCategoriesSeeded()` (`qqkk-php/services/game_service.php`) and `BannerService::ensureSeeded()` (`qqkk-php/services/banner_service.php`). Previously both checked `!is_file(DATA_PATH . '/*.json')`, which would overwrite Admin MySQL edits back to defaults on every request when `DB_ENABLED=true`. Both now check the active MySQL collection inside a transaction first.
3. **cPanel Logging Directory Protection**:
   - Created `qqkk-php/storage/logs/.htaccess` (`Require all denied`) and `qqkk-php/storage/logs/index.php` so `config.php`'s `error_log` path exists and is blocked from public access.
4. **Global Game Search (Issue 02) & Mobile Login UI (Issue 01)**:
   - Verified preserved in both `index.html` and `qqkk-php/pages/search.php` (6-column bottom nav with Search tab, live case-insensitive partial matching across all 38 games, 13 providers, 9 categories, original thumbnails/launch destinations, clear button, `"No games found"` empty state).
5. **Member Profile Identifier Collision Fix (`qqkk-php/services/user_service.php`)**:
   - Updated `UserService::updateProfile()` to normalize email (lowercase) and Bangladesh mobile numbers (`AuthService::normalizeBdPhone()`), reject duplicate email or phone belonging to another account inside the transaction *before* modifying `user_profiles` or `users`, and preserve an existing login phone number when omitted/blank.
6. **Admin Withdrawal Bounds Enforcement (`qqkk-php/admin/index.php`)**:
   - Updated `site_settings_save` to clamp `max_withdraw >= min_withdraw` server-side before saving settings.
7. **Server-Authoritative Virtual Demo Game Points (`qqkk-php/services/demo_engine.php`, `demo_specs.php`, `demo_service.php`, `api/demo.php`, `pages/demo-game.php`, `assets/js/qqkk-demo-games.js`)**:
   - Removed client-submitted payout/multiplier/result/balance trust completely. `api/demo.php` now rejects any forbidden client-computed fields (case-insensitive) with HTTP `400 CLIENT_OUTCOME_FORBIDDEN`.
   - Moved outcome and payout calculations for **35 of 38 games** (24 slots, 3 crash, 3 wheel, 2 poker, 1 sportsbook, 1 lottery, 1 cockfight) strictly to the PHP server using `random_int()` CSPRNG inside locked transactions (`demo_wallets`, `demo_history`, `demo_rounds`, `demo_state` — completely isolated from real BDT wallets).
   - Required active authenticated user sessions (`401`/`403`), CSRF tokens, strict bet parsing, mandatory `idempotency_key` (8–80 chars), ownership checks on multi-phase rounds, and per-user rate limits.
   - Explicitly disabled points-changing actions (`403 DEMO_POINTS_DISABLED`) for the **3 client-canvas fish arcade games** (`mermaids-treasure`, `fortune-koi`, `ocean-king-fish`); they remain playable visually as free-play with zero PTS deducted or awarded.
   - Removed `testCommitRound` and removed silent `localStorage` fallback on server errors in `server` mode.
8. **Critical Live cPanel Production Bug Fixes**:
   - **Logo / Domain / Asset URLs**: Added `qqkk_normalize_asset_path()`, `qqkk_base_path()`, and `asset_url()` in `includes/helpers.php`, hardened `is_safe_url()` to accept normalized `/assets/...` and `./assets/...`, updated `admin_asset_url()` to delegate to `asset_url()`, and updated `includes/header.php`, `includes/footer.php`, `includes/auth_guard.php`, `login.php`, `register.php`, `pages/home.php`, `pages/search.php`, `pages/deposit.php`, `pages/jackpot.php`, `pages/receipt.php`, `pages/demo-game.php`, `admin/index.php`, `admin/login.php`, and `admin/setup.php` to resolve local assets consistently across root domains and subdirectory deployments.
   - **MySQL / `.env` / Catalog Loading**: Hardened `.env` loader in `config.php` (fallback `config/.env`, optional `export `, empty-string env override, quoted value safety, auto-create `storage/logs`). Fixed `ANSI_QUOTES`-unsafe double-quoted SQL literals in `MysqlStorage::healthCheck()`, added `DB_PASS` placeholder check in `validateConfig()`, logged actionable missing-table diagnostics privately, updated `database.sql` comment from 30 to 46 tables, and added idempotent `ensureGamesSeeded()` / `ensureProvidersSeeded()` in `GameService` so fresh MySQL installs automatically load all 38 games & 13 providers without requiring SSH.
   - **`/admin` White Screen & PHP 8.2–8.5 Compatibility**: Registered safe exception & fatal-error shutdown handlers in `includes/bootstrap.php` (private logging to `storage/logs/php_errors.log` + branded HTTP 500 response / JSON error, zero leaked secrets). Removed PHP 8.4-deprecated `E_STRICT` in `config.php`, guarded PHP 8.5-deprecated `finfo_close()` in `services/upload_service.php`, added `is_writable()` check for upload directories, fixed `qqkk_is_https()` (int port `443`, comma-split `X-Forwarded-Proto`, Cloudflare `CF-Visitor`), added writable `storage/sessions/` fallback (protected by `.htaccess` + `index.php`), normalized admin cookie path & redirect base dynamically, and made `.htaccess` safe for CloudLinux/cPanel/LiteSpeed (`<IfModule mod_negotiation.c>`, removed `ServerSignature Off` and hardcoded `RewriteBase /`, subdirectory-safe `/admin` redirect).
   - **User Registration & Login Diagnostics**: Guarded `session_regenerate_id(true)` and made post-commit `AuditService::log()` non-fatal in `AuthService::registerUser()`; added private `error_log()` calls for unexpected `Throwable` exceptions in `register.php`, `login.php`, and `api/auth.php`.
   - **Verification Utility**: Extended `tools/mysql_verify.php` to verify `DB_NAME`/`DB_USER`/`DB_PASS` placeholders, core logo files on disk, and writable `storage/logs/`, `storage/sessions/`, and `assets/uploads/` directories.

---

## 3. Test Matrix (20 Required Checks)

| # | Test | Status | Notes |
|---|------|--------|-------|
| 1 | PHP syntax (`php -l` on 82 PHP files) | **NOT TESTED** | `php` binary not installed in container. Run `find . -name "*.php" -exec php -l {} \;` on cPanel Terminal. |
| 2 | MySQL schema import (`database.sql`) | **NOT TESTED** (Static **PASS**) | Static check: **46 InnoDB tables**, 0 non-InnoDB, 46 PKs, 42 FKs, 51 indexes/keys, balanced parens (515/515), no fake user inserts. Live import requires cPanel MySQL. |
| 3 | PDO database connection & rollback | **NOT TESTED** (Static **PASS**) | `DB_ENABLED=true` default, fail-closed HTTP 503 (no silent JSON fallback), `ATTR_EMULATE_PREPARES=false`, `SELECT ... FOR UPDATE`. Run `php tools/mysql_verify.php` on cPanel. |
| 4 | Registration without OTP | **PASS** (Static/Logic) / **REQUIRES CPANEL LIVE VERIFICATION** | `register.php` & `api/auth.php?action=register` accept mobile + password with zero OTP. |
| 5 | Login without OTP | **PASS** (Static/Logic) / **REQUIRES CPANEL LIVE VERIFICATION** | `login.php` & `api/auth.php?action=login` authenticate via mobile/username/email + password with zero OTP. |
| 6 | Existing accounts compatibility | **PASS** (Static) / **REQUIRES CPANEL LIVE VERIFICATION** | No users deleted or reset; `password_verify()` and `normalizeBdPhone()` support existing accounts. |
| 7 | Invalid password rejection | **PASS** (Logic) | `verify_password_secure()` rejects mismatches and triggers `rate_limit_hit()`. |
| 8 | Duplicate mobile-number rejection | **PASS** (Logic) | `AuthService::registerUser()` normalizes and rejects duplicate mobile numbers inside transaction. |
| 9 | User sessions & cookies | **PASS** (Static) / **REQUIRES CPANEL LIVE VERIFICATION** | `QQKK_USER_SESS`, `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)`. |
| 10 | Logout | **PASS** (Static) | `logout.php` (CSRF on POST) and `api/auth.php?action=logout` destroy session & expire cookie. |
| 11 | Admin login & Owner Setup | **PASS** (Static) / **REQUIRES CPANEL LIVE VERIFICATION** | `/admin/` canonical 301 redirect, `setup.php` locks once active Owner exists, isolated `QQKK_ADMIN_SESS`. |
| 12 | User/Admin access isolation | **PASS** (Static) | User cookie cannot access `/admin/*` (`403`); `QQKK_ADMIN_SESS` scoped to `/admin/` (`SameSite=Strict`); zero Admin links in user panel. |
| 13 | Admin settings/categories/banners persist in MySQL | **PASS** (Static — **Bug Fixed**) | Fixed `GameService::ensureCategoriesSeeded()` & `BannerService::ensureSeeded()`. Live test on cPanel required. |
| 14 | Game catalog contains all 38 games & 13 providers | **PASS** | Exact match between `HOME_GAMES` (38) and `games.json` (38), 13 providers, Crazy 777 at Row 5 Col 3 (`JILI`). |
| 15 | Global game search works across all 38 games | **PASS** | Tested empty (38), exact (38/38), partial case-insensitive (38/38), all 9 categories, zero-match, clear reset. |
| 16 | Original images & logos have valid paths | **PASS** | 26/26 local game images exist on disk; 12 games use original CSS fallback gradients matching `index.html`; all brand/banner/payment/jackpot assets exist. |
| 17 | No broken internal asset or `require_once` references | **PASS** | 0 missing `require_once` paths across 82 PHP files; 0 missing referenced assets (only comment example `assets/uploads/games/abc123.webp` in `upload_service.php`). |
| 18 | API routes & real-money safety gate | **PASS** (Static) / **REQUIRES CPANEL LIVE VERIFICATION** | All 11 API scripts present; `api/real-bet.php` returns `403 REAL_MONEY_DISABLED`; virtual `DEMO PTS` isolated from BDT wallet. |
| 19 | No secrets / `.env` / logs / `node_modules` packaged | **PASS** | Hardcoded secrets check clean; `.env`, `.log`, `.bak`, `node_modules` excluded. |
| 20 | ZIP archive integrity (`qqkk-final-cpanel.zip`) | **PASS** | Built & verified with Python `zipfile` (`testzip() == None`) and `unzip -t`. |

---

## 4. Remaining Limitations & Live cPanel Verification Required
- Live **PHP 8.2+ syntax & runtime** (`php -l`, `tools/mysql_verify.php`, `tools/seed_mysql_catalog.php`).
- Live **MySQL 8.0 / MariaDB 10.6+ import** of `database.sql` (confirm `JSON` column support on your cPanel MySQL/MariaDB version; MariaDB 10.2.7+ / MySQL 5.7.8+ required).
- Live **Apache `.htaccess`** enforcement (verify `403` on `/storage/`, `/config/`, `/tools/`, `.env`, `database.sql`, and canonical `/admin` -> `/admin/` redirect).
- Live **Google/Facebook OAuth** requires real credentials in `.env` (disabled honestly until configured).
- Live **external payment gateways** (bKash/Nagad/Rocket) remain manual Admin verification until live merchant credentials are configured.
- Live **real-money wagering** is intentionally disabled (`403 REAL_MONEY_DISABLED`); 35 of 38 games run on isolated server-authoritative virtual `DEMO PTS`, and the 3 fish arcade games are visual free-play only (no PTS changes).
- Visual check of the **6-tab bottom navigation bar** on narrow phones (320px–360px).
