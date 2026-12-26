<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$uid = (int) $currentUser['id'];
$msg = '';
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('user');
    try {
        if (($_POST['form_action'] ?? '') === 'cancel') {
            WithdrawalService::cancelByUser($uid, (int) ($_POST['withdrawal_id'] ?? 0));
            $msg = 'Pending withdrawal cancelled and reserved funds returned to your wallet.';
        } else {
            $wd = WithdrawalService::createRequest(
                $uid,
                (string) ($_POST['method_code'] ?? ''),
                (string) ($_POST['destination_number'] ?? ''),
                (float) ($_POST['amount'] ?? 0),
                (string) ($_POST['withdraw_password'] ?? ''),
                (string) ($_POST['idempotency_key'] ?? '')
            );
            $msg = 'Withdrawal submitted (' . $wd['withdrawal_ref'] . '). Funds are reserved until processed by Admin.';
        }
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$wallet = WalletService::getForUser($uid);
$profile = UserService::getProfile($uid);
$rawUser = UserService::findById($uid) ?? [];
$hasWithdrawPwd = !empty($rawUser['withdraw_password_hash']);
$history = WithdrawalService::forUser($uid);
$methods = array_values(array_filter(SettingsService::paymentMethods(), static fn(array $m): bool => !empty($m['is_enabled']) && ($m['type'] ?? 'both') !== 'deposit'));

$pageTitle = 'Withdrawal';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=wallet';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <?php if ($msg !== ''): ?><div class="php-form-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="php-form-err"><?= e($err) ?></div><?php endif; ?>

  <div class="php-card-white" style="background:linear-gradient(135deg,#0f4c2e,#072c1a);color:#fff;">
    <div style="display:flex;justify-content:space-between;font-size:12px;">
      <span>Available: <strong style="color:#fde047;font-size:16px;">৳ <?= fmt_money($wallet['available_balance']) ?></strong></span>
      <span>Held: <strong>৳ <?= fmt_money($wallet['held_balance']) ?></strong></span>
    </div>
    <div style="font-size:10.5px;color:rgba(255,255,255,0.75);margin-top:6px;">
      Non-cashable Virtual Points (Free Play) cannot be converted to BDT or withdrawn. Gambling cashouts remain disabled.
    </div>
  </div>

  <?php if (!$hasWithdrawPwd): ?>
    <div class="php-card-white">
      <div class="php-form-err">You must set a Withdrawal Password before requesting withdrawals.</div>
      <a href="index.php?page=security" style="display:block;text-align:center;background:#15803d;color:#fff;text-decoration:none;border-radius:8px;padding:10px;font-weight:700;">Set Withdrawal Password</a>
    </div>
  <?php else: ?>
    <div class="php-card-white">
      <form method="post" data-lock-submit>
        <?= csrf_field('user') ?>
        <input type="hidden" name="idempotency_key" value="<?= e('WD-' . bin2hex(random_bytes(8))) ?>">

        <label class="php-label">Method</label>
        <select class="php-input-full" name="method_code" id="wd-method-sel">
          <?php foreach ($methods as $m):
            $mc = strtoupper((string) $m['code']);
            $bound = $mc === 'BKASH' ? ($profile['bkash_number'] ?? '') : ($mc === 'ROCKET' ? ($profile['rocket_number'] ?? '') : ($profile['nagad_number'] ?? ''));
          ?>
            <option value="<?= e($mc) ?>" data-bound="<?= e($bound) ?>"><?= e($m['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <label class="php-label">Destination Wallet Number</label>
        <input class="php-input-full" id="wd-dest-input" type="tel" name="destination_number" required placeholder="01XXXXXXXXX" value="<?= e($profile['nagad_number'] ?: ($profile['bkash_number'] ?: $profile['rocket_number'])) ?>">

        <label class="php-label">Amount (Min ৳ <?= fmt_money($settings['min_withdraw'] ?? 100) ?> – Max ৳ <?= fmt_money($settings['max_withdraw'] ?? 25000) ?>)</label>
        <input class="php-input-full" type="number" step="0.01" min="<?= e((string) ($settings['min_withdraw'] ?? 100)) ?>" max="<?= e((string) ($settings['max_withdraw'] ?? 25000)) ?>" name="amount" required placeholder="Enter amount">

        <label class="php-label">Withdrawal Password</label>
        <input class="php-input-full" type="password" name="withdraw_password" required placeholder="Enter withdrawal password">

        <button type="submit" style="width:100%;margin-top:14px;padding:12px;border:0;border-radius:10px;background:#15803d;color:#fff;font-size:14.5px;font-weight:800;cursor:pointer;">Submit Withdrawal Request</button>
      </form>
    </div>
  <?php endif; ?>

  <div class="php-card-white">
    <strong style="font-size:14px;display:block;margin-bottom:8px;">Withdrawal History</strong>
    <?php if (empty($history)): ?>
      <div class="php-empty"><strong>No records found.</strong>No withdrawal requests yet.</div>
    <?php else: ?>
      <table class="php-table">
        <thead><tr><th>Ref / Account</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($history as $w): ?>
            <tr>
              <td><strong><?= e($w['method_code']) ?></strong> &bull; <?= e($w['destination_number']) ?><br><span style="color:#64748b;font-size:11px;"><?= e($w['withdrawal_ref']) ?> &bull; <?= e($w['created_at']) ?></span></td>
              <td style="font-weight:700;">৳ <?= fmt_money($w['amount']) ?></td>
              <td>
                <span class="php-badge <?= e($w['status']) ?>"><?= e($w['status']) ?></span><br>
                <a href="index.php?page=receipt&type=withdrawal&ref=<?= rawurlencode((string) $w['withdrawal_ref']) ?>" style="display:inline-block;margin-top:4px;font-size:10.5px;font-weight:700;color:#0f766e;text-decoration:none;">Receipt &rsaquo;</a>
                <?php if ($w['status'] === 'pending'): ?>
                  <form method="post" style="margin-top:4px;">
                    <?= csrf_field('user') ?>
                    <input type="hidden" name="form_action" value="cancel">
                    <input type="hidden" name="withdrawal_id" value="<?= (int) $w['id'] ?>">
                    <button type="submit" style="background:#fee2e2;color:#991b1b;border:0;border-radius:4px;padding:2px 6px;font-size:10px;font-weight:700;cursor:pointer;">Cancel</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
