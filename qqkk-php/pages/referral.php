<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$tab = (string) ($_GET['tab'] ?? 'overview');
if (!in_array($tab, ['overview', 'rewards', 'earnings', 'records', 'invited'], true)) {
    $tab = 'overview';
}
$range = (string) ($_GET['range'] ?? 'all');
$sum = ReferralService::summaryForUser($uid, $range);
$inviteUrl = active_base_url() . '/register.php?r=' . rawurlencode((string) $currentUser['invite_code']);

$pageTitle = 'Invite Friends';
$activePage = 'referral';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';

$tabs = ['overview' => 'Overview', 'rewards' => 'Rewards', 'earnings' => 'Earnings', 'records' => 'Records', 'invited' => 'Invited List'];
?>
<div style="background:#fff;border-bottom:1px solid #e5e7eb;display:flex;overflow-x:auto;">
  <?php foreach ($tabs as $tk => $tl): $act = $tab === $tk; ?>
    <a href="index.php?page=referral&tab=<?= e($tk) ?>&range=<?= e($range) ?>" style="flex:1;white-space:nowrap;text-align:center;padding:11px 10px;text-decoration:none;font-size:12.5px;font-weight:700;color:<?= $act ? '#0284c7' : '#334155' ?>;border-bottom:2px solid <?= $act ? '#0284c7' : 'transparent' ?>;">
      <?= e($tl) ?>
    </a>
  <?php endforeach; ?>
</div>

