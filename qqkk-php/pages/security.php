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
        $action = (string) ($_POST['form_action'] ?? '');
        $newPwd = (string) ($_POST['new_password'] ?? '');
        $confirmPwd = (string) ($_POST['confirm_password'] ?? '');
        if ($newPwd !== $confirmPwd) {
            throw new InvalidArgumentException('New password and confirmation do not match.');
        }
        if ($action === 'login_pwd') {
            AuthService::changeLoginPassword($uid, (string) ($_POST['current_password'] ?? ''), $newPwd);
            $msg = 'Login password updated successfully.';
        } elseif ($action === 'withdraw_pwd') {
            AuthService::setWithdrawalPassword($uid, $newPwd, (string) ($_POST['current_password'] ?? ''));
            $msg = 'Withdrawal password saved securely.';
        }
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$rawUser = UserService::findById($uid) ?? [];
$hasWithdrawPwd = !empty($rawUser['withdraw_password_hash']);

$pageTitle = 'Set New Password';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <?php if ($msg !== ''): ?><div class="php-form-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="php-form-err"><?= e($err) ?></div><?php endif; ?>

  <div class="php-card-white">
    <h3 style="margin:0 0 4px;font-size:16px;">Withdrawal / Fund Password</h3>
    <p style="margin:0 0 12px;font-size:12.5px;color:#64748b;">Set a fund password to protect withdrawals. <?= $hasWithdrawPwd ? 'Current status: Set.' : 'Current status: Not set.' ?></p>
    <form method="post">
      <?= csrf_field('user') ?>
      <input type="hidden" name="form_action" value="withdraw_pwd">
      <?php if ($hasWithdrawPwd): ?>
        <label class="php-label">Current Withdrawal Password</label>
        <input class="php-input-full" type="password" name="current_password" required placeholder="Current withdrawal password">
      <?php endif; ?>
      <label class="php-label">New Withdrawal Password</label>
      <input class="php-input-full" type="password" name="new_password" required pattern="[A-Za-z0-9]{6,16}" placeholder="6-16 letters or numbers">
      <label class="php-label">Confirm New Password</label>
      <input class="php-input-full" type="password" name="confirm_password" required pattern="[A-Za-z0-9]{6,16}" placeholder="Confirm new password">
      <div style="font-size:11.5px;color:#64748b;margin-top:6px;">* Please enter 6 - 16 characters using only letters or numbers. No special characters allowed.</div>
      <button type="submit" style="width:100%;margin-top:12px;padding:11px;border:0;border-radius:8px;background:#15803d;color:#fff;font-weight:700;cursor:pointer;">Submit</button>
    </form>
  </div>

  <div class="php-card-white">
    <h3 style="margin:0 0 4px;font-size:16px;">Modify Login Password</h3>
    <form method="post">
      <?= csrf_field('user') ?>
      <input type="hidden" name="form_action" value="login_pwd">
      <label class="php-label">Current Login Password</label>
      <input class="php-input-full" type="password" name="current_password" required placeholder="Enter current login password">
      <label class="php-label">New Login Password</label>
      <input class="php-input-full" type="password" name="new_password" required pattern="[A-Za-z0-9]{6,16}" placeholder="6-16 letters or numbers">
      <label class="php-label">Confirm New Password</label>
      <input class="php-input-full" type="password" name="confirm_password" required pattern="[A-Za-z0-9]{6,16}" placeholder="Confirm new password">
      <button type="submit" style="width:100%;margin-top:12px;padding:11px;border:0;border-radius:8px;background:#0f172a;color:#fff;font-weight:700;cursor:pointer;">Update Login Password</button>
    </form>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
