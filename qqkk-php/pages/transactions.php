<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$type = (string) ($_GET['type'] ?? 'all');
$range = (string) ($_GET['range'] ?? 'all');
$q = (string) ($_GET['q'] ?? '');
$pg = max(1, (int) ($_GET['pg'] ?? 1));
$paged = paginate(TransactionService::forUser($uid, $type, $range, $q), $pg, 20);

$pageTitle = 'Transactions';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=wallet';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div class="php-card-white">
    <form method="get" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
      <input type="hidden" name="page" value="transactions">
      <select class="php-input-full" name="type">
        <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All Types</option>
        <option value="deposit" <?= $type === 'deposit' ? 'selected' : '' ?>>Deposit</option>
        <option value="withdrawal" <?= $type === 'withdrawal' ? 'selected' : '' ?>>Withdrawal</option>
        <option value="daily_bonus" <?= $type === 'daily_bonus' ? 'selected' : '' ?>>Daily Bonus</option>
        <option value="bonus" <?= $type === 'bonus' ? 'selected' : '' ?>>Bonus</option>
        <option value="referral_reward" <?= $type === 'referral_reward' ? 'selected' : '' ?>>Referral</option>
        <option value="vip_salary" <?= $type === 'vip_salary' ? 'selected' : '' ?>>VIP Salary</option>
        <option value="adjustment" <?= $type === 'adjustment' ? 'selected' : '' ?>>Adjustment</option>
      </select>
      <select class="php-input-full" name="range">
        <option value="all" <?= $range === 'all' ? 'selected' : '' ?>>All Dates</option>
        <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
        <option value="7d" <?= $range === '7d' ? 'selected' : '' ?>>Last 7 Days</option>
        <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>This Month</option>
      </select>
      <input class="php-input-full" style="grid-column:1/-1;" type="search" name="q" value="<?= e($q) ?>" placeholder="Search reference or description">
      <button type="submit" style="grid-column:1/-1;background:#0f172a;color:#fff;border:0;border-radius:8px;padding:9px;font-weight:700;cursor:pointer;">Filter Ledger</button>
    </form>
  </div>

  <div class="php-card-white">
    <?php if (empty($paged['items'])): ?>
      <div class="php-empty"><strong>No records found.</strong>No matching ledger entries.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Details</th><th>Amount</th><th>After</th></tr></thead>
        <tbody>
          <?php foreach ($paged['items'] as $t):
            $refType = (string) ($t['reference_type'] ?? '');
            $refId = (string) ($t['reference_id'] ?? '');
            $hasReceipt = $refId !== '' && in_array($refType, ['deposit', 'withdrawal'], true);
          ?>
            <tr>
              <td>
                <strong><?= e(ucwords(str_replace('_', ' ', (string) $t['tx_type']))) ?></strong><br>
                <span style="font-size:11px;color:#475569;"><?= e($t['description']) ?></span><br>
                <span style="font-size:10px;color:#94a3b8;"><?= e($t['tx_ref']) ?> &bull; <?= e($t['created_at']) ?></span>
                <?php if ($hasReceipt): ?>
                  <br><a href="index.php?page=receipt&type=<?= e($refType) ?>&ref=<?= rawurlencode($refId) ?>" style="font-size:10.5px;font-weight:700;color:#0f766e;text-decoration:none;">View Receipt &rsaquo;</a>
                <?php endif; ?>
              </td>
              <td style="font-weight:700;color:<?= $t['direction'] === 'credit' ? '#15803d' : '#b91c1c' ?>;"><?= $t['direction'] === 'credit' ? '+' : '-' ?>৳ <?= fmt_money($t['amount']) ?></td>
              <td style="font-size:11.5px;">৳ <?= fmt_money($t['balance_after']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="php-pager">
        <span>Page <?= (int) $paged['page'] ?> / <?= (int) $paged['pages'] ?> (<?= (int) $paged['total'] ?>)</span>
        <div class="php-btn-row">
          <?php if ($paged['page'] > 1): ?><a href="?page=transactions&type=<?= e($type) ?>&range=<?= e($range) ?>&q=<?= rawurlencode($q) ?>&pg=<?= $paged['page'] - 1 ?>">Prev</a><?php endif; ?>
          <?php if ($paged['page'] < $paged['pages']): ?><a href="?page=transactions&type=<?= e($type) ?>&range=<?= e($range) ?>&q=<?= rawurlencode($q) ?>&pg=<?= $paged['page'] + 1 ?>">Next</a><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
