<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = $currentUser ? (int) $currentUser['id'] : null;
$claimMsg = '';
$claimErr = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'jackpot_claim') {
    require_csrf_post('user', false);
    if (!$uid) {
        $claimErr = 'Please sign in to submit a Jackpot reward claim.';
    } else {
        try {
            $rl = rate_limit_check('jackpot_claim', (string) $uid, 10, 60);
            if (!$rl['allowed']) {
                throw new RuntimeException('Too many attempts. Please wait ' . $rl['retry_after'] . ' seconds.');
            }
            rate_limit_hit('jackpot_claim', (string) $uid, 60);
            $created = JackpotService::submitClaim($uid);
            $claimMsg = $created['status'] === 'approved'
                ? 'Jackpot reward of ৳ ' . fmt_money($created['amount']) . ' has been credited to your wallet!'
                : 'Jackpot claim submitted for ৳ ' . fmt_money($created['amount']) . '. Pending Admin verification.';
        } catch (Throwable $e) {
            $claimErr = $e->getMessage();
        }
    }
}

$status = JackpotService::statusForUser($uid);
$cfg = $status['config'];
$poolText = trim((string) ($cfg['prize_pool_display'] ?? ''));
$bannerUrl = trim((string) ($cfg['banner_url'] ?? ''));
$logoUrl = trim((string) ($cfg['logo_url'] ?? JackpotService::DEFAULT_LOGO));
$rulesLines = array_filter(array_map('trim', explode("\n", (string) ($cfg['rules'] ?? ''))), static fn(string $s): bool => $s !== '');
$winners = $status['approved_winners'] ?? [];
$userClaim = $status['user_claim'] ?? null;

