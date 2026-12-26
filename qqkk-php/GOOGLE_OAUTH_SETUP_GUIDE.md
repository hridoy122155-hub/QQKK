# qqkk0.sbs — Google & Facebook OAuth Setup Guide

This guide configures real server-side OAuth 2.0 Authorization Code login (`api/oauth.php`) for **https://qqkk0.sbs**.

> **Important Security Behavior**: When OAuth credentials are missing or `*_OAUTH_ENABLED=false`, QQKK **never** fakes logins or success states. The Google/Facebook buttons on `login.php` and `register.php` stay safely **disabled** and display the exact missing configuration keys.

---

## 1. Prerequisites on cPanel
1. Active HTTPS / SSL certificate on `https://qqkk0.sbs` (AutoSSL / Let's Encrypt).
2. PHP **8.2+** with the **`curl`** and **`openssl`** extensions enabled (check in cPanel → **Select PHP Version** or **MultiPHP Manager**).
3. Valid `.env` file in `public_html/.env` (copied from `.env.example` or `config/.env.example`) with `APP_URL=https://qqkk0.sbs` and `DB_ENABLED=true`.

---

## 2. Google OAuth 2.0 Setup (Google Cloud Console)

1. Open [Google Cloud Console](https://console.cloud.google.com/) and select or create a project for **QQKK**.
2. Go to **APIs & Services → OAuth consent screen**:
   - Choose **External**.
   - App Name: `QQKK`
   - Support email & Developer contact: your verified admin email.
   - Authorized domain: `qqkk0.sbs`
   - Scopes: `openid`, `email`, `profile`
   - Publish the app when ready for public users (or add test users while in Testing mode).
3. Go to **APIs & Services → Credentials → Create Credentials → OAuth client ID**:
   - Application type: **Web application**
   - Name: `QQKK Production Web`
   - **Authorized JavaScript origins**:
     - `https://qqkk0.sbs`
     - `https://www.qqkk0.sbs` *(only if you serve www)*
   - **Authorized redirect URIs** (add **exact** URL):
     - `https://qqkk0.sbs/api/oauth.php?provider=google&action=callback`
     - *(Optional rewrite alias)* `https://qqkk0.sbs/auth/google/callback`
4. Copy the generated **Client ID** and **Client Secret**.
5. Add them to `public_html/.env` on cPanel (**never** commit secrets to Git):
   ```env
   GOOGLE_OAUTH_ENABLED=true
   GOOGLE_CLIENT_ID=your-google-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI=https://qqkk0.sbs/api/oauth.php?provider=google&action=callback
   ```

---

## 3. Facebook Login Setup (Meta for Developers)

1. Open [Meta for Developers](https://developers.facebook.com/apps/) and create a **Consumer** app.
2. Add the **Facebook Login** product.
3. Under **Facebook Login → Settings → Valid OAuth Redirect URIs**, add:
   - `https://qqkk0.sbs/api/oauth.php?provider=facebook&action=callback`
   - *(Optional rewrite alias)* `https://qqkk0.sbs/auth/facebook/callback`
4. Under **Settings → Basic**, copy **App ID** and **App Secret**, and set **App Domains** to `qqkk0.sbs`.
5. Add them to `public_html/.env`:
   ```env
   FACEBOOK_OAUTH_ENABLED=true
   FACEBOOK_APP_ID=your-facebook-app-id
   FACEBOOK_APP_SECRET=your-facebook-app-secret
   FACEBOOK_REDIRECT_URI=https://qqkk0.sbs/api/oauth.php?provider=facebook&action=callback
   ```
6. Switch the Facebook App from **Development** to **Live** mode after configuring your Privacy Policy URL.

---

## 4. Verify Configuration on cPanel
Check status endpoints (returns JSON without exposing secrets):
- `https://qqkk0.sbs/api/oauth.php?provider=google&action=status`
- `https://qqkk0.sbs/api/oauth.php?provider=facebook&action=status`

Expected when configured:
```json
{ "ok": true, "provider": "google", "enabled": true, "configured": true, "missing": [] }
```

## 5. How New OAuth Users Are Created
- Clean start: **`0.00 BDT`** real balance and **`0.00 PTS`** demo balance (zero fake bonuses).
- Links to existing verified account by email or provider subject ID.
- Uses CSPRNG single-use CSRF `state` (10-minute TTL), TLS certificate verification (`CURLOPT_SSL_VERIFYPEER => true`), `session_regenerate_id(true)`, and audit logging.

## 6. Troubleshooting
- **`PHP curl extension` listed in `missing`**: Enable `curl` in cPanel → MultiPHP / Select PHP Version.
- **`redirect_uri_mismatch`**: Confirm the URI in Google Cloud Console / Meta matches `GOOGLE_REDIRECT_URI` / `FACEBOOK_REDIRECT_URI` character-for-character (including `https://`, no trailing slash).
- **`Invalid or expired OAuth security state`**: Ensure `qqkk0.sbs` uses consistent HTTPS (no HTTP→HTTPS jump mid-login) and cookies are not blocked.
