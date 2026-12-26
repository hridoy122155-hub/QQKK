<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$methods = array_values(array_filter(
    SettingsService::paymentMethods(),
    static fn(array $m): bool => !empty($m['is_enabled']) && ($m['type'] ?? 'both') !== 'withdrawal'
));
$allMethodsByCode = [];
foreach (SettingsService::paymentMethods() as $pm) {
    $allMethodsByCode[strtoupper((string) ($pm['code'] ?? ''))] = $pm;
}
$selectedCode = strtoupper((string) ($_GET['method'] ?? ($methods[0]['code'] ?? '')));
$activeMethod = null;
foreach ($methods as $m) {
    if (strtoupper((string) $m['code']) === $selectedCode) {
        $activeMethod = $m;
        break;
    }
}
if (!$activeMethod && !empty($methods)) {
    $activeMethod = $methods[0];
    $selectedCode = strtoupper((string) $activeMethod['code']);
}

$msg = '';
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        $dep = DepositService::createRequest(
            $uid,
            (string) ($_POST['method_code'] ?? ''),
            (float) ($_POST['amount'] ?? 0),
            (string) ($_POST['trx_id'] ?? ''),
            (string) ($_POST['sender_number'] ?? ''),
            (string) ($_POST['idempotency_key'] ?? '')
        );
        $msg = 'Deposit request submitted! Ref: ' . $dep['deposit_ref'] . '. Status: Pending Admin Verification (balance updates after approval).';
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$history = DepositService::forUser($uid);
$pageTitle = 'Deposit';
$activePage = 'deposit';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <?php if ($msg !== ''): ?><div class="php-form-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="php-form-err"><?= e($err) ?></div><?php endif; ?>

  <div class="php-card-white">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
      <strong style="font-size:14.5px;color:#0f172a;">Select Payment Method</strong>
      <span style="font-size:10.5px;font-weight:700;color:#92400e;background:#fef3c7;border:1px solid #fde68a;padding:2px 8px;border-radius:6px;">Manual Admin Verification</span>
    </div>

    <?php if (empty($methods)): ?>
      <div class="php-empty" style="padding:20px 10px;">
        <strong>No deposit methods are currently active.</strong>
        Please check back later or contact Customer Service.
      </div>
    <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:14px;">
        <?php foreach ($methods as $m):
          $code = strtoupper((string) $m['code']);
          $isSel = $code === $selectedCode;
          $brandColor = (string) ($m['brand_color'] ?? SettingsService::defaultPaymentBrandColor($code));
          $logoUrl = trim((string) ($m['logo_url'] ?? ''));
          if ($logoUrl === '' || !is_safe_url($logoUrl)) {
              $logoUrl = SettingsService::defaultPaymentLogo($code);
          }
          $hasRecv = trim((string) ($m['receiving_number'] ?? '')) !== '';
          $bonusPct = (float) ($m['bonus_percent'] ?? 0);
        ?>
          <a href="index.php?page=deposit&method=<?= e($code) ?>"
             style="display:flex;flex-direction:column;align-items:center;justify-content:space-between;gap:5px;text-align:center;text-decoration:none;padding:9px 6px 8px;border-radius:12px;border:2px solid <?= $isSel ? e($brandColor) : '#e2e8f0' ?>;background:<?= $isSel ? '#ffffff' : '#f8fafc' ?>;box-shadow:<?= $isSel ? '0 4px 12px rgba(15,23,42,0.08)' : 'none' ?>;transition:border-color 0.15s ease;">
            <div style="width:100%;height:38px;background:#ffffff;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:3px 5px;border:1px solid #f1f5f9;">
              <?php if ($logoUrl !== ''): ?>
                <img src="<?= e(asset_url($logoUrl)) ?>" alt="<?= e($m['name']) ?> logo" style="max-width:100%;max-height:30px;width:auto;height:auto;object-fit:contain;display:block;">
              <?php else: ?>
                <span style="font-size:12px;font-weight:800;color:<?= e($brandColor) ?>;"><?= e($m['name']) ?></span>
              <?php endif; ?>
            </div>
            <div style="font-size:12px;font-weight:800;color:#0f172a;line-height:1.15;"><?= e($m['name']) ?></div>
            <?php if ($bonusPct > 0): ?>
              <span style="font-size:9.5px;font-weight:800;color:#dc2626;line-height:1.1;">+<?= e(rtrim(rtrim(number_format($bonusPct, 1, '.', ''), '0'), '.')) ?>% Bonus</span>
            <?php elseif ($hasRecv): ?>
              <span style="font-size:9.5px;font-weight:700;color:#15803d;display:inline-flex;align-items:center;gap:3px;line-height:1.1;"><span style="width:5px;height:5px;border-radius:50%;background:#16a34a;display:inline-block;"></span>Active</span>
            <?php else: ?>
              <span style="font-size:9.5px;font-weight:700;color:#64748b;line-height:1.1;">Pending Setup</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($activeMethod):
        $recv = trim((string) ($activeMethod['receiving_number'] ?? ''));
        $brandColor = (string) ($activeMethod['brand_color'] ?? SettingsService::defaultPaymentBrandColor($selectedCode));
        $activeLogo = trim((string) ($activeMethod['logo_url'] ?? ''));
        if ($activeLogo === '' || !is_safe_url($activeLogo)) {
            $activeLogo = SettingsService::defaultPaymentLogo($selectedCode);
        }
        $instEn = trim((string) ($activeMethod['instructions_en'] ?? ''));
        $instBn = trim((string) ($activeMethod['instructions_bn'] ?? ''));
        $minAmt = (float) ($activeMethod['min_amount'] ?? 100);
        $maxAmt = (float) ($activeMethod['max_amount'] ?? 25000);
        $bonusPct = (float) ($activeMethod['bonus_percent'] ?? 0);
      ?>
        <div style="background:#ffffff;border:1px solid #cbd5e1;border-top:4px solid <?= e($brandColor) ?>;border-radius:12px;padding:12px;margin-bottom:14px;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
              <div style="width:68px;height:40px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:4px 6px;flex-shrink:0;">
                <?php if ($activeLogo !== ''): ?>
                  <img src="<?= e(asset_url($activeLogo)) ?>" alt="<?= e($activeMethod['name']) ?> official logo" style="max-width:100%;max-height:30px;width:auto;height:auto;object-fit:contain;display:block;">
                <?php else: ?>
                  <span style="font-size:11px;font-weight:800;color:<?= e($brandColor) ?>;"><?= e($activeMethod['name']) ?></span>
                <?php endif; ?>
              </div>
              <div style="min-width:0;">
                <div style="font-size:14px;font-weight:800;color:#0f172a;"><?= e($activeMethod['name']) ?> Deposit</div>
                <div style="font-size:11px;color:#475569;">
                  Limit: ৳ <?= fmt_money($minAmt) ?> – ৳ <?= fmt_money($maxAmt) ?>
                  <?php if ($bonusPct > 0): ?>
                    &bull; <strong style="color:#dc2626;">+<?= e(rtrim(rtrim(number_format($bonusPct, 1, '.', ''), '0'), '.')) ?>% Bonus</strong>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <span class="php-badge <?= $recv !== '' ? 'approved' : 'pending' ?>" style="white-space:nowrap;flex-shrink:0;">
              <?= $recv !== '' ? 'Active' : 'Setup Needed' ?>
            </span>
          </div>

          <div style="margin-top:10px;">
            <div style="font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:4px;">Official <?= e($activeMethod['name']) ?> Payment Number</div>
            <?php if ($recv !== ''): ?>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;background:#f8fafc;padding:9px 11px;border:1px solid #cbd5e1;border-radius:9px;">
                <strong style="font-size:18px;letter-spacing:0.6px;color:#065f46;font-variant-numeric:tabular-nums;word-break:break-all;" id="dep-recv-num"><?= e($recv) ?></strong>
                <button type="button" data-copy="<?= e($recv) ?>" style="background:<?= e($brandColor) ?>;color:#fff;border:0;border-radius:7px;padding:7px 12px;font-size:12px;font-weight:700;cursor:pointer;flex-shrink:0;">Copy Number</button>
              </div>
            <?php else: ?>
              <div class="php-form-err" style="margin-top:4px;margin-bottom:0;">
                Admin has not configured a receiving number for <?= e($activeMethod['name']) ?> yet. Deposits for this method are paused until configured.
              </div>
            <?php endif; ?>
          </div>

          <?php if ($instEn !== '' || $instBn !== ''): ?>
            <div style="background:#f8fafc;border-radius:8px;padding:9px 10px;margin-top:10px;font-size:11.5px;color:#334155;line-height:1.5;">
              <strong style="color:#0f172a;display:block;margin-bottom:2px;">Send Money / Payment Instructions</strong>
              <?php if ($instBn !== ''): ?><div style="margin-bottom:3px;"><?= e($instBn) ?></div><?php endif; ?>
              <?php if ($instEn !== ''): ?><div style="color:#475569;"><?= e($instEn) ?></div><?php endif; ?>
            </div>
          <?php endif; ?>

          <div style="font-size:11px;color:#64748b;margin-top:8px;line-height:1.4;">
            Gateway Mode: <strong>Manual Admin Verification</strong> (Automated Merchant API is not connected). Your request stays <strong>Pending</strong> until Admin verifies your TrxID.
          </div>
          <div style="margin-top:8px;padding:8px 10px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;font-size:10.5px;color:#78350f;line-height:1.4;">
            <strong>Balance Separation Notice:</strong> Real-money betting, gambling-funded deposits, and gambling cashouts are disabled. Games operate strictly with non-cashable <strong>Virtual Points (Free Play)</strong>, which cannot be converted to cash or withdrawn.
          </div>
        </div>

        <form method="post" data-lock-submit>
          <?= csrf_field('user') ?>
          <input type="hidden" name="method_code" value="<?= e($selectedCode) ?>">
          <input type="hidden" name="idempotency_key" value="<?= e('DEP-' . bin2hex(random_bytes(8))) ?>">

          <label class="php-label">Amount (BDT)</label>
          <input class="php-input-full" type="number" step="0.01" min="<?= e((string) $minAmt) ?>" max="<?= e((string) $maxAmt) ?>" name="amount" required placeholder="Enter exact cashout/send amount (৳ <?= fmt_money($minAmt) ?> - <?= fmt_money($maxAmt) ?>)">
          <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
            <?php foreach ([100, 300, 500, 1000, 2000, 5000] as $q):
              if ($q < $minAmt || $q > $maxAmt) continue;
            ?>
              <button type="button" onclick="document.querySelector('input[name=amount]').value='<?= $q ?>'" style="border:1px solid #cbd5e1;background:#f8fafc;color:#0f172a;border-radius:7px;padding:5px 10px;font-size:11.5px;font-weight:700;cursor:pointer;">৳<?= number_format($q) ?></button>
            <?php endforeach; ?>
          </div>

          <label class="php-label">Sender <?= e($activeMethod['name']) ?> Number (Optional)</label>
          <input class="php-input-full" type="tel" name="sender_number" maxlength="20" placeholder="01XXXXXXXXX">

          <label class="php-label">Transaction ID (TrxID) *</label>
          <input class="php-input-full" type="text" name="trx_id" required minlength="6" maxlength="32" autocomplete="off" placeholder="Enter exact TrxID from receipt">

          <button type="submit" <?= $recv === '' ? 'disabled' : '' ?> style="width:100%;margin-top:14px;padding:12px;border:0;border-radius:10px;background:<?= $recv === '' ? '#94a3b8' : '#15803d' ?>;color:#fff;font-size:14.5px;font-weight:800;cursor:<?= $recv === '' ? 'not-allowed' : 'pointer' ?>;">
            Submit Deposit Request
          </button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;color:#0f172a;">My Deposit History</strong>
    <?php if (empty($history)): ?>
      <div class="php-empty"><strong>No records found.</strong>No deposits submitted yet.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Method / TrxID</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($history as $d):
            $hCode = strtoupper((string) ($d['method_code'] ?? ''));
            $hLogo = $allMethodsByCode[$hCode]['logo_url'] ?? SettingsService::defaultPaymentLogo($hCode);
            if ($hLogo !== '' && !is_safe_url($hLogo)) $hLogo = '';
          ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:7px;">
                  <?php if ($hLogo !== ''): ?>
                    <span style="width:36px;height:22px;background:#fff;border:1px solid #e2e8f0;border-radius:4px;display:inline-flex;align-items:center;justify-content:center;padding:2px;flex-shrink:0;">
                      <img src="<?= e(asset_url($hLogo)) ?>" alt="<?= e($hCode) ?>" style="max-width:100%;max-height:18px;width:auto;height:auto;object-fit:contain;">
                    </span>
                  <?php endif; ?>
                  <div>
                    <strong><?= e($hCode) ?></strong> &bull; <?= e($d['trx_id']) ?><br>
                    <span style="color:#64748b;font-size:10.5px;"><?= e($d['deposit_ref']) ?> &bull; <?= e($d['created_at']) ?></span>
                  </div>
                </div>
              </td>
              <td style="font-weight:700;font-variant-numeric:tabular-nums;">৳ <?= fmt_money($d['amount']) ?></td>
              <td>
                <span class="php-badge <?= e($d['status']) ?>"><?= e($d['status']) ?></span><br>
                <a href="index.php?page=receipt&type=deposit&ref=<?= rawurlencode((string) $d['deposit_ref']) ?>" style="display:inline-block;margin-top:4px;font-size:10.5px;font-weight:700;color:#0f766e;text-decoration:none;">Receipt &rsaquo;</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
