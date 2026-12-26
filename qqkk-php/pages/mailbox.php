<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$items = NotificationService::mailboxForUser((int) $currentUser['id']);
$pageTitle = 'Mailbox';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div class="php-card-white">
    <?php if (empty($items)): ?>
      <div class="php-empty"><strong>No records found.</strong>Your mailbox is empty.</div>
    <?php else: ?>
      <?php foreach ($items as $m): ?>
        <div style="border-bottom:1px solid #f1f5f9;padding:12px 0;">
          <strong style="font-size:14px;color:#0f172a;"><?= e($m['subject']) ?></strong>
          <div style="font-size:11px;color:#94a3b8;margin:2px 0 6px;"><?= e($m['created_at']) ?></div>
          <div style="font-size:13px;color:#334155;line-height:1.5;"><?= nl2br(e($m['body'])) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
