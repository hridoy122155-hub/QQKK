<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$msg = '';
$err = '';
$lastBalance = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    $rl = rate_limit_check('daily_bonus_claim', (string) $uid, 15, 60);
    if (!$rl['allowed']) {
        $err = 'Too many bonus claim attempts. Please wait ' . max(1, (int) $rl['retry_after']) . ' seconds.';
    } else {
        rate_limit_hit('daily_bonus_claim', (string) $uid, 60);
        try {
            // Strictly ignore any client-supplied amount, user_id, or date fields.
            $claim = BonusService::claimDaily($uid);
            $lastBalance = money($claim['balance_after'] ?? WalletService::getForUser($uid)['available_balance'] ?? 0);
            $msg = 'Day ' . (int) $claim['day_number'] . ' Daily Bonus (৳ ' . fmt_money($claim['amount']) . ') credited automatically to your wallet! Updated Balance: ৳ ' . fmt_money($lastBalance);
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    }
}

$status = BonusService::statusForUser($uid);
$cfg = $status['config'];
$walletBalance = $lastBalance ?? money($status['wallet_balance'] ?? 0);
// Refresh header wallet variable so top bar displays updated balance immediately after POST.
if (isset($currentWallet) && is_array($currentWallet)) {
    $currentWallet['available_balance'] = $walletBalance;
}
$pageTitle = 'Daily Bonus';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <?php if ($msg !== ''): ?>
    <div class="php-form-ok" style="display:flex;align-items:flex-start;gap:8px;line-height:1.45;">
      <span style="font-size:16px;">&#10004;</span>
      <div>
        <strong>Bonus Credited Instantly</strong><br>
        <?= e($msg) ?>
      </div>
    </div>
  <?php endif; ?>
  <?php if ($err !== ''): ?>
    <div class="php-form-err" style="line-height:1.45;">
      <strong>Claim Not Eligible</strong><br>
      <?= e($err) ?>
    </div>
  <?php endif; ?>

  <div style="background:linear-gradient(135deg,#0f4c2e,#14532d,#052e16);color:#fff;border-radius:14px;padding:16px;margin-bottom:12px;text-align:center;">
    <div style="font-size:11.5px;color:#bbf7d0;">Server Time: <?= e($status['server_time']) ?> (<?= e($cfg['timezone']) ?>)</div>
    <h2 style="margin:4px 0 6px;font-size:20px;color:#fde047;">Automatic Daily Bonus</h2>
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(0,0,0,0.28);border:1px solid rgba(253,224,71,0.3);border-radius:99px;padding:5px 14px;font-size:12.5px;margin-bottom:8px;">
      <span style="color:#d1fae5;">Wallet Balance:</span>
      <strong style="color:#fde047;font-variant-numeric:tabular-nums;">৳ <?= fmt_money($walletBalance) ?></strong>
    </div>
    <div style="font-size:13px;opacity:0.95;">Day <?= (int) $status['current_day'] ?> Reward: <strong>৳ <?= fmt_money($status['reward_amount']) ?></strong> (Instant Auto-Credit)</div>

    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:14px 0;">
      <?php foreach ($cfg['amounts'] as $idx => $amt):
        $day = $idx + 1;
        $isToday = ($day === (int) $status['current_day']);
        $isDone = ($status['claimed_today'] && $day <= (int) $status['current_day']) || (!$status['claimed_today'] && $day < (int) $status['current_day']);
      ?>
        <div style="background:<?= $isToday ? 'rgba(250,204,21,0.22)' : 'rgba(255,255,255,0.08)' ?>;border:1px solid <?= $isToday ? '#fde047' : 'rgba(255,255,255,0.14)' ?>;border-radius:10px;padding:8px 4px;">
          <div style="font-size:10.5px;color:#d1fae5;">Day <?= $day ?></div>
          <div style="font-size:13px;font-weight:800;color:<?= $isDone ? '#4ade80' : '#fff' ?>;margin-top:2px;">৳<?= fmt_money($amt) ?></div>
          <?php if ($isDone): ?><div style="font-size:9.5px;color:#4ade80;font-weight:700;">Claimed</div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($status['can_claim']): ?>
      <form method="post" data-lock-submit onsubmit="var b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.textContent='Processing...';}">
        <?= csrf_field('user') ?>
        <button type="submit" style="width:100%;padding:12px;border:0;border-radius:10px;background:linear-gradient(135deg,#eab308,#ca8a04);color:#111827;font-size:15px;font-weight:800;cursor:pointer;">
          Claim Day <?= (int) $status['current_day'] ?> Bonus (৳ <?= fmt_money($status['reward_amount']) ?>)
        </button>
      </form>
      <div style="font-size:11px;color:#bbf7d0;margin-top:6px;">No admin approval needed — eligible bonus credits directly to your wallet.</div>
    <?php elseif ($status['claimed_today']): ?>
      <button type="button" disabled style="width:100%;padding:12px;border:0;border-radius:10px;background:#475569;color:#fff;font-weight:800;">Already Claimed Today — Come Back Tomorrow</button>
    <?php else: ?>
      <div class="php-form-err" style="margin:0;text-align:left;"><?= e($status['ineligible_reason'] ?: 'You are not currently eligible to claim Daily Bonus.') ?></div>
    <?php endif; ?>
  </div>

  <div class="php-card-white">
    <strong style="font-size:13.5px;display:block;margin-bottom:8px;">Eligibility Checklist</strong>
    <div style="display:flex;flex-direction:column;gap:6px;">
      <?php foreach (($status['checks'] ?? []) as $chk): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;">
          <span style="color:#0f172a;font-weight:600;"><?= e($chk['label']) ?></span>
          <span style="font-weight:700;color:<?= !empty($chk['ok']) ? '#15803d' : '#b91c1c' ?>;">
            <?= !empty($chk['ok']) ? '&#10004; ' : '&#10006; ' ?><?= e($chk['detail']) ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="php-card-white">
    <strong style="font-size:13.5px;display:block;margin-bottom:4px;">Rules &amp; Instructions</strong>
    <p style="font-size:12px;color:#475569;margin:0;line-height:1.5;"><?= nl2br(e($cfg['rules'])) ?></p>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;">My Claim History</strong>
    <?php if (empty($status['history'])): ?>
      <div class="php-empty"><strong>No records found.</strong>No daily bonuses claimed yet.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Date</th><th>Day</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($status['history'] as $h): ?>
            <tr>
              <td><?= e($h['claim_date']) ?><br><span style="color:#94a3b8;font-size:10px;"><?= e($h['created_at']) ?></span></td>
              <td>Day <?= (int) $h['day_number'] ?></td>
              <td style="font-weight:700;color:#15803d;">+৳ <?= fmt_money($h['amount']) ?></td>
              <td><span style="font-size:11px;font-weight:700;color:#15803d;">Credited</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
