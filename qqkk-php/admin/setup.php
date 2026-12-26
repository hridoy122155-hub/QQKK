<?php
declare(strict_types=1);

/**
 * One-Time First Owner Admin Setup
 *
 * Permanently locked once an active 'owner' admin exists.
 * Zero default or hardcoded passwords anywhere in source code.
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (AuthService::hasOwnerAdmin()) {
    http_response_code(403);
    exit('Owner setup is permanently disabled because an owner account already exists.');
}

$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('admin');
    try {
        $pwd = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $confirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
        if ($pwd !== $confirm) {
            throw new InvalidArgumentException('Passwords do not match.');
        }
        AuthService::setupFirstOwner(
            isset($_POST['username']) && is_string($_POST['username']) ? $_POST['username'] : '',
            isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '',
            isset($_POST['display_name']) && is_string($_POST['display_name']) ? $_POST['display_name'] : 'Owner',
            $pwd
        );
        redirect('login.php?setup=done');
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Initial Owner Setup — QQKK Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">
  <div class="adm-card" style="width:100%;max-width:450px;padding:28px;">
    <h2 style="margin:0 0 6px;font-size:18px;font-weight:700;color:#fff;">First Owner Setup</h2>
    <p style="margin:0 0 18px;font-size:12.5px;color:var(--adm-muted);">Create your primary Owner Admin account. This setup page locks permanently right after creation.</p>
    <?php if ($err !== ''): ?><div class="adm-alert-err"><?= e($err) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field('admin') ?>
      <div class="adm-field">
        <label class="adm-label">Owner Username (4–32 lowercase, digits, _)</label>
        <input class="adm-input" type="text" name="username" required minlength="4" maxlength="32" value="<?= e($_POST['username'] ?? '') ?>">
      </div>
      <div class="adm-field">
        <label class="adm-label">Owner Email</label>
        <input class="adm-input" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="adm-field">
        <label class="adm-label">Display Name</label>
        <input class="adm-input" type="text" name="display_name" required value="<?= e($_POST['display_name'] ?? 'QQKK Owner') ?>">
      </div>
      <div class="adm-field">
        <label class="adm-label">Strong Password (minimum 10 characters)</label>
        <input class="adm-input" type="password" name="password" required minlength="10">
      </div>
      <div class="adm-field">
        <label class="adm-label">Confirm Password</label>
        <input class="adm-input" type="password" name="password_confirm" required minlength="10">
      </div>
      <button type="submit" class="adm-btn adm-btn-gold" style="width:100%;justify-content:center;margin-top:8px;padding:10px;">Create Owner Account &amp; Lock Setup</button>
    </form>
  </div>
</body>
</html>