$pageTitle = $cfg['title'] . ' — QQKK';
$activePage = 'jackpot';
$showBackBar = true;
$backTitle = $cfg['title'];
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <!-- Hero Card with Preserved JACKPOT Logo -->
  <div style="background:linear-gradient(155deg,#072d1c 0%,#0f3d26 55%,#041a10 100%);border:1px solid rgba(250,204,21,0.45);border-radius:16px;padding:16px 14px;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,0.45);margin-bottom:12px;overflow:hidden;">
    <?php if ($bannerUrl !== '' && is_safe_url($bannerUrl)): ?>
      <div style="margin:-16px -14px 12px -14px;overflow:hidden;border-bottom:1px solid rgba(250,204,21,0.25);">
        <img src="<?= e(asset_url($bannerUrl)) ?>" alt="<?= e($cfg['title']) ?>" style="width:100%;max-height:160px;object-fit:cover;display:block;">
      </div>
    <?php endif; ?>
    <div style="display:flex;justify-content:center;align-items:center;margin-bottom:8px;">
      <img src="<?= e(asset_url($logoUrl)) ?>" alt="<?= e($cfg['title']) ?>" style="max-height:76px;width:auto;max-width:92%;object-fit:contain;display:block;filter:drop-shadow(0 4px 10px rgba(0,0,0,0.5));">
    </div>
    <div style="font-size:11px;font-weight:700;letter-spacing:1.2px;color:#fde047;text-transform:uppercase;">
      <?= e($cfg['title']) ?> · <?= !empty($cfg['enabled']) ? ($status['in_window'] ? 'Campaign Active' : 'Outside Active Period') : 'Disabled' ?>
    </div>
    <div style="font-size:28px;font-weight:900;color:#fff;letter-spacing:0.8px;margin:4px 0 2px;">
      <?= $poolText !== '' ? e($poolText) : '—' ?>
    </div>
    <div style="font-size:11px;color:#bbf7d0;line-height:1.4;">
      <?php if ($poolText !== ''): ?>
        Admin-configured display pool
      <?php else: ?>
        Live Game Provider Jackpot API is not connected
      <?php endif; ?>
    </div>
    <div style="margin-top:8px;display:inline-block;background:rgba(250,204,21,0.12);border:1px solid rgba(250,204,21,0.35);color:#fde68a;border-radius:999px;padding:3px 10px;font-size:10px;font-weight:700;">
      Provider Live Feed: Not Connected · Mode: <?= $cfg['claim_mode'] === 'instant_eligible' ? 'Instant Eligible' : ($cfg['claim_mode'] === 'manual_review' ? 'Manual Admin Review' : 'Display Only') ?>
    </div>
    <?php if ($cfg['description'] !== ''): ?>
      <p style="font-size:12px;color:#d1fae5;margin:10px auto 0;max-width:340px;line-height:1.5;"><?= e($cfg['description']) ?></p>
    <?php endif; ?>
  </div>

  <?php if ($claimMsg !== ''): ?>
    <div style="background:#052e16;border:1px solid #22c55e;color:#bbf7d0;padding:10px 12px;border-radius:10px;font-size:12.5px;font-weight:600;margin-bottom:10px;"><?= e($claimMsg) ?></div>
  <?php endif; ?>
  <?php if ($claimErr !== ''): ?>
    <div style="background:#450a0a;border:1px solid #ef4444;color:#fecaca;padding:10px 12px;border-radius:10px;font-size:12.5px;font-weight:600;margin-bottom:10px;"><?= e($claimErr) ?></div>
  <?php endif; ?>

  <!-- Campaign Stats & Reward Claim -->
  <div style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.14);border-radius:14px;padding:14px;margin-bottom:12px;">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">
      <div style="background:rgba(0,0,0,0.28);border-radius:10px;padding:10px;text-align:center;">
        <div style="font-size:10px;color:#a7f3d0;text-transform:uppercase;">Claimable Reward</div>
        <div style="font-size:18px;font-weight:900;color:#fde047;margin-top:2px;">৳ <?= fmt_money($cfg['reward_amount']) ?></div>
      </div>
      <div style="background:rgba(0,0,0,0.28);border-radius:10px;padding:10px;text-align:center;">
        <div style="font-size:10px;color:#a7f3d0;text-transform:uppercase;">Slots Remaining</div>
        <div style="font-size:18px;font-weight:900;color:#fff;margin-top:2px;">
          <?= $status['slots_left'] === null ? 'Unlimited' : (int) $status['slots_left'] ?>
        </div>
      </div>
    </div>

    <?php if ($cfg['starts_at'] !== '' || $cfg['ends_at'] !== ''): ?>
      <div style="font-size:11.5px;color:#d1fae5;text-align:center;margin-bottom:10px;">
        Period: <?= e($cfg['starts_at'] !== '' ? $cfg['starts_at'] : 'Now') ?> — <?= e($cfg['ends_at'] !== '' ? $cfg['ends_at'] : 'Open') ?>
      </div>
    <?php endif; ?>

    <?php if (!$status['logged_in']): ?>
      <a href="login.php" style="display:block;text-align:center;background:linear-gradient(135deg,#f59e0b,#eab308);color:#14281d;font-weight:900;font-size:14px;padding:12px;border-radius:10px;text-decoration:none;">Sign In to Check Eligibility &amp; Claim</a>
    <?php elseif ($userClaim): ?>
      <div style="background:rgba(0,0,0,0.32);border:1px solid rgba(250,204,21,0.35);border-radius:10px;padding:10px 12px;text-align:center;">
        <div style="font-size:12px;font-weight:800;color:#fde047;">Claim Already Submitted</div>
        <div style="font-size:12px;color:#ecfdf5;margin-top:3px;">
          Status: <strong><?= e(strtoupper((string) $userClaim['status'])) ?></strong> · ৳ <?= fmt_money($userClaim['amount']) ?>
        </div>
        <?php if (!empty($userClaim['admin_note'])): ?>
          <div style="font-size:11px;color:#bbf7d0;margin-top:4px;"><?= e((string) $userClaim['admin_note']) ?></div>
        <?php endif; ?>
      </div>
    <?php elseif ($status['can_claim']): ?>
      <form method="post" onsubmit="var b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.textContent='Submitting...';}">
        <?= csrf_field('user') ?>
        <input type="hidden" name="action" value="jackpot_claim">
        <button type="submit" style="width:100%;border:none;background:linear-gradient(135deg,#f59e0b,#eab308);color:#14281d;font-weight:900;font-size:14px;padding:12px;border-radius:10px;cursor:pointer;">
          Claim ৳ <?= fmt_money($cfg['reward_amount']) ?> Reward
        </button>
      </form>
    <?php else: ?>
      <button type="button" disabled style="width:100%;border:1px solid rgba(255,255,255,0.18);background:rgba(255,255,255,0.08);color:#94a3b8;font-weight:800;font-size:13px;padding:11px;border-radius:10px;cursor:not-allowed;">
        Not Currently Eligible
      </button>
      <div style="font-size:11.5px;color:#fde68a;text-align:center;margin-top:8px;"><?= e($status['block_reason']) ?></div>
    <?php endif; ?>
  </div>

  <!-- Server-Verified Eligibility Checklist -->
  <div style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.14);border-radius:14px;padding:14px;margin-bottom:12px;">
    <h3 style="margin:0 0 10px;font-size:13.5px;color:#fde047;">Eligibility Requirements (Server-Verified)</h3>
    <?php
    $checks = [
        ['label' => 'Campaign Active', 'req' => 'Enabled & in date window', 'ok' => !empty($cfg['enabled']) && $status['in_window'], 'val' => (!empty($cfg['enabled']) && $status['in_window']) ? 'Active' : 'Closed'],
        ['label' => 'Approved Deposits', 'req' => 'Min ৳ ' . fmt_money($cfg['min_deposit']), 'ok' => $status['logged_in'] ? $status['meets_deposit'] : false, 'val' => $status['logged_in'] ? ('৳ ' . fmt_money($status['total_deposit'])) : 'Login'],
        ['label' => 'Verified Betting Total', 'req' => 'Min ৳ ' . fmt_money($cfg['min_bet']), 'ok' => $status['logged_in'] ? $status['meets_bet'] : false, 'val' => $status['logged_in'] ? ('৳ ' . fmt_money($status['total_bet'])) : 'Login'],
        ['label' => 'VIP Level', 'req' => 'Min VIP' . (int) $cfg['min_vip_level'], 'ok' => $status['logged_in'] ? $status['meets_vip'] : false, 'val' => $status['logged_in'] ? ('VIP' . (int) $status['vip_level']) : 'Login'],
        ['label' => 'Account Status', 'req' => 'Active member', 'ok' => $status['account_active'], 'val' => $status['logged_in'] ? ($status['account_active'] ? 'Active' : 'Restricted') : 'Login'],
        ['label' => 'One Claim Per Campaign', 'req' => 'Not claimed yet', 'ok' => $status['logged_in'] ? !$status['already_claimed'] : false, 'val' => $status['logged_in'] ? ($status['already_claimed'] ? 'Claimed' : 'Available') : 'Login'],
    ];
    foreach ($checks as $ck):
    ?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.08);gap:8px;font-size:12px;">
        <div>
          <div style="font-weight:700;color:#fff;"><?= e($ck['label']) ?></div>
          <div style="font-size:10.5px;color:#bbf7d0;"><?= e($ck['req']) ?></div>
        </div>
        <div style="text-align:right;font-weight:800;color:<?= $ck['ok'] ? '#4ade80' : '#fca5a5' ?>;">
          <?= $ck['ok'] ? '&#10003; ' : '&#9675; ' ?><?= e($ck['val']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Rules -->
  <?php if (!empty($rulesLines)): ?>
    <div style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.14);border-radius:14px;padding:14px;margin-bottom:12px;">
      <h3 style="margin:0 0 8px;font-size:13.5px;color:#fde047;">Campaign Rules</h3>
      <ul style="margin:0;padding-left:18px;font-size:12px;color:#d1fae5;line-height:1.55;">
        <?php foreach ($rulesLines as $line): ?>
          <li style="margin-bottom:4px;"><?= e($line) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <!-- Real Admin-Approved Winners Feed (Zero Fake Data) -->
  <div style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.14);border-radius:14px;padding:14px;margin-bottom:12px;">
    <h3 style="margin:0 0 8px;font-size:13.5px;color:#fde047;">Verified Approved Winners</h3>
    <?php if (empty($winners)): ?>
      <div style="font-size:12px;color:#a7f3d0;text-align:center;padding:12px 6px;">No verified jackpot winners yet.</div>
    <?php else: ?>
      <?php foreach ($winners as $wn): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid rgba(255,255,255,0.08);font-size:12px;">
          <div>
            <strong style="color:#fff;"><?= e($wn['mask']) ?></strong>
            <div style="font-size:10.5px;color:#bbf7d0;"><?= e($wn['campaign_title']) ?> · <?= e(substr((string) $wn['approved_at'], 0, 10)) ?></div>
          </div>
          <div style="font-weight:800;color:#fde047;">৳ <?= fmt_money($wn['amount']) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- User's Own Claim History -->
  <?php if ($status['logged_in']): ?>
    <div style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.14);border-radius:14px;padding:14px;">
      <h3 style="margin:0 0 8px;font-size:13.5px;color:#fde047;">My Jackpot Claim History</h3>
      <?php if (empty($status['user_history'])): ?>
        <div style="font-size:12px;color:#a7f3d0;text-align:center;padding:10px 6px;">You have not submitted any Jackpot claims yet.</div>
      <?php else: ?>
        <?php foreach ($status['user_history'] as $h): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid rgba(255,255,255,0.08);font-size:12px;">
            <div>
              <strong style="color:#fff;"><?= e($h['campaign_title']) ?></strong>
              <div style="font-size:10.5px;color:#bbf7d0;"><?= e((string) $h['created_at']) ?></div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:800;color:#fde047;">৳ <?= fmt_money($h['amount']) ?></div>
              <div style="font-size:10px;font-weight:700;color:<?= $h['status'] === 'approved' ? '#4ade80' : ($h['status'] === 'pending' ? '#fbbf24' : '#f87171') ?>;"><?= e(strtoupper((string) $h['status'])) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
