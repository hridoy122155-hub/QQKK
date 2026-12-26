<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$promos = BonusService::listPromotions(true);
$myRewards = $currentUser ? BonusService::rewardClaimsForUser((int) $currentUser['id']) : [];

$pageTitle = 'Promotions & Rewards';
$activePage = 'rewards';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div class="php-card-white" style="display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,#0f4c2e,#14532d);color:#fff;">
    <div>
      <div style="font-size:12px;color:#bbf7d0;">Daily Check-in</div>
      <div style="font-size:16px;font-weight:800;color:#fde047;">Claim Daily Bonus</div>
    </div>
    <a href="index.php?page=daily-bonus" style="background:#eab308;color:#111827;text-decoration:none;border-radius:8px;padding:8px 14px;font-size:12.5px;font-weight:800;">Open &rarr;</a>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;">Active Promotions</strong>
    <?php if (empty($promos)): ?>
      <div class="php-empty"><strong>No records found.</strong>No promotions published by Admin yet.</div>
    <?php else: ?>
      <?php foreach ($promos as $p): ?>
        <div style="border:1px solid #e2e8f0;border-radius:10px;padding:12px;margin-bottom:8px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:14px;color:#0f172a;"><?= e($p['title']) ?></strong>
            <?php if (money($p['reward_amount']) > 0): ?><span class="php-badge approved">৳ <?= fmt_money($p['reward_amount']) ?></span><?php endif; ?>
          </div>
          <p style="margin:6px 0 0;font-size:12.5px;color:#475569;line-height:1.5;"><?= nl2br(e($p['description'])) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <?php if ($currentUser): ?>
    <div class="php-card-white">
      <strong style="font-size:14px;display:block;margin-bottom:8px;">My Credited Rewards</strong>
      <?php if (empty($myRewards)): ?>
        <div class="php-empty"><strong>No records found.</strong>No bonus rewards credited yet.</div>
      <?php else: ?>
        <table class="php-table">
          <thead><tr><th>Reward</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($myRewards as $r): ?>
              <tr>
                <td><strong><?= e($r['title']) ?></strong><br><span style="font-size:11px;color:#64748b;"><?= e($r['created_at']) ?></span></td>
                <td style="font-weight:700;color:#15803d;">+৳ <?= fmt_money($r['amount']) ?></td>
                <td><span class="php-badge approved"><?= e($r['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
