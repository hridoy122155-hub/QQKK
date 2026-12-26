<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        NotificationService::sendSupportMessage($uid, 'user', (string) ($_POST['message'] ?? ''), null, (string) $currentUser['account_id']);
        redirect('index.php?page=support');
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

NotificationService::markSupportRead($uid, 'user');
$messages = NotificationService::threadForUser($uid);
$supportName = trim((string) ($settings['support_name'] ?? 'QQKK Support'));
$greeting = trim((string) ($settings['support_greeting'] ?? 'স্বাগতম! আপনার কী ধরনের সহায়তা প্রয়োজন, অনুগ্রহ করে জানান।'));

$pageTitle = $supportName;
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="display:flex;flex-direction:column;height:calc(100vh - 118px);">
  <div style="background:#0f5132;color:#d1fae5;font-size:11.5px;padding:7px 12px;text-align:center;">
    Live Customer Service &bull; Messages are stored securely and answered by the Support Team.
  </div>

  <?php if ($err !== ''): ?>
    <div style="padding:8px 12px 0;"><div class="php-form-err"><?= e($err) ?></div></div>
  <?php endif; ?>

  <div id="cs-messages" style="flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px;background:#e5e7eb;">
    <div style="align-self:flex-start;max-width:82%;background:#fff;color:#111827;border-radius:12px;padding:9px 12px;font-size:13px;line-height:1.45;box-shadow:0 1px 4px rgba(0,0,0,0.08);">
      <strong style="display:block;font-size:11px;color:#15803d;margin-bottom:2px;"><?= e($supportName) ?></strong>
      <?= e($greeting) ?>
    </div>
    <?php foreach ($messages as $m): $isUser = ($m['sender_role'] ?? 'user') === 'user'; ?>
      <div style="align-self:<?= $isUser ? 'flex-end' : 'flex-start' ?>;max-width:82%;background:<?= $isUser ? '#15803d' : '#fff' ?>;color:<?= $isUser ? '#fff' : '#111827' ?>;border-radius:12px;padding:9px 12px;font-size:13px;line-height:1.45;box-shadow:0 1px 4px rgba(0,0,0,0.08);">
        <?php if (!$isUser): ?><strong style="display:block;font-size:11px;color:#15803d;margin-bottom:2px;"><?= e($m['sender_name'] ?: $supportName) ?></strong><?php endif; ?>
        <div><?= nl2br(e($m['body'])) ?></div>
        <div style="font-size:10px;opacity:0.68;margin-top:4px;text-align:<?= $isUser ? 'right' : 'left' ?>;"><?= e($m['created_at']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <form method="post" id="cs-send-form" style="background:#fff;border-top:1px solid #d1d5db;padding:8px 10px;display:flex;gap:8px;align-items:center;">
    <?= csrf_field('user') ?>
    <input type="text" name="message" id="cs-msg-input" required maxlength="1500" placeholder="Type your message..." style="flex:1;padding:10px 12px;border:1px solid #cbd5e1;border-radius:99px;font-size:13.5px;outline:none;">
    <button type="submit" style="background:#15803d;color:#fff;border:0;border-radius:99px;padding:10px 18px;font-weight:700;cursor:pointer;">Send</button>
  </form>
</div>
<script>window.QQKK_SUPPORT_POLL = true;</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
