<?php
declare(strict_types=1);

/**
 * Isolated Admin Printable Receipt Viewer
 * Strictly requires QQKK_ADMIN_SESS and deposits/withdrawals RBAC permission.
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$type = strtolower(trim((string) ($_GET['type'] ?? 'deposit')));
$reqPerm = $type === 'withdrawal' ? 'withdrawals' : 'deposits';
$admin = require_admin_page($reqPerm);

$ref = trim((string) ($_GET['ref'] ?? ''));
$receipt = PaymentGatewayService::buildReceipt($type, $ref, null);
$backMod = $type === 'withdrawal' ? 'withdrawals' : 'deposits';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($receipt ? $receipt['receipt_no'] : 'Receipt Not Found') ?> — QQKK Admin</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 24px 14px; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: #0b1410; color: #0f172a; }
    .wrap { max-width: 560px; margin: 0 auto; }
    .sheet { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 18px 40px rgba(0,0,0,0.4); }
    .head { padding: 18px 20px; border-bottom: 1px dashed #cbd5e1; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
    .hero { padding: 18px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: center; }
    .body { padding: 18px 20px; }
    .grid { display: grid; grid-template-columns: 150px 1fr; gap: 9px 12px; font-size: 13px; line-height: 1.45; }
    .lbl { color: #64748b; font-weight: 600; }
    .notice { margin-top: 16px; padding: 10px 12px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; font-size: 11.5px; color: #78350f; line-height: 1.45; }
    .actions { display: flex; gap: 10px; margin-top: 14px; }
    .btn { flex: 1; padding: 11px; border-radius: 9px; border: 0; font-weight: 800; font-size: 13.5px; cursor: pointer; text-align: center; text-decoration: none; }
    .btn-gold { background: #eab308; color: #111827; }
    .btn-dark { background: #1e293b; color: #fff; }
    @media print {
      body { background: #fff; padding: 0; }
      .sheet { box-shadow: none; border: 1px solid #cbd5e1; }
      .actions { display: none !important; }
    }
  </style>
</head>
<body>
<div class="wrap">
  <?php if (!$receipt): ?>
    <div class="sheet" style="padding:28px;text-align:center;">
      <h2 style="margin:0 0 8px;">Receipt Not Found</h2>
      <p style="margin:0 0 18px;color:#475569;">No <?= e($type) ?> record matches reference <code><?= e($ref) ?></code>.</p>
      <a class="btn btn-dark" style="display:inline-block;padding:10px 18px;" href="index.php?mod=<?= e($backMod) ?>">Back to <?= e(ucfirst($backMod)) ?></a>
    </div>
  <?php else:
    $st = $receipt['status'];
    $stBg = $st === 'approved' ? '#dcfce7' : ($st === 'pending' ? '#fef3c7' : '#fee2e2');
    $stColor = $st === 'approved' ? '#166534' : ($st === 'pending' ? '#92400e' : '#991b1b');
    $logo = $receipt['method_logo'] !== '' ? admin_asset_url($receipt['method_logo']) : '';
  ?>
    <div class="sheet" style="border-top:5px solid <?= e($receipt['brand_color']) ?>;">
      <div class="head">
        <div>
          <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;"><?= e($receipt['site_name']) ?> &bull; Owner Admin Copy</div>
          <h1 style="margin:2px 0 0;font-size:19px;font-weight:900;"><?= e($receipt['type_label']) ?></h1>
          <div style="font-size:12px;color:#475569;margin-top:2px;">Receipt #: <strong><?= e($receipt['receipt_no']) ?></strong></div>
        </div>
        <div style="width:86px;height:44px;border:1px solid #e2e8f0;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:4px 6px;">
          <?php if ($logo !== ''): ?>
            <img src="<?= e($logo) ?>" alt="<?= e($receipt['method_name']) ?>" style="max-width:100%;max-height:32px;width:auto;height:auto;object-fit:contain;">
          <?php else: ?>
            <strong style="color:<?= e($receipt['brand_color']) ?>;"><?= e($receipt['method_code']) ?></strong>
          <?php endif; ?>
        </div>
      </div>
      <div class="hero">
        <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Amount (<?= e($receipt['currency']) ?>)</div>
        <div style="font-size:32px;font-weight:900;margin:2px 0 8px;">৳ <?= fmt_money($receipt['amount']) ?></div>
        <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:<?= $stBg ?>;color:<?= $stColor ?>;font-size:11.5px;font-weight:800;text-transform:uppercase;"><?= e($st) ?></span>
        <?php if ($receipt['bonus_amount'] > 0): ?>
          <div style="margin-top:6px;font-size:12px;font-weight:700;color:#15803d;">Method Bonus: +৳ <?= fmt_money($receipt['bonus_amount']) ?></div>
        <?php endif; ?>
      </div>
      <div class="body">
        <div class="grid">
          <span class="lbl">Reference ID</span><strong><?= e($receipt['reference_id']) ?></strong>
          <span class="lbl">Member Account</span><strong><?= e($receipt['account_id']) ?> (User #<?= (int) $receipt['user_id'] ?>)</strong>
          <span class="lbl">Method</span><strong><?= e($receipt['method_name']) ?> (<?= e($receipt['method_code']) ?>)</strong>
          <?php if ($receipt['trx_id'] !== ''): ?><span class="lbl">Unique TrxID</span><code style="font-size:13px;font-weight:700;"><?= e($receipt['trx_id']) ?></code><?php endif; ?>
          <?php if ($receipt['sender_number'] !== ''): ?><span class="lbl">Sender Number</span><span><?= e($receipt['sender_number']) ?></span><?php endif; ?>
          <?php if ($receipt['receiving_number'] !== ''): ?><span class="lbl">Receiving Wallet</span><span><?= e($receipt['receiving_number']) ?></span><?php endif; ?>
          <?php if ($receipt['destination_number'] !== ''): ?><span class="lbl">Destination Wallet</span><span><?= e($receipt['destination_number']) ?></span><?php endif; ?>
          <span class="lbl">Verification Mode</span><span><?= e($receipt['verification_mode']) ?></span>
          <span class="lbl">Submitted At</span><span><?= e($receipt['created_at']) ?></span>
          <?php if ($receipt['reviewed_at'] !== ''): ?><span class="lbl">Reviewed At</span><span><?= e($receipt['reviewed_at']) ?></span><?php endif; ?>
          <?php if ($receipt['admin_note'] !== ''): ?><span class="lbl">Admin Note</span><span><?= e($receipt['admin_note']) ?></span><?php endif; ?>
          <span class="lbl">Viewed By</span><span><?= e($admin['display_name'] ?? $admin['username']) ?> (<?= e($admin['role'] ?? 'admin') ?>)</span>
        </div>
        <div class="notice"><strong>Compliance Separation:</strong> <?= e($receipt['compliance_notice']) ?></div>
      </div>
    </div>
    <div class="actions">
      <button type="button" class="btn btn-gold" onclick="window.print()">Print / Save PDF</button>
      <a class="btn btn-dark" href="index.php?mod=<?= e($backMod) ?>">Back to <?= e(ucfirst($backMod)) ?></a>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
