# qqkk0.sbs PHP 8.2 — Security & Production Readiness Audit Report

## 1. Test Environment Honesty
- **Build Container OS**: Linux
- **PHP CLI binary (`php`)**: **NOT INSTALLED** in this build container (`which php` / `php8.2` / `php8.3` returned empty).
- Therefore, `php -l`, live HTTP calls against PHP, concurrent PHP load tests, and live MySQL imports are explicitly marked **NOT TESTED** below and must be run on your PHP 8.2+ cPanel host.

## 2. PASS / FAIL / NOT TESTED Matrix

| # | Audit Category | Status | Notes |
|---|---|---|---|
| 1 | Authentication — Code & Logic Review (registration, login, logout, password hashing, isolated `QQKK_USER_SESS` / `QQKK_ADMIN_SESS`, one-time `admin/setup.php`, server-side idle/absolute expiry, password-change rate limiting, login redirect check) | PASS (Static) / **NOT TESTED** (Live PHP) | Server-side session expiry, strict cookie mode, password-change rate limits, and session ID regeneration hardened. |
| 2 | Daily Bonus — Server-side eligibility, `reset_hour` + timezone rollover, deterministic `daily_{uid}_{YYYY-MM-DD}` lock, atomic credit, Admin config | PASS (Static) / **NOT TESTED** (Live PHP) | Fixed `effectiveBonusDate()` to honor Admin-configured `reset_hour` (0–23), restricted non-active accounts from claiming, added Admin `reset_hour` input and claims search. |
| 3 | Wallet & Financial Workflows — Holds, deposits, withdrawals, approve/reject/refund once, unique TrxID, withdrawal password rate limiting, atomic idempotency | PASS (Static) / **NOT TESTED** (Live PHP) | Moved idempotency key claim inside locked transaction after validation passes so typos never burn keys; added rate limiting on withdrawal password checks; added bound-wallet auto-fill on method switch. |
| 4 | Admin Panel — All 23 modules, nav/action mapping, owner-only permissions, audit logging | PASS (Static) / **NOT TESTED** (Live PHP) | All 23 nav modules & POST actions verified present with zero dead links/handlers. Restricted `payment_method_save`, `site_settings_save`, `daily_bonus_save`, `vip_config_save`, and `referral_config_save` to Owner Admin only. |
| 5 | Data Storage — JSON `flock(LOCK_EX)` atomic writes, `.htaccess` denial, empty storage hygiene, `DB_ENABLED=false` guard, 30-table `database.sql` schema | PASS (Static) / **NOT TESTED** (Live Concurrent/MySQL) | Added missing FKs on `deposits.payment_method_code`, `withdrawals.payment_method_code`, `withdrawals.hold_id`, and `betting_records.provider_code`. Verified 0 seeded fake rows and 0 broken FK targets. |
| 6 | Frontend — 18 User Panel pages, 23 Admin views, JS syntax (`node --check`), no Admin links in User Panel, safe copy handlers | PASS (Static) / **NOT TESTED** (Browser against PHP) | Replaced inline `onclick` JS string interpolation on Copy buttons with declarative `data-copy` handlers in `app.js`. Both `app.js` and `admin.js` pass `node --check`. |
| 7 | Game Catalog — Exact 38 games, `Crazy 777` R5 C3 `JILI`, 13 providers, 26 approved artworks + 12 fallback cards, 7 promo/brand images | PASS | Verified 100% intact via automated JSON & disk audit. |
| 8 | Security — CSRF, output escaping (`e()`), CR/LF redirect stripping, rate limits, owner-only checks, `.htaccess`, zero secrets/uploads | PASS (Static) / **NOT TESTED** (Live HTTP) | No file upload handlers exist (zero upload surface). All POST forms/APIs enforce CSRF. |
| 9 | Real Integrations — Payment gateways, SMS OTP, Game Aggregator API | DISABLED (Honest) | All external APIs remain disabled (`false`) with honest status labels until real credentials are supplied. |
| 10 | Actual PHP Execution (`php -l` & live runtime tests) | **NOT TESTED** | PHP CLI binary is unavailable in this build container. Run `find . -name "*.php" -exec php -l {} \;` on cPanel after upload. |
| 11 | ZIP Verification — Full source parity, zero secrets/`.env`/logs, `zipfile.testzip()` & `unzip -t` | PASS | Verified exact file parity and clean extraction test. |

## 3. External Dependencies Required Before Full Live Automation
- **bKash / Nagad / Rocket Merchant API credentials** (manual TrxID Admin verification is active until configured)
- **SMS OTP Gateway** (provider + API key; no fake OTP generated)
- **Game Aggregator API** (endpoint URL, API key, licensed launch adapter, and per-game `external_game_code`)
- **MySQL 8.0+ / MariaDB 10.6+ credentials** (optional; app runs in JSON storage mode by default; switching to MySQL requires migrating domain service queries to PDO against `database.sql`)
- **Live cPanel PHP 8.2+ runtime check**: execute `php -l` and complete the manual smoke-test flow (register → setup owner → deposit → approve → withdraw → reject/refund → daily bonus → audit log).
