# qqkk0.sbs — Final Production Audit & Test Report

**Target Domain:** `https://qqkk0.sbs`  
**Owner Admin Panel:** `https://qqkk0.sbs/admin/` (`https://qqkk0.sbs/admin/`)  
**Stack:** PHP 8.2+ / MySQL InnoDB (`DB_ENABLED=true` default) / Apache cPanel  
**Package:** `qqkk-php-cpanel.zip`

---

## 1. Root Cause of `/admin` Failure & Critical Fixes Applied

1. **Missing `auth_guard.php` Include (HTTP 500 Fatal Error — Fixed):**
   - `includes/bootstrap.php` previously omitted `require_once __DIR__ . '/auth_guard.php';`.
   - As a result, `require_admin_page()`, `require_admin_api()`, `require_owner_api()`, `require_user_page()`, and `require_user_api()` were undefined, crashing `/admin`, `/admin/`, `/admin/api.php`, `/admin/receipt.php`, and authenticated user routes with HTTP 500.
   - **Fix:** Added `require_once __DIR__ . '/auth_guard.php';` in `includes/bootstrap.php`.
2. **`/admin` Routing, Trailing Slash & Redirect Isolation (Fixed):**
   - Added `DirectoryIndex index.php index.html`, `RewriteBase /`, canonical `RewriteRule ^admin$ /admin/ [R=301,L,NE]`, and `RewriteRule ^admin/$ admin/index.php [L,QSA]` in root `.htaccess`.
   - Added `admin/.htaccess` with `DirectoryIndex index.php`, `Options -Indexes -MultiViews`, `X-Frame-Options: DENY`, and `no-store` cache headers.
   - Updated `includes/auth_guard.php` to redirect using `$adminBase` (`/admin/setup.php`, `/admin/login.php`) instead of bare relative paths.
   - Tightened admin session cookie `QQKK_ADMIN_SESS` path in `includes/security.php` to `/admin/` (`HttpOnly`, `SameSite=Strict`, `Secure` under HTTPS).
3. **OAuth Callback Redirect Path & Login Flash Bug (Fixed):**
   - `api/oauth.php` used relative `../login.php` / `../index.php` redirects, which would 404 when invoked via `/auth/google/callback` or `/auth/facebook/callback`. Updated to root-relative `/login.php?...` and `/index.php`.
   - `login.php` called `flash_get('oauth_err')` without `?? ''`, causing `null !== ''` to evaluate true and render an empty error container on normal page loads. Fixed with `?? ''`.
4. **Configuration Documentation Alignment (Fixed):**
   - Updated `config.php` header comment to reflect `DB_ENABLED=true` as the production MySQL default.

---

## 2. Verification Matrix (Honest Status)

| Feature | Status | Notes |
|---|---|---|
| User Website (Static Route/Code Audit) | **PASS** | All 21 routes resolve; zero fake DB fallbacks; `auth_guard.php` now loaded |
| Owner Admin `/admin` Routing (Static Audit) | **PASS** | Root `.htaccess` + `admin/.htaccess` + `bootstrap.php` + `$adminBase` fixed; live Apache test pending cPanel |
| Admin Login & Setup Lock (Static Audit) | **PASS** | `admin/setup.php` locks (`403`) after owner exists; CSPRNG password hashing |
| Admin/User Isolation (Static Audit) | **PASS** | Separate `QQKK_ADMIN_SESS` (`/admin/`) vs `QQKK_USER_SESS` (`/`), zero Admin links on user site |
| MySQL Integration (Static Schema & PDO Audit) | **PASS** | 46 InnoDB tables, 46 PK, 42 FK (`0` broken), 49 indexes, `utf8mb4`, prepared statements, no silent JSON fallback |
| Live MySQL Import / PDO / Transactions | **NOT TESTED** | `mysql`/`mariadb` server unavailable in build container |
| PHP 8.2 Compatibility / `php -l` | **NOT TESTED** | `php` binary unavailable in build container |
| Google OAuth (Code & Config Audit) | **NOT TESTED** | Real flow implemented & safely disabled until live credentials + cPanel `curl` |
| Facebook OAuth (Code & Config Audit) | **NOT TESTED** | Real flow implemented & safely disabled until live credentials + cPanel `curl` |
| Logo & Image Loading (Static Path Audit) | **PASS** | `0` missing/case-mismatched refs in ZIP; `0` unresolved `/src/assets/` in `dist/index.html` |
| 38 Games | **PASS** | Preserved exactly; Crazy 777 at Row 5, Column 3 (`JILI`) |
| 13 Providers | **PASS** | Preserved exactly |
| Security Audit (Static) | **PASS** | 0 dangerous exec/eval calls, 0 raw superglobal echoes, 0 hardcoded secrets, upload `finfo` validation + `.htaccess` script denial, `api/real-bet.php` returns `403 REAL_MONEY_DISABLED` |
| ZIP Integrity | **PASS** | Verified via Python `testzip()`, 0 leaked `.env`, 0 logs, 0 nested zips |
| cPanel Runtime Compatibility | **NOT TESTED** | Requires live Apache/LiteSpeed + PHP 8.2 + MySQL + AutoSSL check |

---

## 3. Required Post-Upload Checks on cPanel
1. Extract `qqkk-php-cpanel.zip` into `public_html/`.
2. Create MySQL DB/user, import `database.sql` (46 InnoDB tables).
3. Copy `.env.example` to `.env`, keep `DB_ENABLED=true` and `APP_DEBUG=false`, fill real DB credentials & `APP_URL=https://qqkk0.sbs`.
4. Run in cPanel Terminal:
   ```bash
   find . -name "*.php" -exec php -l {} \;
   php tools/seed_mysql_catalog.php
   php tools/mysql_verify.php
   ```
5. Enable PHP 8.2+ with `pdo`, `pdo_mysql`, `json`, `mbstring`, `openssl`, `session`, `fileinfo`, `gd`, `curl` and AutoSSL.
6. Visit `https://qqkk0.sbs/admin/` → verify 301 redirect to `https://qqkk0.sbs/admin/` → completes `setup.php` → confirms `setup.php` returns `403` afterwards.
7. Verify `https://qqkk0.sbs/storage/data/games.json`, `/config/.env.example`, `/tools/mysql_verify.php`, and `/api/real-bet.php` all return `403`.

*Do not mark the deployment fully production-verified until live cPanel PHP/MySQL/browser checks pass.*
