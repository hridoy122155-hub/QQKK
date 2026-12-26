<?php
declare(strict_types=1);

/**
 * QQKK User Panel Header Shell
 * Preserves original mobile-first emerald-green aesthetic & branding.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = $pageTitle ?? 'qqkk0.sbs';
$activePage = $activePage ?? 'home';
$showBackBar = $showBackBar ?? ($activePage !== 'home');
$backUrl = $backUrl ?? 'index.php';
$backRightHtml = $backRightHtml ?? '';
$currentUser = AuthService::currentUser();
$wallet = $currentUser ? WalletService::getForUser((int) $currentUser['id']) : null;
$settings = SettingsService::all();
$unreadNotif = $currentUser ? NotificationService::unreadCount((int) $currentUser['id']) : 0;
$csrfToken = csrf_token('user');
$flashSuccess = flash_get('success');
$flashError = flash_get('error');
$isLightSubpage = in_array($activePage, ['vip', 'referral', 'security', 'profile', 'deposit', 'withdrawal', 'transactions', 'daily-bonus', 'rewards', 'announcements', 'mailbox', 'notifications', 'betting-records', 'help'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= e($pageTitle) ?> — <?= e($settings['site_name'] ?? 'qqkk0.sbs') ?></title>
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <meta name="description" content="qqkk0.sbs Gaming Platform">
  <link rel="canonical" href="<?= e(canonical_url($activePage === 'home' ? '' : ('index.php?page=' . rawurlencode($activePage)))) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?> — <?= e($settings['site_name'] ?? 'qqkk0.sbs') ?>">
  <meta property="og:url" content="<?= e(canonical_url($activePage === 'home' ? '' : ('index.php?page=' . rawurlencode($activePage)))) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/qqkk.css')) ?>">
</head>
<body style="margin:0;background:#062316;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#fff;">
<div class="php-page-wrap" style="<?= $isLightSubpage ? 'background:#f3f5f8;color:#1f2937;' : '' ?>">

<?php if ($showBackBar): ?>
  <header style="position:sticky;top:0;z-index:40;background:#0b2c1d;color:#fff;height:52px;display:flex;align-items:center;justify-content:space-between;padding:0 12px;box-shadow:0 2px 8px rgba(0,0,0,0.2);">
    <a href="<?= e($backUrl) ?>" style="color:#fff;text-decoration:none;width:36px;height:36px;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;" aria-label="Back">&lsaquo;</a>
    <div style="font-size:15.5px;font-weight:700;text-align:center;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($pageTitle) ?></div>
    <div style="min-width:36px;display:flex;align-items:center;justify-content:flex-end;font-size:13px;"><?= $backRightHtml ?></div>
  </header>
<?php else: ?>
  <header style="position:sticky;top:0;z-index:40;background:linear-gradient(180deg,#082819 0%,#0b3220 100%);padding:8px 12px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.08);">
    <?php
      $hdrLogo = trim((string) ($settings['site_logo_url'] ?? ''));
      if ($hdrLogo === '' || !is_safe_url($hdrLogo)) {
          $hdrLogo = 'assets/images/header_logo_qqkk_1797700245661.jpg';
      }
      $hdrName = trim((string) ($settings['site_name'] ?? 'qqkk0.sbs')) ?: 'qqkk0.sbs';
    ?>
    <a href="index.php?page=member-center" style="color:#fff;text-decoration:none;font-size:20px;line-height:1;padding:4px 6px;" aria-label="Menu">&#9776;</a>
    <a href="index.php" style="display:flex;align-items:center;gap:6px;text-decoration:none;">
      <img src="<?= e(asset_url($hdrLogo)) ?>" alt="<?= e($hdrName) ?>" style="height:34px;border-radius:6px;object-fit:contain;" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
      <span style="display:none;font-size:18px;font-weight:900;color:#fde047;letter-spacing:0.6px;"><?= e($hdrName) ?></span>
    </a>
    <div style="display:flex;align-items:center;gap:8px;">
      <?php if ($currentUser): ?>
        <a href="index.php?page=notifications" style="position:relative;color:#fef08a;text-decoration:none;font-size:17px;padding:4px;" aria-label="Notifications">
          &#128276;
          <?php if ($unreadNotif > 0): ?>
            <span style="position:absolute;top:0;right:-2px;background:#ef4444;color:#fff;font-size:9px;font-weight:700;padding:1px 4px;border-radius:99px;"><?= (int) $unreadNotif ?></span>
          <?php endif; ?>
        </a>
        <a href="index.php?page=member-center" style="background:rgba(255,255,255,0.12);color:#fff;text-decoration:none;font-size:11.5px;font-weight:700;padding:5px 10px;border-radius:99px;">
          <?= e($currentUser['account_id']) ?>
        </a>
      <?php else: ?>
        <a href="login.php" style="background:#eab308;color:#111827;text-decoration:none;font-size:12px;font-weight:700;padding:6px 12px;border-radius:6px;">Login</a>
        <a href="register.php" style="background:#16a34a;color:#fff;text-decoration:none;font-size:12px;font-weight:700;padding:6px 12px;border-radius:6px;">Register</a>
      <?php endif; ?>
    </div>
  </header>
<?php endif; ?>

<?php if (!empty($settings['maintenance_mode'])): ?>
  <div style="background:#7c2d12;color:#ffedd5;font-size:12px;padding:8px 12px;text-align:center;font-weight:600;">
    Platform maintenance notice is active. Some operations may be temporarily paused.
  </div>
<?php endif; ?>

<main style="flex:1;padding-bottom:74px;">
  <?php if ($flashSuccess !== null): ?>
    <div style="padding:10px 12px 0;"><div class="php-form-ok"><?= e($flashSuccess) ?></div></div>
  <?php endif; ?>
  <?php if ($flashError !== null): ?>
    <div style="padding:10px 12px 0;"><div class="php-form-err"><?= e($flashError) ?></div></div>
  <?php endif; ?>
