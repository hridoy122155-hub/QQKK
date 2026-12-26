<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once __DIR__ . '/includes/bootstrap.php';

if (AuthService::currentUser()) {
    redirect('index.php');
}

$error = '';
$next = (string) ($_GET['next'] ?? 'index.php');
if (preg_match('#^/?index\.php(\?[a-zA-Z0-9_=&%.-]*)?$#', $next) !== 1) {
    $next = 'index.php';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        $identifier = (string) ($_POST['identifier'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        AuthService::loginUser($identifier, $password);
        flash_set('success', 'Signed in successfully.');
        redirect($next);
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
  <title>Login — <?= e($siteName) ?></title>
  <link rel="stylesheet" href="assets/css/qqkk.css">
</head>
<body style="margin:0;background:#062316;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:18px;">
  <div style="width:100%;max-width:400px;background:#0b3220;border:1px solid rgba(255,255,255,0.14);border-radius:16px;padding:24px;color:#fff;box-shadow:0 20px 50px rgba(0,0,0,0.4);">
    <div style="text-align:center;margin-bottom:18px;">
      <img src="<?= e($authLogo) ?>" alt="<?= e($siteName) ?>" style="height:64px;border-radius:12px;margin-bottom:8px;object-fit:contain;">
      <h1 style="margin:0;font-size:20px;">Member Login</h1>
      <p style="margin:4px 0 0;font-size:12.5px;color:rgba(255,255,255,0.72);">Sign in to your <?= e($siteName) ?> account</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="php-form-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php?next=<?= rawurlencode($next) ?>" autocomplete="off">
      <?= csrf_field('user') ?>
      <label class="php-label" style="color:#d1fae5;">Username or Email</label>
      <input class="php-input-full" type="text" name="identifier" required placeholder="Enter username or email" value="<?= e($_POST['identifier'] ?? '') ?>">

      <label class="php-label" style="color:#d1fae5;">Login Password</label>
      <input class="php-input-full" type="password" name="password" required placeholder="Enter password">

      <button type="submit" style="width:100%;margin-top:16px;padding:12px;border:0;border-radius:10px;background:linear-gradient(135deg,#22c55e,#15803d);color:#fff;font-size:15px;font-weight:700;cursor:pointer;">
        Sign In
      </button>
    </form>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;font-size:12.5px;color:rgba(255,255,255,0.78);">
      <a href="index.php" style="color:#bbf7d0;text-decoration:none;">&larr; Back to Lobby</a>
      <a href="register.php" style="color:#fde047;text-decoration:none;font-weight:700;">Create Account</a>
    </div>
  </div>
</body>
</html>
