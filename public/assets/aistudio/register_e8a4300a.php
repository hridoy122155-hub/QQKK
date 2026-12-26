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
        $username = (string) ($_POST['username'] ?? '');
        $email = (string) ($_POST['email'] ?? '');
        $phone = (string) ($_POST['phone'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        $ref = (string) ($_POST['referral_code'] ?? $pendingRef);
        if ($password !== $confirm) {
            throw new InvalidArgumentException('Passwords do not match.');
        }
        AuthService::registerUser($username, $email, $password, $phone, $ref);
        flash_set('success', 'Welcome to qqkk0.sbs! Your account is ready.');
        redirect('index.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$settings = SettingsService::all();
$authLogo = trim((string) ($settings['auth_logo_url'] ?? ''));
if ($authLogo === '' || !is_safe_url($authLogo)) {
    $authLogo = 'assets/images/auth_logo_qqkk_1797700247057.jpg';
}
$siteName = trim((string) ($settings['site_name'] ?? 'qqkk0.sbs')) ?: 'qqkk0.sbs';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — <?= e($siteName) ?></title>
  <link rel="stylesheet" href="assets/css/qqkk.css">
</head>
<body style="margin:0;background:#062316;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:18px;">
  <div style="width:100%;max-width:400px;background:#0b3220;border:1px solid rgba(255,255,255,0.14);border-radius:16px;padding:24px;color:#fff;box-shadow:0 20px 50px rgba(0,0,0,0.4);">
    <div style="text-align:center;margin-bottom:16px;">
      <img src="<?= e($authLogo) ?>" alt="<?= e($siteName) ?>" style="height:60px;border-radius:12px;margin-bottom:8px;object-fit:contain;">
      <h1 style="margin:0;font-size:20px;">Create Member Account</h1>
      <p style="margin:4px 0 0;font-size:12.5px;color:rgba(255,255,255,0.72);">Register securely on <?= e($siteName) ?></p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="php-form-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="register.php" autocomplete="off">
      <?= csrf_field('user') ?>
      <label class="php-label" style="color:#d1fae5;">Username (4-24 lowercase letters/numbers/_)</label>
      <input class="php-input-full" type="text" name="username" required minlength="4" maxlength="24" placeholder="e.g. player_01" value="<?= e($_POST['username'] ?? '') ?>">

      <label class="php-label" style="color:#d1fae5;">Email Address</label>
      <input class="php-input-full" type="email" name="email" required placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>">

      <label class="php-label" style="color:#d1fae5;">Mobile Number (Optional)</label>
      <input class="php-input-full" type="tel" name="phone" placeholder="01XXXXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">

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

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;font-size:12.5px;color:rgba(255,255,255,0.78);">
      <a href="index.php" style="color:#bbf7d0;text-decoration:none;">&larr; Back to Lobby</a>
      <a href="login.php" style="color:#fde047;text-decoration:none;font-weight:700;">Already registered?</a>
    </div>
  </div>
</body>
</html>
