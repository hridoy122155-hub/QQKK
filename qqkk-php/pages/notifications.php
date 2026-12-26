<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    NotificationService::markRead($uid, (int) ($_POST['notification_id'] ?? 0));
    redirect('index.php?page=notifications');
}
$items = NotificationService::forUser($uid);

$pageTitle = 'Notifications';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div class="php-card-white">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <strong style="font-size:14px;">Activity &amp; System Alerts</strong>
      <?php if (!empty($items)): ?>
        <form method="post">
          <?= csrf_field('user') ?>
          <input type="hidden" name="notification_id" value="0">
          <button type="submit" style="background:#f1f5f9;border:0;border-radius:6px;padding:5px 10px;font-size:11.5px;font-weight:700;cursor:pointer;">Mark All Read</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if (empty($items)): ?>
      <div class="php-empty"><strong>No records found.</strong>You have no notifications yet.</div>
    <?php else: ?>
      <?php foreach ($items as $n): ?>
        <div style="border-bottom:1px solid #f1f5f9;padding:10px 0;opacity:<?= empty($n['is_read']) ? '1' : '0.72' ?>;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
            <strong style="font-size:13.5px;color:#0f172a;"><?= e($n['title']) ?></strong>
            <?php if (empty($n['is_read'])): ?><span class="php-badge pending">New</span><?php endif; ?>
          </div>
          <div style="font-size:12.5px;color:#334155;margin:4px 0;"><?= e($n['message']) ?></div>
          <div style="font-size:10.5px;color:#94a3b8;"><?= e($n['created_at']) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
