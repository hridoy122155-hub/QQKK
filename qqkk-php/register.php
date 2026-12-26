<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once __DIR__ . '/includes/bootstrap.php';

if (AuthService::currentUser()) {
    redirect('index.php');
}

$error = '';
$pendingRef = (string) ($_GET['r'] ?? ($_SESSION['qqkk_pending_ref'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        $phone = isset($_POST['phone']) && is_string($_POST['phone']) ? trim($_POST['phone']) : '';
        $username = isset($_POST['username']) && is_string($_POST['username']) ? $_POST['username'] : '';
        $email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $confirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
        $ref = isset($_POST['referral_code']) && is_string($_POST['referral_code']) ? $_POST['referral_code'] : $pendingRef;
        $normPhone = $phone !== '' ? AuthService::normalizeBdPhone($phone) : '';
        if ($phone !== '' && $normPhone === '') {
            throw new InvalidArgumentException('Please enter a valid Bangladesh mobile number (e.g. 017XXXXXXXX or 17XXXXXXXX).');
        }
        $cleanEmail = trim($email);
        if ($normPhone === '' && $cleanEmail === '') {
            throw new InvalidArgumentException('Please enter a mobile number or email address.');
        }
        if ($cleanEmail !== '' && !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        if ($username === '' && $normPhone === '' && $cleanEmail !== '') {
            $base = preg_replace('/[^a-z0-9_]/', '', strtolower(explode('@', $cleanEmail)[0])) ?? 'member';
            $username = (strlen($base) >= 4 ? substr($base, 0, 18) : 'member') . random_int(100, 9999);
        }
        if ($password !== $confirm) {
            throw new InvalidArgumentException('Passwords do not match.');
        }
        AuthService::registerUser($username, $cleanEmail, $password, $normPhone, $ref);
        flash_set('success', 'Welcome to qqkk0.sbs! Your account is ready.');
        redirect('index.php');
    } catch (InvalidArgumentException | RuntimeException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[QQKK Register] Unexpected error: ' . $e::class . ': ' . $e->getMessage());
        $error = 'Unable to create account right now. Please try again shortly.';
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
  <title>Register — <?= e($siteName) ?></title>
  <link rel="canonical" href="<?= e(canonical_url('register.php')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/qqkk.css')) ?>">
</head>
<body style="margin:0;background:#062316;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:18px;">
  <div style="width:100%;max-width:400px;background:#0b3220;border:1px solid rgba(255,255,255,0.14);border-radius:16px;padding:24px;color:#fff;box-shadow:0 20px 50px rgba(0,0,0,0.4);">
    <div style="text-align:center;margin-bottom:16px;">
      <img src="<?= e(asset_url($authLogo)) ?>" alt="<?= e($siteName) ?>" style="height:60px;border-radius:12px;margin-bottom:8px;object-fit:contain;" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
      <div style="display:none;font-size:26px;font-weight:900;color:#fde047;letter-spacing:1px;margin-bottom:6px;"><?= e($siteName) ?></div>
      <h1 style="margin:0;font-size:20px;">Create Member Account</h1>
      <p style="margin:4px 0 0;font-size:12.5px;color:rgba(255,255,255,0.72);">Register securely on <?= e($siteName) ?></p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="php-form-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="register.php" autocomplete="off">
      <?= csrf_field('user') ?>
      <label class="php-label" style="color:#d1fae5;" for="regPhoneInput">Mobile Number (Optional if Email provided)</label>
      <div style="display:flex;align-items:center;background:#fff;border:1px solid #d1d5db;border-radius:8px;overflow:hidden;">
        <span style="padding:10px 10px 10px 12px;color:#111827;font-size:13.5px;font-weight:700;border-right:1px solid #e5e7eb;white-space:nowrap;user-select:none;">+880</span>
        <input id="regPhoneInput" type="tel" inputmode="numeric" name="phone" maxlength="15" placeholder="017XXXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>" style="flex:1;min-width:0;border:0;padding:10px 12px;font-size:13.5px;background:transparent;color:#111827;outline:none;">
      </div>

      <label class="php-label" style="color:#d1fae5;" for="regEmailInput">Email Address (Optional if Mobile provided)</label>
      <input id="regEmailInput" class="php-input-full" type="email" name="email" maxlength="120" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>">

      <label class="php-label" style="color:#d1fae5;">Password (min 6 characters)</label>
      <input class="php-input-full" type="password" name="password" required minlength="6" maxlength="64" placeholder="Create strong password">

      <label class="php-label" style="color:#d1fae5;">Confirm Password</label>
      <input class="php-input-full" type="password" name="password_confirm" required minlength="6" maxlength="64" placeholder="Re-enter password">

      <label class="php-label" style="color:#d1fae5;">Invite / Referral Code (Optional)</label>
      <input class="php-input-full" type="text" name="referral_code" maxlength="20" placeholder="Optional code" value="<?= e($_POST['referral_code'] ?? $pendingRef) ?>">

      <button type="submit" style="width:100%;margin-top:16px;padding:12px;border:0;border-radius:10px;background:linear-gradient(135deg,#eab308,#ca8a04);color:#111827;font-size:15px;font-weight:800;cursor:pointer;">
        Create Account
      </button>
    </form>

    <?php if ($anyOAuthReady): ?>
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,0.12);">
        <div style="text-align:center;font-size:11.5px;color:rgba(255,255,255,0.68);margin-bottom:10px;">Or sign up with</div>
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
      <a href="login.php" style="color:#fde047;text-decoration:none;font-weight:700;">Already registered?</a>
    </div>
  </div>
</body>
</html>
