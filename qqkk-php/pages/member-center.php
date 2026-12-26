<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = 'Member Center';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';

$uid = (int) $currentUser['id'];
$wallet = WalletService::getForUser($uid);
$demoWallet = DemoService::getWallet($currentUser);
$sec = UserService::securityScore($uid);
$tgUrl = trim((string) ($settings['telegram_url'] ?? ''));

$menuItems = [
    ['label' => 'Back Homepage', 'href' => 'index.php', 'icon' => '&#127968;'],
    ['label' => 'My Wallet', 'href' => 'index.php?page=wallet', 'icon' => '&#128179;'],
    ['label' => 'Daily Bonus', 'href' => 'index.php?page=daily-bonus', 'icon' => '&#127873;'],
    ['label' => 'VIP Center (VIP' . (int) ($currentUser['vip_level'] ?? 0) . ')', 'href' => 'index.php?page=vip', 'icon' => '&#128081;'],
    ['label' => 'Invite Friends', 'href' => 'index.php?page=referral', 'icon' => '&#129309;'],
    ['label' => 'My Account / Profile', 'href' => 'index.php?page=profile', 'icon' => '&#128100;'],
    ['label' => 'Mailbox', 'href' => 'index.php?page=mailbox', 'icon' => '&#128231;'],
    ['label' => 'Announcement', 'href' => 'index.php?page=announcements', 'icon' => '&#128226;'],
    ['label' => 'Notifications', 'href' => 'index.php?page=notifications', 'icon' => '&#128276;'],
    ['label' => 'Transactions', 'href' => 'index.php?page=transactions', 'icon' => '&#128203;'],
    ['label' => 'Modify Passwords & Security', 'href' => 'index.php?page=security', 'icon' => '&#128273;'],
    ['label' => 'Betting Record', 'href' => 'index.php?page=betting-records', 'icon' => '&#128338;'],
    ['label' => 'Customer Service', 'href' => 'index.php?page=support', 'icon' => '&#127911;'],
    ['label' => 'Help Center', 'href' => 'index.php?page=help', 'icon' => '&#10067;'],
];
?>

<div style="padding:12px;">
  <!-- Account Summary Card -->
  <div style="background:linear-gradient(135deg,#0f4c2e,#072c1a);border:1px solid rgba(250,204,21,0.3);border-radius:14px;padding:16px;margin-bottom:12px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
      <div>
        <div style="font-size:12px;color:#bbf7d0;">Account ID</div>
        <div style="font-size:18px;font-weight:800;color:#fff;"><?= e($currentUser['account_id']) ?></div>
        <div style="font-size:12px;color:rgba(255,255,255,0.75);margin-top:2px;">@<?= e($currentUser['username']) ?> &bull; Security: <?= e($sec['level']) ?> (<?= (int) $sec['percent'] ?>%)</div>
      </div>
      <span class="php-badge approved" style="font-size:12px;padding:4px 10px;">VIP<?= (int) ($currentUser['vip_level'] ?? 0) ?></span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px;background:rgba(0,0,0,0.25);padding:10px;border-radius:10px;">
      <div>
        <div style="font-size:11px;color:#a7f3d0;">Available Balance</div>
        <div style="font-size:18px;font-weight:800;color:#fde047;">৳ <?= fmt_money($wallet['available_balance']) ?></div>
      </div>
      <div>
        <div style="font-size:11px;color:#a7f3d0;">Held Balance</div>
        <div style="font-size:16px;font-weight:700;color:#fff;">৳ <?= fmt_money($wallet['held_balance']) ?></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-top:12px;">
      <a href="index.php?page=deposit" style="background:#eab308;color:#111827;text-decoration:none;border-radius:8px;padding:9px 4px;text-align:center;font-size:12.5px;font-weight:800;">Deposit</a>
      <a href="index.php?page=withdrawal" style="background:#16a34a;color:#fff;text-decoration:none;border-radius:8px;padding:9px 4px;text-align:center;font-size:12.5px;font-weight:800;">Withdraw</a>
      <a href="index.php?page=daily-bonus" style="background:#0f766e;color:#fff;text-decoration:none;border-radius:8px;padding:9px 4px;text-align:center;font-size:12.5px;font-weight:800;">Daily Bonus</a>
    </div>
  </div>

  <!-- Separate Virtual Gaming-Point Wallet (Strictly Non-Convertible) -->
  <div style="background:#111c17;border:1px solid rgba(56,189,248,0.28);border-radius:12px;padding:12px 14px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
    <div>
      <div style="font-size:10.5px;font-weight:800;color:#7dd3fc;text-transform:uppercase;letter-spacing:0.5px;">Virtual Gaming Points (Separate Wallet)</div>
      <div style="font-size:20px;font-weight:900;color:#e0f2fe;font-variant-numeric:tabular-nums;margin-top:2px;"><?= number_format((float) ($demoWallet['balance'] ?? 0), 2) ?> <span style="font-size:11px;font-weight:700;color:#7dd3fc;">PTS</span></div>
      <div style="font-size:10.5px;color:rgba(255,255,255,0.62);margin-top:2px;">Rounds played: <?= (int) ($demoWallet['total_rounds'] ?? 0) ?> &bull; Non-cashable Free Play / isolated from BDT</div>
    </div>
    <a href="index.php" style="background:rgba(56,189,248,0.16);border:1px solid rgba(56,189,248,0.38);color:#bae6fd;text-decoration:none;border-radius:8px;padding:7px 12px;font-size:11.5px;font-weight:700;white-space:nowrap;">Play 38 Games</a>
  </div>

  <!-- Member Menu List (Zero Admin Links) -->
  <div style="background:#18201c;border:1px solid rgba(255,255,255,0.08);border-radius:12px;overflow:hidden;">
    <?php foreach ($menuItems as $item): ?>
      <a href="<?= e($item['href']) ?>" style="display:flex;align-items:center;justify-content:space-between;padding:13px 14px;color:#f3f4f6;text-decoration:none;border-bottom:1px solid rgba(255,255,255,0.06);font-size:13.5px;font-weight:600;">
        <span style="display:flex;align-items:center;gap:10px;">
          <span style="font-size:17px;width:22px;text-align:center;"><?= $item['icon'] ?></span>
          <?= e($item['label']) ?>
        </span>
        <span style="color:#9ca3af;">&rsaquo;</span>
      </a>
    <?php endforeach; ?>

    <?php if ($tgUrl !== '' && is_safe_url($tgUrl)): ?>
      <a href="<?= e($tgUrl) ?>" target="_blank" rel="noopener" style="display:flex;align-items:center;justify-content:space-between;padding:13px 14px;color:#f3f4f6;text-decoration:none;border-bottom:1px solid rgba(255,255,255,0.06);font-size:13.5px;font-weight:600;">
        <span style="display:flex;align-items:center;gap:10px;"><span style="font-size:17px;width:22px;text-align:center;">&#9992;</span>Telegram Channel</span>
        <span style="color:#9ca3af;">&rsaquo;</span>
      </a>
    <?php endif; ?>

    <form method="post" action="logout.php" style="margin:0;">
      <?= csrf_field('user') ?>
      <button type="submit" style="width:100%;display:flex;align-items:center;justify-content:space-between;padding:13px 14px;background:transparent;border:0;color:#fca5a5;font-size:13.5px;font-weight:700;cursor:pointer;">
        <span style="display:flex;align-items:center;gap:10px;"><span style="font-size:17px;width:22px;text-align:center;">&#128682;</span>Logout</span>
        <span>&rsaquo;</span>
      </button>
    </form>
  </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
