<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!AuthService::hasOwnerAdmin()) {
    redirect('setup.php');
}
if (AuthService::currentAdmin()) {
    redirect('index.php');
}

$err = '';
$ok = ($_GET['setup'] ?? '') === 'done' ? 'Owner account created and setup is now permanently locked. Sign in below.' : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('admin');
    try {
        $admIdent = isset($_POST['identifier']) && is_string($_POST['identifier']) ? $_POST['identifier'] : '';
        $admPass = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        AuthService::loginAdmin($admIdent, $admPass);
        redirect('index.php');
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}
$settings = SettingsService::all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Owner Sign In — <?= e($settings['site_name'] ?? 'QQKK') ?> Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">
  <div class="adm-card" style="width:100%;max-width:410px;padding:28px;">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
      <img src="<?= e(admin_asset_url((string) ($settings['site_logo_url'] ?? 'assets/images/header_logo_qqkk_1797700245661.jpg'))) ?>" alt="QQKK" style="height:36px;border-radius:7px;object-fit:contain;" onerror="this.style.display='none';">
      <div>
        <h2 style="margin:0;font-size:17px;font-weight:700;color:#fff;"><?= e($settings['site_name'] ?? 'qqkk0.sbs') ?> Admin</h2>
        <div style="font-size:12px;color:var(--adm-muted);">Isolated administrator sign-in</div>
      </div>
    </div>
    <?php if ($ok !== ''): ?><div class="adm-alert-ok"><?= e($ok) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="adm-alert-err"><?= e($err) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field('admin') ?>
      <div class="adm-field">
        <label class="adm-label">Admin Username or Email</label>
        <input class="adm-input" type="text" name="identifier" required autofocus placeholder="owner@qqkk0.sbs">
      </div>
      <div class="adm-field">
        <label class="adm-label">Password</label>
        <input class="adm-input" type="password" name="password" required placeholder="••••••••••">
      </div>
      <button type="submit" class="adm-btn adm-btn-green" style="width:100%;justify-content:center;margin-top:8px;padding:10px;">Sign In</button>
    </form>
  </div>
</body>
</html>
