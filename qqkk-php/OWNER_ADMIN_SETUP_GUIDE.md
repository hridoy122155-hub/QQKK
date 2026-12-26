# qqkk0.sbs — Owner Admin Panel Setup & Security Guide

- **Admin URL**: `https://qqkk0.sbs/admin/`
- **One-Time Setup URL**: `https://qqkk0.sbs/admin/setup.php`
- **Admin Login URL**: `https://qqkk0.sbs/admin/login.php`

---

## 1. Initial One-Time Owner Setup
1. Confirm `database.sql` (**46 InnoDB tables**) is imported and `public_html/.env` has `DB_ENABLED=true` with working MySQL credentials.
2. Open `https://qqkk0.sbs/admin/setup.php` in your browser over **HTTPS**.
3. Enter your **Owner Username**, **Owner Email** (e.g. `hridoy122155@gmail.com`), and a strong password (**10+ characters**, mix of uppercase, lowercase, digits, and symbols).
4. Submit the form.
5. **Automatic Permanent Lock**: Once the first Owner account exists in MySQL, `admin/setup.php` permanently locks itself and returns **HTTP 403** on future requests.

---

## 2. Strict Session Isolation & RBAC
- **Separate Cookie**: The Admin Panel uses an isolated session cookie (`QQKK_ADMIN_SESS`, path `/admin`, `HttpOnly`, `SameSite=Strict`, `Secure` under HTTPS). A regular user session on `https://qqkk0.sbs` can **never** access `/admin/api.php` (returns **HTTP 403**).
- **Zero Admin Links on User Site**: The public user website contains no links to `/admin`.
- **Owner vs Staff Roles**:
  - **Owner**: Full access including `wallet_adjust`, staff management, payment method settings, audit log review, and `wipe_demo_records`.
  - **Staff**: Restricted strictly to assigned operational tasks; Owner-only actions return **HTTP 403**.
- **CSRF Protection**: All state-changing POST requests to `/admin/api.php` require a valid Admin CSRF token.

---

## 3. Recommended First Configuration After Sign-In
1. **Payment Methods**: Configure verified receiving numbers/details for **bKash**, **Nagad**, and **Rocket** (manual/merchant verification mode as applicable).
2. **Site Branding**: Verify `site_name`, `auth_logo_url`, and banner assets load properly.
3. **Optional External Integrations**: Leave `GOOGLE_OAUTH_ENABLED`, `FACEBOOK_OAUTH_ENABLED`, `BKASH_*`, `NAGAD_*`, `ROCKET_*`, `SMS_*`, and `GAME_AGGREGATOR_*` set to `false` in `.env` until live credentials are issued.
4. **Zero-Balance Policy**: New accounts default to **`0.00 BDT`** and **`0.00 PTS`**. Do not enable starter demo credits unless explicitly intended.

---

## 4. Safe `wipe_demo_records` Utility
- Restricted strictly to **Owner** role with valid **CSRF** token and typed **`WIPE`** confirmation.
- Designed to clear only demo/test game records—it **cannot** delete legitimate users, real deposits, withdrawals, or financial transactions.

---

## 5. Verification Checklist
- [ ] `https://qqkk0.sbs/admin/setup.php` returns **403** after Owner creation.
- [ ] Logging in as a normal user on `https://qqkk0.sbs` and requesting `https://qqkk0.sbs/admin/api.php` returns **403**.
- [ ] Signing into `https://qqkk0.sbs/admin/login.php` sets `QQKK_ADMIN_SESS` scoped to `/admin`.
- [ ] Staff test account receives **403** on `wallet_adjust` and `wipe_demo_records`.
- [ ] `https://qqkk0.sbs/storage/data/games.json`, `/config/.env.example`, and `/tools/mysql_verify.php` return **403**.
- [ ] `https://qqkk0.sbs/api/real-bet.php` returns **403 (`REAL_MONEY_DISABLED`)**.
