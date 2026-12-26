<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$range = (string) ($_GET['range'] ?? 'all');
$provider = (string) ($_GET['provider'] ?? 'all');
$records = GameService::bettingRecordsForUser($uid, $range, $provider);
$providers = GameService::listProviders();

$pageTitle = 'Betting Record';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <div class="php-card-white">
    <form method="get" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
      <input type="hidden" name="page" value="betting-records">
      <select class="php-input-full" name="provider">
        <option value="all">All Providers</option>
        <?php foreach ($providers as $p): ?>
          <option value="<?= e($p['code']) ?>" <?= strtoupper($provider) === strtoupper((string) $p['code']) ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="php-input-full" name="range">
        <option value="all" <?= $range === 'all' ? 'selected' : '' ?>>All Dates</option>
        <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
        <option value="7d" <?= $range === '7d' ? 'selected' : '' ?>>7 Days</option>
        <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>This Month</option>
      </select>
      <button type="submit" style="grid-column:1/-1;background:#0f172a;color:#fff;border:0;border-radius:8px;padding:9px;font-weight:700;cursor:pointer;">Apply Filter</button>
    </form>
  </div>

  <div class="php-card-white">
    <?php if (empty($records)): ?>
      <div class="php-empty">
        <strong>No records found.</strong>
        Betting records populate automatically once the external Game Aggregator API is connected.
      </div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Game</th><th>Bet</th><th>Win/Loss</th></tr></thead>
        <tbody>
          <?php foreach ($records as $b): ?>
            <tr>
              <td><strong><?= e($b['game_title']) ?></strong><br><span style="font-size:10.5px;color:#64748b;"><?= e($b['provider_code']) ?> &bull; <?= e($b['bet_date']) ?></span></td>
              <td>৳ <?= fmt_money($b['bet_amount']) ?></td>
              <td style="font-weight:700;color:<?= money($b['win_loss']) >= 0 ? '#15803d' : '#b91c1c' ?>;">৳ <?= fmt_money($b['win_loss']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
