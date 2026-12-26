<?php
declare(strict_types=1);

/**
 * QQKK User Panel Footer & Bottom Navigation Bar
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$activePage = $activePage ?? 'home';
$navItems = [
    ['key' => 'home', 'label' => 'Home', 'href' => 'index.php', 'icon' => '&#127968;'],
    ['key' => 'search', 'label' => 'Search', 'href' => 'index.php?page=search', 'icon' => '&#128269;'],
    ['key' => 'rewards', 'label' => 'Promotion', 'href' => 'index.php?page=rewards', 'icon' => '&#127873;'],
    ['key' => 'referral', 'label' => 'Invite', 'href' => 'index.php?page=referral', 'icon' => '&#129309;'],
    ['key' => 'deposit', 'label' => 'Deposit', 'href' => 'index.php?page=deposit', 'icon' => '&#128179;'],
    ['key' => 'member-center', 'label' => 'Account', 'href' => 'index.php?page=member-center', 'icon' => '&#128100;'],
];
?>
</main>

<nav style="position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;max-width:480px;height:62px;background:#092a1a;border-top:1px solid rgba(255,255,255,0.12);display:grid;grid-template-columns:repeat(6,1fr);z-index:45;box-shadow:0 -4px 14px rgba(0,0,0,0.28);">
  <?php foreach ($navItems as $item): $isActive = $activePage === $item['key']; ?>
    <a href="<?= e($item['href']) ?>" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;text-decoration:none;color:<?= $isActive ? '#fde047' : 'rgba(255,255,255,0.72)' ?>;font-size:10px;font-weight:<?= $isActive ? '700' : '500' ?>;">
      <span style="font-size:17px;line-height:1;"><?= $item['icon'] ?></span>
      <span><?= e($item['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<div id="qqkk-toast" style="display:none;position:fixed;top:64px;left:50%;transform:translateX(-50%);max-width:420px;width:90%;background:#0f172a;color:#fff;padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;text-align:center;z-index:90;box-shadow:0 8px 24px rgba(0,0,0,0.35);"></div>

<div id="qqkk-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.68);z-index:95;align-items:center;justify-content:center;padding:18px;">
  <div style="background:#fff;color:#111827;width:100%;max-width:380px;border-radius:14px;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,0.45);">
    <div style="background:#0b2c1d;color:#fff;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;">
      <strong id="qqkk-modal-title" style="font-size:14.5px;">Notice</strong>
      <button type="button" onclick="QQKK.closeModal()" style="border:0;background:transparent;color:#fff;font-size:20px;cursor:pointer;">&times;</button>
    </div>
    <div id="qqkk-modal-body" style="padding:16px;font-size:13px;line-height:1.55;"></div>
    <div style="padding:0 16px 14px;text-align:right;">
      <button type="button" onclick="QQKK.closeModal()" style="background:#15803d;color:#fff;border:0;border-radius:8px;padding:8px 18px;font-weight:700;cursor:pointer;">OK</button>
    </div>
  </div>
</div>

</div>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