<div style="padding:12px;">
  <!-- Top Summary Card -->
  <div style="background:linear-gradient(135deg,#e0f2fe,#f0f9ff);border:1px solid #bae6fd;border-radius:12px;padding:12px;display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">
    <div style="display:flex;flex-direction:column;gap:6px;justify-content:center;">
      <div style="background:#fff;border-radius:8px;padding:6px 10px;font-size:12px;color:#334155;">Registers: <strong style="color:#0284c7;"><?= (int) $sum['registers'] ?></strong></div>
      <div style="background:#fff;border-radius:8px;padding:6px 10px;font-size:12px;color:#334155;">Valid Referral: <strong style="color:#0284c7;"><?= (int) $sum['valid_referrals'] ?></strong></div>
    </div>
    <div style="display:flex;flex-direction:column;gap:5px;">
      <div style="background:#fffbeb;border-radius:8px;padding:5px 9px;display:flex;justify-content:space-between;font-size:11.5px;"><span style="color:#b45309;">Today</span><strong>+<?= (int) $sum['today_registers'] ?></strong></div>
      <div style="background:#fffbeb;border-radius:8px;padding:5px 9px;display:flex;justify-content:space-between;font-size:11.5px;"><span style="color:#b45309;">Yesterday</span><strong>+<?= (int) $sum['yesterday_registers'] ?></strong></div>
      <div style="background:#fffbeb;border-radius:8px;padding:5px 9px;display:flex;justify-content:space-between;font-size:11.5px;"><span style="color:#b45309;">This Month</span><strong>+<?= (int) $sum['month_registers'] ?></strong></div>
    </div>
  </div>

  <?php if ($tab === 'overview'): ?>
    <div class="php-card-white">
      <strong style="font-size:14px;display:block;margin-bottom:6px;">Your Exclusive Invite Link</strong>
      <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:9px;font-size:12px;word-break:break-all;color:#0f172a;margin-bottom:8px;"><?= e($inviteUrl) ?></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
        <button type="button" data-copy="<?= e($inviteUrl) ?>" style="background:#0284c7;color:#fff;border:0;border-radius:8px;padding:9px;font-weight:700;cursor:pointer;">Copy Link</button>
        <button type="button" data-copy="<?= e($currentUser['invite_code']) ?>" style="background:#0f172a;color:#fff;border:0;border-radius:8px;padding:9px;font-weight:700;cursor:pointer;">Copy Code: <?= e($currentUser['invite_code']) ?></button>
      </div>
    </div>
    <div class="php-card-white">
      <strong style="font-size:14px;display:block;margin-bottom:6px;">Earnings Summary</strong>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12.5px;">
        <div style="background:#f8fafc;padding:10px;border-radius:8px;">Today Earned<br><strong style="color:#15803d;font-size:16px;">৳ <?= fmt_money($sum['today_earned']) ?></strong></div>
        <div style="background:#f8fafc;padding:10px;border-radius:8px;">Total Earned<br><strong style="color:#15803d;font-size:16px;">৳ <?= fmt_money($sum['total_earned']) ?></strong></div>
      </div>
    </div>

  <?php elseif ($tab === 'rewards'): ?>
    <div class="php-card-white">
      <strong style="font-size:14px;display:block;margin-bottom:6px;">Configured Referral Rules</strong>
      <div style="font-size:12.5px;color:#475569;line-height:1.6;">
        <div>Invite Reward: <strong>৳ <?= fmt_money($sum['config']['invite_reward_amount']) ?></strong></div>
        <div>Minimum Valid Deposit: <strong>৳ <?= fmt_money($sum['config']['min_valid_deposit']) ?></strong></div>
        <div>Deposit Rebate: <strong><?= e((string) $sum['config']['deposit_rebate_pct']) ?>%</strong></div>
        <div>Betting Rebate: <strong><?= e((string) $sum['config']['betting_rebate_pct']) ?>%</strong></div>
        <p style="margin:8px 0 0;"><?= e($sum['config']['rules']) ?></p>
      </div>
    </div>

  <?php elseif ($tab === 'earnings'): ?>
    <div class="php-card-white">
      <strong style="font-size:14px;display:block;margin-bottom:8px;">Verified Earnings Breakdown</strong>
      <table class="php-table">
        <tr><td>Invitation Rewards</td><td style="text-align:right;font-weight:700;">৳ <?= fmt_money($sum['by_type']['invite']) ?></td></tr>
        <tr><td>Deposit Rebates</td><td style="text-align:right;font-weight:700;">৳ <?= fmt_money($sum['by_type']['deposit_rebate']) ?></td></tr>
        <tr><td>Betting Rebates</td><td style="text-align:right;font-weight:700;">৳ <?= fmt_money($sum['by_type']['betting_rebate']) ?></td></tr>
        <tr><th>Total Credited</th><th style="text-align:right;color:#15803d;">৳ <?= fmt_money($sum['total_earned']) ?></th></tr>
      </table>
    </div>

  <?php elseif ($tab === 'records'): ?>
    <div class="php-card-white">
      <strong style="font-size:14px;display:block;margin-bottom:8px;">Reward Records</strong>
      <?php if (empty($sum['reward_records'])): ?>
        <div class="php-empty"><strong>No records found.</strong>No referral rewards credited yet.</div>
      <?php else: ?>
        <table class="php-table">
          <thead><tr><th>Date / Type</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($sum['reward_records'] as $rw): ?>
              <tr>
                <td><strong><?= e(ucwords(str_replace('_', ' ', (string) $rw['reward_type']))) ?></strong><br><span style="color:#64748b;font-size:11px;"><?= e($rw['date']) ?></span></td>
                <td style="font-weight:700;color:#15803d;">৳ <?= fmt_money($rw['amount']) ?></td>
                <td><span class="php-badge approved"><?= e($rw['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <div class="php-card-white">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <strong style="font-size:14px;">Invited List</strong>
        <form method="get" style="display:flex;gap:4px;">
          <input type="hidden" name="page" value="referral">
          <input type="hidden" name="tab" value="invited">
          <select name="range" onchange="this.form.submit()" style="font-size:11.5px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px;">
            <option value="all" <?= $range === 'all' ? 'selected' : '' ?>>All</option>
            <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
            <option value="7d" <?= $range === '7d' ? 'selected' : '' ?>>7 Days</option>
            <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>Month</option>
          </select>
        </form>
      </div>
      <?php if (empty($sum['invited_list'])): ?>
        <div class="php-empty"><strong>No records found.</strong>No invited members yet.</div>
      <?php else: ?>
        <table class="php-table">
          <thead><tr><th>Member</th><th>Registered</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($sum['invited_list'] as $inv): ?>
              <tr>
                <td><strong><?= e($inv['invitee_mask']) ?></strong></td>
                <td style="font-size:11.5px;"><?= e($inv['registered_date']) ?></td>
                <td><span class="php-badge <?= e($inv['status'] === 'qualified' ? 'approved' : 'pending') ?>"><?= e($inv['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
