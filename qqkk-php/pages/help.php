<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = 'Help Center';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';

$tgUrl = trim((string) ($settings['telegram_url'] ?? ''));
$androidUrl = trim((string) ($settings['app_download_url'] ?? ''));
$iosUrl = trim((string) ($settings['ios_download_url'] ?? ''));
?>
<div style="padding:12px;">
  <div class="php-card-white">
    <h3 style="margin:0 0 8px;font-size:15px;">QQKK Help Center</h3>
    <p style="font-size:13px;color:#334155;line-height:1.6;margin:0;"><?= nl2br(e($settings['help_center_body'] ?? '')) ?></p>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;">Official Channels &amp; Apps</strong>
    <div style="display:flex;flex-direction:column;gap:8px;">
      <a href="index.php?page=support" style="background:#15803d;color:#fff;text-decoration:none;border-radius:8px;padding:10px 12px;font-weight:700;font-size:13px;text-align:center;">Open Customer Service Live Chat</a>
      <?php if ($tgUrl !== '' && is_safe_url($tgUrl)): ?>
        <a href="<?= e($tgUrl) ?>" target="_blank" rel="noopener" style="background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;padding:10px 12px;font-weight:700;font-size:13px;text-align:center;">Telegram: <?= e($settings['support_telegram_label'] ?? 'QQKK Official') ?></a>
      <?php else: ?>
        <div style="font-size:12px;color:#64748b;text-align:center;">Telegram URL not configured yet.</div>
      <?php endif; ?>
      <?php if ($androidUrl !== '' && is_safe_url($androidUrl)): ?>
        <a href="<?= e($androidUrl) ?>" target="_blank" rel="noopener" style="background:#0f172a;color:#fff;text-decoration:none;border-radius:8px;padding:10px 12px;font-weight:700;font-size:13px;text-align:center;">Download Android App</a>
      <?php endif; ?>
      <?php if ($iosUrl !== '' && is_safe_url($iosUrl)): ?>
        <a href="<?= e($iosUrl) ?>" target="_blank" rel="noopener" style="background:#334155;color:#fff;text-decoration:none;border-radius:8px;padding:10px 12px;font-weight:700;font-size:13px;text-align:center;">Download iOS App</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
