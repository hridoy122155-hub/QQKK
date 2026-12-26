<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$type = strtolower(trim((string) ($_GET['type'] ?? 'deposit')));
$ref = trim((string) ($_GET['ref'] ?? ''));
$receipt = PaymentGatewayService::buildReceipt($type, $ref, $uid);

$pageTitle = $receipt ? $receipt['receipt_no'] : 'Payment Receipt';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = $type === 'withdrawal' ? 'index.php?page=withdrawal' : 'index.php?page=deposit';
require BASE_PATH . '/includes/header.php';
?>
<style>
  @media print {
    .app-header, .app-bottom-nav, .php-backbar, .rcp-no-print { display: none !important; }
    body, html { background: #fff !important; color: #0f172a !important; }
    .rcp-sheet { box-shadow: none !important; border: 1px solid #cbd5e1 !important; margin: 0 !important; }
  }
</style>
<div style="padding:12px;">
  <?php if (!$receipt): ?>
    <div class="php-card-white">
      <div class="php-empty" style="padding:28px 12px;">
        <strong>Receipt not found</strong>
        This receipt does not exist or does not belong to your account.
      </div>
      <a href="<?= e($backUrl) ?>" style="display:block;text-align:center;background:#0f172a;color:#fff;text-decoration:none;border-radius:9px;padding:10px;font-weight:700;font-size:13px;">Return to History</a>
    </div>
  <?php else:
    $st = $receipt['status'];
    $stBg = $st === 'approved' ? '#dcfce7' : ($st === 'pending' ? '#fef3c7' : '#fee2e2');
    $stColor = $st === 'approved' ? '#166534' : ($st === 'pending' ? '#92400e' : '#991b1b');
  ?>
    <div class="rcp-sheet" style="background:#ffffff;color:#0f172a;border-radius:14px;border:1px solid #e2e8f0;border-top:5px solid <?= e($receipt['brand_color']) ?>;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.22);">
      <div style="padding:16px;border-bottom:1px dashed #cbd5e1;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
          <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;"><?= e($receipt['site_name']) ?></div>
          <h2 style="margin:2px 0 0;font-size:17px;font-weight:900;color:#0f172a;"><?= e($receipt['type_label']) ?></h2>
          <div style="font-size:11.5px;color:#475569;margin-top:2px;font-variant-numeric:tabular-nums;">Receipt #: <strong><?= e($receipt['receipt_no']) ?></strong></div>
        </div>
        <div style="width:76px;height:42px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:4px 6px;flex-shrink:0;">
          <?php if ($receipt['method_logo'] !== ''): ?>
            <img src="<?= e(asset_url($receipt['method_logo'])) ?>" alt="<?= e($receipt['method_name']) ?>" style="max-width:100%;max-height:30px;width:auto;height:auto;object-fit:contain;">
          <?php else: ?>
            <span style="font-size:12px;font-weight:800;color:<?= e($receipt['brand_color']) ?>;"><?= e($receipt['method_code']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <div style="padding:16px;text-align:center;background:#f8fafc;border-bottom:1px solid #e2e8f0;">
        <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Amount (<?= e($receipt['currency']) ?>)</div>
        <div style="font-size:30px;font-weight:900;color:#0f172a;font-variant-numeric:tabular-nums;margin:2px 0 8px;">৳ <?= fmt_money($receipt['amount']) ?></div>
        <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:<?= $stBg ?>;color:<?= $stColor ?>;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:0.4px;"><?= e($st) ?></span>
        <?php if ($receipt['bonus_amount'] > 0): ?>
          <div style="margin-top:6px;font-size:12px;font-weight:700;color:#15803d;">Method Bonus: +৳ <?= fmt_money($receipt['bonus_amount']) ?></div>
        <?php endif; ?>
      </div>

      <div style="padding:14px 16px;font-size:12.5px;">
        <div style="display:grid;grid-template-columns:130px 1fr;gap:8px 10px;line-height:1.4;">
          <span style="color:#64748b;font-weight:600;">Reference ID</span>
          <strong style="font-variant-numeric:tabular-nums;word-break:break-all;"><?= e($receipt['reference_id']) ?></strong>

          <span style="color:#64748b;font-weight:600;">Account ID</span>
          <strong><?= e($receipt['account_id']) ?></strong>

          <span style="color:#64748b;font-weight:600;">Payment Method</span>
          <strong><?= e($receipt['method_name']) ?> (<?= e($receipt['method_code']) ?>)</strong>

          <?php if ($receipt['trx_id'] !== ''): ?>
            <span style="color:#64748b;font-weight:600;">Transaction ID</span>
            <strong style="font-family:monospace;font-size:13px;word-break:break-all;"><?= e($receipt['trx_id']) ?></strong>
          <?php endif; ?>

          <?php if ($receipt['sender_number'] !== ''): ?>
            <span style="color:#64748b;font-weight:600;">Sender Number</span>
            <span style="font-variant-numeric:tabular-nums;"><?= e($receipt['sender_number']) ?></span>
          <?php endif; ?>

          <?php if ($receipt['receiving_number'] !== ''): ?>
            <span style="color:#64748b;font-weight:600;">Receiving Number</span>
            <span style="font-variant-numeric:tabular-nums;"><?= e($receipt['receiving_number']) ?></span>
          <?php endif; ?>

          <?php if ($receipt['destination_number'] !== ''): ?>
            <span style="color:#64748b;font-weight:600;">Destination Number</span>
            <span style="font-variant-numeric:tabular-nums;"><?= e($receipt['destination_number']) ?></span>
          <?php endif; ?>

          <span style="color:#64748b;font-weight:600;">Verification</span>
          <span><?= e($receipt['verification_mode']) ?></span>

          <span style="color:#64748b;font-weight:600;">Submitted At</span>
          <span style="font-variant-numeric:tabular-nums;"><?= e($receipt['created_at']) ?></span>

          <?php if ($receipt['reviewed_at'] !== ''): ?>
            <span style="color:#64748b;font-weight:600;">Reviewed At</span>
            <span style="font-variant-numeric:tabular-nums;"><?= e($receipt['reviewed_at']) ?></span>
          <?php endif; ?>

          <?php if ($receipt['admin_note'] !== ''): ?>
            <span style="color:#64748b;font-weight:600;">Review Note</span>
            <span><?= e($receipt['admin_note']) ?></span>
          <?php endif; ?>
        </div>

        <div style="margin-top:14px;padding:10px 12px;background:#fffbeb;border:1px solid #fde68a;border-radius:9px;font-size:11px;color:#78350f;line-height:1.45;">
          <strong>Important Notice:</strong> <?= e($receipt['compliance_notice']) ?>
        </div>
      </div>
    </div>

    <div class="rcp-no-print" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px;">
      <button type="button" onclick="window.print()" style="background:#eab308;color:#111827;border:0;border-radius:10px;padding:11px;font-size:13.5px;font-weight:800;cursor:pointer;">Print / Save PDF</button>
      <a href="<?= e($backUrl) ?>" style="display:flex;align-items:center;justify-content:center;background:#1e293b;color:#fff;text-decoration:none;border-radius:10px;padding:11px;font-size:13.5px;font-weight:700;">Back</a>
    </div>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
