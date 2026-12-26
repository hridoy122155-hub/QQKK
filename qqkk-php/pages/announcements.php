<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$items = NotificationService::listAnnouncements(true);
$pageTitle = 'Announcements';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div class="php-card-white">
    <?php if (empty($items)): ?>
      <div class="php-empty"><strong>No records found.</strong>No announcements published yet.</div>
    <?php else: ?>
      <?php foreach ($items as $a): ?>
        <div style="border-bottom:1px solid #f1f5f9;padding:12px 0;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <strong style="font-size:14px;color:#0f172a;"><?= e($a['title']) ?></strong>
            <span class="php-badge api"><?= e($a['category']) ?></span>
          </div>
          <div style="font-size:11px;color:#94a3b8;margin:2px 0 6px;"><?= e($a['created_at']) ?></div>
          <div style="font-size:13px;color:#334155;line-height:1.5;"><?= nl2br(e($a['body'])) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
