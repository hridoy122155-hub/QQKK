<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$msg = '';
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        VipService::requestUpgrade($uid);
        $msg = 'VIP upgrade request submitted for Admin verification.';
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$vip = VipService::statusForUser($uid);
$cfg = $vip['config'];
$pageTitle = 'VIP Center';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <?php if ($msg !== ''): ?><div class="php-form-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="php-form-err"><?= e($err) ?></div><?php endif; ?>

  <div style="background:linear-gradient(135deg,#e2e8f0,#f8fafc,#cbd5e1);color:#0f172a;border-radius:14px;padding:16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <div>
      <div style="font-size:11.5px;color:#475569;font-weight:700;">Current Tier</div>
      <div style="font-size:26px;font-weight:900;">VIP<?= (int) $vip['current_level'] ?></div>
    </div>
    <?php if ($vip['pending_request']): ?>
      <span class="php-badge pending">Upgrade Pending</span>
    <?php elseif ($vip['can_upgrade']): ?>
      <form method="post">
        <?= csrf_field('user') ?>
        <button type="submit" style="background:#0f172a;color:#fff;border:0;border-radius:99px;padding:9px 18px;font-weight:700;cursor:pointer;">Upgrade &rarr;</button>
      </form>
    <?php else: ?>
      <span style="background:#fff;padding:7px 14px;border-radius:99px;font-size:12px;font-weight:700;color:#64748b;">Upgrade Locked</span>
    <?php endif; ?>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;">Level Up Requirements</strong>
    <?php if (!$vip['next_level']): ?>
      <div class="php-empty" style="padding:18px 8px;"><strong>No higher VIP tier configured.</strong>Admin can configure VIP tiers in settings.</div>
    <?php else: $next = $vip['next_level']; ?>
      <div style="font-size:12.5px;color:#475569;margin-bottom:10px;">Target: <strong>VIP<?= (int) $next['level'] ?></strong> (Salary: ৳ <?= fmt_money($next['salary'] ?? 0) ?>)</div>
      <div style="margin-bottom:10px;">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
          <span>Total Deposit</span>
          <strong>৳ <?= fmt_money($vip['total_deposit']) ?> / ৳ <?= fmt_money($next['min_deposit'] ?? 0) ?> (<?= (int) $vip['dep_percent'] ?>%)</strong>
        </div>
        <div style="height:8px;background:#e2e8f0;border-radius:99px;overflow:hidden;"><div style="height:100%;width:<?= (int) $vip['dep_percent'] ?>%;background:#16a34a;"></div></div>
      </div>
      <div>
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
          <span>Total Bet</span>
          <strong>৳ <?= fmt_money($vip['total_bet']) ?> / ৳ <?= fmt_money($next['min_bet'] ?? 0) ?> (<?= (int) $vip['bet_percent'] ?>%)</strong>
        </div>
        <div style="height:8px;background:#e2e8f0;border-radius:99px;overflow:hidden;"><div style="height:100%;width:<?= (int) $vip['bet_percent'] ?>%;background:#2563eb;"></div></div>
      </div>
    <?php endif; ?>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:6px;">VIP Rules</strong>
    <p style="font-size:12.5px;color:#475569;margin:0;line-height:1.5;"><?= e($cfg['rules']) ?></p>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;">VIP History &amp; Salary</strong>
    <?php if (empty($vip['history'])): ?>
      <div class="php-empty"><strong>No records found.</strong>No VIP events or salary payouts yet.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Event</th><th>Details</th><th>Amount</th></tr></thead>
        <tbody>
          <?php foreach ($vip['history'] as $h): ?>
            <tr>
              <td><strong><?= e(ucwords(str_replace('_', ' ', (string) $h['event_type']))) ?></strong></td>
              <td style="font-size:11.5px;"><?= e($h['note']) ?><br><span style="color:#94a3b8;"><?= e($h['created_at']) ?></span></td>
              <td style="font-weight:700;color:#15803d;"><?= money($h['amount']) > 0 ? '৳ ' . fmt_money($h['amount']) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
