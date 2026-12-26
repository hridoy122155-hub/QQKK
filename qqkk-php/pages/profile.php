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
        $action = (string) ($_POST['form_action'] ?? 'profile');
        if ($action === 'bind_wallet') {
            UserService::bindWalletNumber($uid, (string) ($_POST['wallet_method'] ?? ''), (string) ($_POST['wallet_number'] ?? ''));
            $msg = 'Withdrawal wallet number updated.';
        } else {
            UserService::updateProfile($uid, $_POST);
            $msg = 'Profile details saved.';
        }
        $currentUser = AuthService::currentUser();
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$profile = UserService::getProfile($uid);
$pageTitle = 'My Account & Profile';
$activePage = 'member-center';
$showBackBar = true;
$backUrl = 'index.php?page=member-center';
require BASE_PATH . '/includes/header.php';
?>
<div style="padding:12px;">
  <?php if ($msg !== ''): ?><div class="php-form-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="php-form-err"><?= e($err) ?></div><?php endif; ?>

  <div class="php-card-white">
    <h3 style="margin:0 0 8px;font-size:15px;">Personal Information</h3>
    <div style="font-size:12px;color:#64748b;margin-bottom:8px;">Account ID: <strong><?= e($currentUser['account_id']) ?></strong> &bull; Username: <strong><?= e($currentUser['username']) ?></strong></div>
    <form method="post">
      <?= csrf_field('user') ?>
      <input type="hidden" name="form_action" value="profile">
      <label class="php-label">Withdrawal / Real Name</label>
      <input class="php-input-full" type="text" name="withdraw_name" value="<?= e($profile['withdraw_name']) ?>" placeholder="Full name matching wallet">

      <label class="php-label">Email Address</label>
      <input class="php-input-full" type="email" name="email" value="<?= e($currentUser['email']) ?>" placeholder="you@example.com">

      <label class="php-label">Mobile Number</label>
      <input class="php-input-full" type="tel" name="phone" value="<?= e($currentUser['phone']) ?>" placeholder="01XXXXXXXXX">

      <label class="php-label">Date of Birth</label>
      <input class="php-input-full" type="date" name="birthday" value="<?= e($profile['birthday']) ?>">

      <label class="php-label">NID / Reference ID (Optional)</label>
      <input class="php-input-full" type="text" name="id_number" value="<?= e($profile['id_number']) ?>" placeholder="Optional ID number">

      <button type="submit" style="width:100%;margin-top:14px;padding:11px;border:0;border-radius:8px;background:#15803d;color:#fff;font-weight:700;cursor:pointer;">Save Profile</button>
    </form>
  </div>

  <div class="php-card-white">
    <h3 style="margin:0 0 8px;font-size:15px;">Bind Withdrawal Wallets</h3>
    <div style="font-size:12px;color:#475569;margin-bottom:10px;line-height:1.6;">
      <div><strong>NAGAD:</strong> <?= $profile['nagad_number'] !== '' ? e($profile['nagad_number']) : 'Not bound' ?></div>
      <div><strong>bKash:</strong> <?= $profile['bkash_number'] !== '' ? e($profile['bkash_number']) : 'Not bound' ?></div>
      <div><strong>Rocket:</strong> <?= $profile['rocket_number'] !== '' ? e($profile['rocket_number']) : 'Not bound' ?></div>
    </div>
    <form method="post">
      <?= csrf_field('user') ?>
      <input type="hidden" name="form_action" value="bind_wallet">
      <label class="php-label">Provider</label>
      <select class="php-input-full" name="wallet_method">
        <option value="NAGAD">NAGAD</option>
        <option value="BKASH">bKash</option>
        <option value="ROCKET">Rocket</option>
      </select>
      <label class="php-label">Account Number (10-14 digits)</label>
      <input class="php-input-full" type="tel" name="wallet_number" required placeholder="01XXXXXXXXX">
      <button type="submit" style="width:100%;margin-top:12px;padding:10px;border:0;border-radius:8px;background:#0f172a;color:#fff;font-weight:700;cursor:pointer;">Bind Wallet Number</button>
    </form>
  </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
