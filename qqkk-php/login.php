<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once __DIR__ . '/includes/bootstrap.php';

if (AuthService::currentUser()) {
    redirect('index.php');
}

$error = '';
$oauthError = flash_get('oauth_err') ?? '';
if ($error === '' && $oauthError !== '') {
    $error = $oauthError;
}
$next = (string) ($_GET['next'] ?? 'index.php');
if (preg_match('#^/?index\.php(\?[a-zA-Z0-9_=&%.-]*)?$#', $next) !== 1) {
    $next = 'index.php';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        $identifier = isset($_POST['identifier']) && is_string($_POST['identifier']) ? trim($_POST['identifier']) : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if ($identifier === '') {
            throw new InvalidArgumentException('Please enter your mobile number or email.');
        }
        if (!str_contains($identifier, '@') && preg_match('/^[+\d\s\-()]+$/', $identifier) === 1 && AuthService::normalizeBdPhone($identifier) === '') {
            throw new InvalidArgumentException('Please enter a valid Bangladesh mobile number (e.g. 017XXXXXXXX or 17XXXXXXXX).');
        }
        AuthService::loginUser($identifier, $password);
        flash_set('success', 'Signed in successfully.');
        redirect($next);
    } catch (InvalidArgumentException | RuntimeException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[QQKK Login] Unexpected error: ' . $e::class . ': ' . $e->getMessage());
        $error = 'Unable to sign in right now. Please try again shortly.';
    }
}
$settings = SettingsService::all();
$authLogo = trim((string) ($settings['auth_logo_url'] ?? ''));
if ($authLogo === '' || !is_safe_url($authLogo)) {
    $authLogo = 'assets/images/auth_logo_qqkk_1797700247057.jpg';
}
$siteName = trim((string) ($settings['site_name'] ?? 'qqkk0.sbs')) ?: 'qqkk0.sbs';
$googleOAuth = qqkk_oauth_status('google');
$facebookOAuth = qqkk_oauth_status('facebook');
$anyOAuthReady = !empty($googleOAuth['configured']) || !empty($facebookOAuth['configured']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= e($siteName) ?></title>
  <link rel="canonical" href="<?= e(canonical_url('login.php')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/qqkk.css')) ?>">
</head>
<body style="margin:0;background:#062316;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:18px;">
  <div style="width:100%;max-width:400px;background:#0b3220;border:1px solid rgba(255,255,255,0.14);border-radius:16px;padding:24px;color:#fff;box-shadow:0 20px 50px rgba(0,0,0,0.4);">
    <div style="text-align:center;margin-bottom:18px;">
      <img src="<?= e(asset_url($authLogo)) ?>" alt="<?= e($siteName) ?>" style="height:64px;border-radius:12px;margin-bottom:8px;object-fit:contain;" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
      <div style="display:none;font-size:26px;font-weight:900;color:#fde047;letter-spacing:1px;margin-bottom:6px;"><?= e($siteName) ?></div>
      <h1 style="margin:0;font-size:20px;">Member Login</h1>
      <p style="margin:4px 0 0;font-size:12.5px;color:rgba(255,255,255,0.72);">Sign in to your <?= e($siteName) ?> account</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="php-form-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php?next=<?= rawurlencode($next) ?>" autocomplete="off">
      <?= csrf_field('user') ?>
      <label class="php-label" style="color:#d1fae5;" for="loginIdentifier">Mobile Number or Email</label>
      <input id="loginIdentifier" class="php-input-full" type="text" name="identifier" required maxlength="120" placeholder="017XXXXXXXX or you@example.com" value="<?= e($_POST['identifier'] ?? '') ?>">

      <label class="php-label" style="color:#d1fae5;">Login Password</label>
      <input class="php-input-full" type="password" name="password" required placeholder="Enter password">

      <button type="submit" style="width:100%;margin-top:16px;padding:12px;border:0;border-radius:10px;background:linear-gradient(135deg,#22c55e,#15803d);color:#fff;font-size:15px;font-weight:700;cursor:pointer;">
        Sign In
      </button>
    </form>

    <?php if ($anyOAuthReady): ?>
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,0.12);">
        <div style="text-align:center;font-size:11.5px;color:rgba(255,255,255,0.68);margin-bottom:10px;">Or continue with</div>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php if (!empty($googleOAuth['configured'])): ?>
            <a href="api/oauth.php?provider=google&amp;action=start" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;box-sizing:border-box;padding:10px 12px;border-radius:10px;background:#fff;color:#111827;font-size:13.5px;font-weight:700;text-decoration:none;border:1px solid rgba(0,0,0,0.08);">
              <span style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;background:#ea4335;color:#fff;font-size:11px;font-weight:800;">G</span>
              Continue with Google
            </a>
          <?php endif; ?>
          <?php if (!empty($facebookOAuth['configured'])): ?>
            <a href="api/oauth.php?provider=facebook&amp;action=start" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;box-sizing:border-box;padding:10px 12px;border-radius:10px;background:#1877f2;color:#fff;font-size:13.5px;font-weight:700;text-decoration:none;border:0;">
              <span style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;background:rgba(255,255,255,0.2);color:#fff;font-size:12px;font-weight:800;">f</span>
              Continue with Facebook
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;font-size:12.5px;color:rgba(255,255,255,0.78);">
      <a href="index.php" style="color:#bbf7d0;text-decoration:none;">&larr; Back to Lobby</a>
      <a href="register.php" style="color:#fde047;text-decoration:none;font-weight:700;">Create Account</a>
    </div>
  </div>
</body>
</html>
