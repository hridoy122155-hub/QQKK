<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$wallet = WalletService::getForUser($uid);
$demoWallet = DemoService::getWallet($currentUser);
$demoHistory = DemoService::getHistory($currentUser, '', 10);
$recentTx = array_slice(TransactionService::forUser($uid), 0, 10);

$pageTitle = 'My Wallet';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div style="background:linear-gradient(135deg,#0f4c2e,#072c1a);color:#fff;border-radius:14px;padding:16px;margin-bottom:12px;">
    <div style="font-size:12px;color:#bbf7d0;">Available Balance</div>
    <div style="font-size:28px;font-weight:900;color:#fde047;margin:4px 0 10px;">৳ <?= fmt_money($wallet['available_balance']) ?></div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;font-size:11.5px;border-top:1px solid rgba(255,255,255,0.14);padding-top:10px;">
      <div><span style="color:#a7f3d0;">Held</span><br><strong>৳ <?= fmt_money($wallet['held_balance']) ?></strong></div>
      <div><span style="color:#a7f3d0;">Deposited</span><br><strong>৳ <?= fmt_money($wallet['total_deposited']) ?></strong></div>
      <div><span style="color:#a7f3d0;">Bonuses</span><br><strong>৳ <?= fmt_money($wallet['total_bonus']) ?></strong></div>
    </div>
    <?php if (!empty($wallet['is_on_hold'])): ?>
      <div class="php-form-err" style="margin-top:10px;margin-bottom:0;">Wallet Hold Active: <?= e($wallet['hold_reason'] ?: 'Contact Customer Service') ?></div>
    <?php endif; ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px;">
      <a href="index.php?page=deposit" style="background:#eab308;color:#111827;text-decoration:none;border-radius:8px;padding:10px;text-align:center;font-weight:800;font-size:13px;">Deposit</a>
      <a href="index.php?page=withdrawal" style="background:#16a34a;color:#fff;text-decoration:none;border-radius:8px;padding:10px;text-align:center;font-weight:800;font-size:13px;">Withdraw</a>
    </div>
  </div>

  <div style="background:#0d1f26;border:1px solid rgba(56,189,248,0.3);color:#e0f2fe;border-radius:14px;padding:14px 16px;margin-bottom:12px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
      <div>
        <div style="font-size:11px;font-weight:800;color:#7dd3fc;text-transform:uppercase;letter-spacing:0.5px;">Virtual Points (Non-Cashable Free Play)</div>
        <div style="font-size:24px;font-weight:900;color:#fff;font-variant-numeric:tabular-nums;margin-top:2px;"><?= number_format((float) ($demoWallet['balance'] ?? 0), 2) ?> <span style="font-size:12px;color:#7dd3fc;">PTS</span></div>
      </div>
      <span style="font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;background:rgba(56,189,248,0.16);border:1px solid rgba(56,189,248,0.35);color:#bae6fd;">Strictly Isolated</span>
    </div>
    <div style="font-size:11px;color:rgba(224,242,254,0.75);margin-top:8px;line-height:1.4;">
      Rounds Played: <strong><?= (int) ($demoWallet['total_rounds'] ?? 0) ?></strong> &bull;
      Wagered: <strong><?= number_format((float) ($demoWallet['total_wagered'] ?? 0), 2) ?> PTS</strong> &bull;
      Won: <strong><?= number_format((float) ($demoWallet['total_won'] ?? 0), 2) ?> PTS</strong><br>
      Real BDT balance cannot be used for betting or converted with Virtual Gaming Points.
    </div>
  </div>

  <div class="php-card-white">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <strong style="font-size:14px;">Recent Ledger Activity (BDT)</strong>
      <a href="index.php?page=transactions" style="font-size:12px;color:#15803d;text-decoration:none;font-weight:700;">View All &rsaquo;</a>
    </div>
    <?php if (empty($recentTx)): ?>
      <div class="php-empty"><strong>No records found.</strong>Your wallet ledger entries will appear here.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Type / Ref</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentTx as $t):
            $refType = (string) ($t['reference_type'] ?? '');
            $refId = (string) ($t['reference_id'] ?? '');
            $hasReceipt = $refId !== '' && in_array($refType, ['deposit', 'withdrawal'], true);
          ?>
            <tr>
              <td>
                <strong><?= e(ucwords(str_replace('_', ' ', (string) $t['tx_type']))) ?></strong><br>
                <span style="color:#64748b;font-size:11px;"><?= e($t['tx_ref']) ?> &bull; <?= e($t['created_at']) ?></span>
                <?php if ($hasReceipt): ?>
                  <br><a href="index.php?page=receipt&type=<?= e($refType) ?>&ref=<?= rawurlencode($refId) ?>" style="font-size:10.5px;font-weight:700;color:#0f766e;text-decoration:none;">View Receipt &rsaquo;</a>
                <?php endif; ?>
              </td>
              <td style="font-weight:700;color:<?= $t['direction'] === 'credit' ? '#15803d' : '#b91c1c' ?>;"><?= $t['direction'] === 'credit' ? '+' : '-' ?>৳ <?= fmt_money($t['amount']) ?></td>
              <td><span class="php-badge <?= e($t['status']) ?>"><?= e($t['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="php-card-white">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <strong style="font-size:14px;">Recent Demo Game History (PTS)</strong>
      <a href="index.php" style="font-size:12px;color:#0284c7;text-decoration:none;font-weight:700;">Play Games &rsaquo;</a>
    </div>
    <?php if (empty($demoHistory)): ?>
      <div class="php-empty"><strong>No demo rounds yet.</strong>Play any of the 38 games to track virtual point rounds here.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Game</th><th>Bet / Result</th><th>Payout</th></tr></thead>
        <tbody>
          <?php foreach ($demoHistory as $dh):
            $winAmt = (float) ($dh['payout'] ?? 0);
            $betAmt = (float) ($dh['bet_amount'] ?? 0);
          ?>
            <tr>
              <td><strong><?= e($dh['title'] ?? ($dh['slug'] ?? 'Game')) ?></strong><br><span style="color:#64748b;font-size:10.5px;"><?= e($dh['provider_code'] ?? '') ?> &bull; <?= e($dh['created_at'] ?? '') ?></span></td>
              <td style="font-size:11.5px;"><?= number_format($betAmt, 2) ?> PTS<br><span style="color:#64748b;font-size:10.5px;"><?= e($dh['summary'] ?? ($dh['outcome'] ?? 'Round')) ?></span></td>
              <td style="font-weight:700;color:<?= $winAmt > 0 ? '#15803d' : '#64748b' ?>;"><?= number_format($winAmt, 2) ?> PTS</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
