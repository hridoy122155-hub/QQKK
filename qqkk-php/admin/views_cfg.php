<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

if ($mod === 'payment-methods'):
  $methods = SettingsService::paymentMethods();
?>
  <div class="adm-card">
    <div class="adm-card-head">
      <div>
        <h3>Payment Methods (bKash, Nagad &amp; Rocket)</h3>
        <div class="adm-card-sub">Manage official logos, receiving numbers, display order, deposit limits, instructions, and visibility. Automated Gateway APIs are not connected — deposits use Manual Admin Verification.</div>
      </div>
    </div>
    <?php foreach ($methods as $m):
      $pCode = strtoupper((string) ($m['code'] ?? ''));
      $pLogo = trim((string) ($m['logo_url'] ?? ''));
      if ($pLogo === '' || !is_safe_url($pLogo)) {
          $pLogo = SettingsService::defaultPaymentLogo($pCode);
      }
      $defaultLogo = SettingsService::defaultPaymentLogo($pCode);
      $isDefaultLogo = $pLogo === $defaultLogo;
      $brandColor = (string) ($m['brand_color'] ?? SettingsService::defaultPaymentBrandColor($pCode));
    ?>
      <form method="post" enctype="multipart/form-data" class="adm-row-divider">
        <?= csrf_field('admin') ?>
        <input type="hidden" name="action" value="payment_method_save">
        <input type="hidden" name="code" value="<?= e($pCode) ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
          <div style="display:flex;align-items:center;gap:12px;">
            <div style="width:92px;height:46px;background:#ffffff;border:1px solid #e2e8f0;border-left:4px solid <?= e($brandColor) ?>;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:4px 8px;flex-shrink:0;">
              <?php if ($pLogo !== ''): ?>
                <img src="<?= e(admin_asset_url($pLogo)) ?>" alt="<?= e($m['name']) ?>" style="max-width:100%;max-height:34px;width:auto;height:auto;object-fit:contain;display:block;">
              <?php else: ?>
                <span style="font-size:12px;font-weight:800;color:<?= e($brandColor) ?>;"><?= e($m['name']) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <strong style="font-size:15px;display:block;"><?= e($m['name']) ?> (<?= e($pCode) ?>)</strong>
              <span class="adm-state <?= !empty($m['is_enabled']) ? 'ok' : 'muted' ?>"><?= !empty($m['is_enabled']) ? 'Enabled on User Deposit Page' : 'Hidden / Disabled' ?></span>
              <span class="adm-meta-line" style="display:inline-block;margin-left:8px;">Logo: <?= $isDefaultLogo ? 'Official Default' : 'Custom' ?></span>
            </div>
          </div>
          <span class="adm-state warn">Manual Verification (API: <?= e($m['gateway_status']) ?>)</span>
        </div>

        <div class="adm-grid-2">
          <div class="adm-field">
            <label class="adm-label">Receiving Wallet Number</label>
            <input class="adm-input tabular" type="text" name="receiving_number" value="<?= e($m['receiving_number']) ?>" placeholder="01XXXXXXXXX">
          </div>
          <div class="adm-field">
            <label class="adm-label">Display Order (1 = First)</label>
            <input class="adm-input tabular" type="number" min="1" max="99" name="sort_order" value="<?= e((string) ($m['sort_order'] ?? 1)) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Min Amount (BDT)</label>
            <input class="adm-input tabular" type="number" step="0.01" min="1" name="min_amount" value="<?= e((string) ($m['min_amount'] ?? 100)) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Max Amount (BDT)</label>
            <input class="adm-input tabular" type="number" step="0.01" min="1" name="max_amount" value="<?= e((string) ($m['max_amount'] ?? 25000)) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Bonus % (optional)</label>
            <input class="adm-input tabular" type="number" step="0.1" min="0" max="100" name="bonus_percent" value="<?= e((string) ($m['bonus_percent'] ?? 0)) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Upload Custom Logo (JPG/PNG/WebP, max 3MB)</label>
            <input class="adm-input" type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp">
          </div>
          <div class="adm-field" style="grid-column:1/-1;">
            <label class="adm-label">Logo Path / URL (local assets/ path or https:// URL)</label>
            <input class="adm-input" type="text" name="logo_url" value="<?= e($pLogo) ?>" placeholder="<?= e($defaultLogo) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Instructions (English)</label>
            <input class="adm-input" type="text" name="instructions_en" value="<?= e($m['instructions_en'] ?? '') ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Instructions (Bangla)</label>
            <input class="adm-input" type="text" name="instructions_bn" value="<?= e($m['instructions_bn'] ?? '') ?>">
          </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:6px;">
          <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <label class="adm-check"><input type="checkbox" name="is_enabled" <?= !empty($m['is_enabled']) ? 'checked' : '' ?>> Enabled for Users</label>
            <?php if (!$isDefaultLogo && $defaultLogo !== ''): ?>
              <label class="adm-check"><input type="checkbox" name="restore_default_logo" value="1"> Restore Official Default Logo</label>
            <?php endif; ?>
          </div>
          <button type="submit" class="adm-btn adm-btn-green adm-btn-sm">Save <?= e($pCode) ?></button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>

  <?php if ($isOwner):
    $merchantCfgs = PaymentGatewayService::merchantConfigs();
  ?>
  <div class="adm-card">
    <div class="adm-card-head">
      <div>
        <h3>Authorized Merchant API Adapter Settings (Owner Only)</h3>
        <div class="adm-card-sub">Store HTTPS merchant endpoints and server <code>.env</code> variable NAMES only. Never paste plaintext API secrets or private keys here. Automated approvals remain disabled until licensed credentials and live SDK handshakes are verified.</div>
      </div>
    </div>
    <?php foreach ($merchantCfgs as $mc):
      $mCode = (string) $mc['provider_code'];
      $mStatus = (string) $mc['status'];
    ?>
      <form method="post" class="adm-row-divider">
        <?= csrf_field('admin') ?>
        <input type="hidden" name="action" value="merchant_api_save">
        <input type="hidden" name="provider_code" value="<?= e($mCode) ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
          <strong style="font-size:14.5px;"><?= e($mc['display_name']) ?> (<?= e($mCode) ?>)</strong>
          <span class="adm-state <?= $mStatus === 'configured_unverified' ? 'warn' : 'muted' ?>"><?= e($mc['status_label']) ?></span>
        </div>
        <div class="adm-grid-2">
          <div class="adm-field">
            <label class="adm-label">HTTPS Merchant API Base URL</label>
            <input class="adm-input" type="url" name="api_base_url" value="<?= e($mc['api_base_url']) ?>" placeholder="https://tokenized.pay.bka.sh/v1.2.0-beta">
          </div>
          <div class="adm-field">
            <label class="adm-label">Merchant ID / Wallet Code</label>
            <input class="adm-input" type="text" name="merchant_id" value="<?= e($mc['merchant_id']) ?>" placeholder="MERCHANT_ID">
          </div>
          <div class="adm-field">
            <label class="adm-label">Server ENV Key Name (<?= !empty($mc['env_key_present']) ? 'Detected' : 'Missing' ?>)</label>
            <input class="adm-input" type="text" name="env_key_name" value="<?= e($mc['env_key_name']) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Server ENV Secret Name (<?= !empty($mc['env_secret_present']) ? 'Detected' : 'Missing' ?>)</label>
            <input class="adm-input" type="text" name="env_secret_name" value="<?= e($mc['env_secret_name']) ?>">
          </div>
          <div class="adm-field">
            <label class="adm-label">Server ENV User / Public Key Name</label>
            <input class="adm-input" type="text" name="env_user_name" value="<?= e($mc['env_user_name']) ?>">
          </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:6px;">
          <div style="display:flex;gap:16px;flex-wrap:wrap;">
            <label class="adm-check"><input type="checkbox" name="sandbox_mode" <?= !empty($mc['sandbox_mode']) ? 'checked' : '' ?>> Sandbox Mode</label>
            <label class="adm-check"><input type="checkbox" name="adapter_enabled" <?= !empty($mc['adapter_enabled']) ? 'checked' : '' ?>> Enable Adapter Metadata</label>
          </div>
          <button type="submit" class="adm-btn adm-btn-dark adm-btn-sm">Save <?= e($mCode) ?> Adapter</button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

<?php elseif ($mod === 'announcements'):
  $anns = NotificationService::listAnnouncements(false);
?>
  <div class="adm-card">
    <div class="adm-card-head">
      <div>
        <h3>Home Popup Campaign</h3>
        <div class="adm-card-sub">Shown once per session on the User Website when enabled.</div>
      </div>
    </div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="popup_save">
      <div style="margin-bottom:12px;"><label class="adm-check"><input type="checkbox" name="popup_enabled" <?= !empty($settings['popup_enabled']) ? 'checked' : '' ?>> Enable Popup on User Website</label></div>
      <div class="adm-grid-2">
        <div class="adm-field"><label class="adm-label">Popup Title</label><input class="adm-input" type="text" name="popup_title" value="<?= e($settings['popup_title'] ?? '') ?>" placeholder="Special Welcome Offer"></div>
        <div class="adm-field"><label class="adm-label">Button Label</label><input class="adm-input" type="text" name="popup_cta_label" value="<?= e($settings['popup_cta_label'] ?? 'View Offer') ?>"></div>
        <div class="adm-field"><label class="adm-label">Upload Popup Image</label><input class="adm-input" type="file" name="popup_image_file" accept=".jpg,.jpeg,.png,.webp"></div>
        <div class="adm-field"><label class="adm-label">Or Image URL / Path</label><input class="adm-input" type="text" name="popup_image_url" value="<?= e($settings['popup_image_url'] ?? '') ?>"></div>
        <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Link URL (optional)</label><input class="adm-input" type="text" name="popup_link_url" value="<?= e($settings['popup_link_url'] ?? '') ?>" placeholder="index.php?page=rewards"></div>
        <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Popup Message</label><textarea class="adm-textarea" name="popup_body"><?= e($settings['popup_body'] ?? '') ?></textarea></div>
      </div>
      <button type="submit" class="adm-btn adm-btn-green">Save Popup Campaign</button>
    </form>
  </div>

  <div class="adm-card">
    <h3>Create Announcement</h3>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="announcement_create">
      <div class="adm-grid-2">
        <div class="adm-field"><label class="adm-label">Title</label><input class="adm-input" type="text" name="title" required></div>
        <div class="adm-field"><label class="adm-label">Category</label><select class="adm-select" name="category"><option value="general">General</option><option value="promo">Promo</option><option value="maintenance">Maintenance</option><option value="security">Security</option></select></div>
      </div>
      <div class="adm-field"><label class="adm-label">Body</label><textarea class="adm-textarea" name="body" required></textarea></div>
      <label class="adm-check" style="margin-bottom:10px;"><input type="checkbox" name="is_published" checked> Published</label>
      <div><button type="submit" class="adm-btn adm-btn-green">Publish Notice</button></div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Announcements (<?= count($anns) ?>)</h3>
    <?php if (empty($anns)): ?><div class="adm-empty">No announcements yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Action</th></tr></thead>
        <tbody><?php foreach ($anns as $a): ?>
          <tr>
            <td><strong><?= e($a['title']) ?></strong><div class="adm-meta-line tabular"><?= e($a['created_at']) ?></div></td>
            <td><?= e(ucfirst((string) $a['category'])) ?></td>
            <td><span class="adm-state <?= !empty($a['is_published']) ? 'ok' : 'muted' ?>"><?= !empty($a['is_published']) ? 'Live' : 'Hidden' ?></span></td>
            <td>
              <form method="post" style="display:inline;"><?= csrf_field('admin') ?><input type="hidden" name="action" value="announcement_toggle"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="is_published" value="<?= empty($a['is_published']) ? '1' : '' ?>"><button class="adm-btn adm-btn-dark adm-btn-sm" type="submit">Toggle</button></form>
              <form method="post" style="display:inline;" data-confirm="Delete this announcement?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="announcement_delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button></form>
            </td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'notifications'):
  $notifs = NotificationService::listAllNotifications();
?>
  <div class="adm-card">
    <h3>Send Notification (User ID 0 = Broadcast)</h3>
    <form method="post" class="adm-grid-2">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="notification_send">
      <div class="adm-field"><label class="adm-label">User ID (0 = All Users)</label><input class="adm-input" type="number" name="user_id" value="0" min="0" required></div>
      <div class="adm-field"><label class="adm-label">Type</label><input class="adm-input" type="text" name="type" value="system"></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Title</label><input class="adm-input" type="text" name="title" required></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Message</label><textarea class="adm-textarea" name="message" required></textarea></div>
      <div><button type="submit" class="adm-btn adm-btn-green">Send Notification</button></div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Sent Notifications (<?= count($notifs) ?>)</h3>
    <?php if (empty($notifs)): ?><div class="adm-empty">No notifications sent yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>To</th><th>Title</th><th>Message</th><th>Date</th><th></th></tr></thead>
        <tbody><?php foreach (array_slice($notifs, 0, 60) as $n): ?>
          <tr>
            <td><?= (int) $n['user_id'] === 0 ? 'All Users' : '#' . (int) $n['user_id'] ?></td>
            <td><strong><?= e($n['title']) ?></strong></td>
            <td><?= e($n['message']) ?></td>
            <td class="tabular" style="white-space:nowrap;"><?= e($n['created_at']) ?></td>
            <td><form method="post" style="display:inline;" data-confirm="Delete notification?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="notification_delete"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'mailbox'):
  $mails = NotificationService::listAllMailbox();
?>
  <div class="adm-card">
    <h3>Send Mailbox Message (User ID 0 = Broadcast)</h3>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="mailbox_send">
      <div class="adm-grid-2">
        <div class="adm-field"><label class="adm-label">User ID (0 = All)</label><input class="adm-input" type="number" name="user_id" value="0" min="0" required></div>
        <div class="adm-field"><label class="adm-label">Subject</label><input class="adm-input" type="text" name="subject" required></div>
      </div>
      <div class="adm-field"><label class="adm-label">Message Body</label><textarea class="adm-textarea" name="body" required></textarea></div>
      <button type="submit" class="adm-btn adm-btn-green">Send Message</button>
    </form>
  </div>
  <div class="adm-card">
    <h3>Sent Mailbox Messages (<?= count($mails) ?>)</h3>
    <?php if (empty($mails)): ?><div class="adm-empty">No messages sent yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>To</th><th>Subject</th><th>Date</th><th></th></tr></thead>
        <tbody><?php foreach ($mails as $m): ?>
          <tr>
            <td><?= (int) $m['user_id'] === 0 ? 'All Users' : '#' . (int) $m['user_id'] ?></td>
            <td><strong><?= e($m['subject']) ?></strong></td>
            <td class="tabular"><?= e($m['created_at']) ?></td>
            <td><form method="post" style="display:inline;" data-confirm="Delete message?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="mailbox_delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'support'):
  $threads = NotificationService::listSupportThreads();
  $activeUid = (int) ($_GET['thread'] ?? ($threads[0]['user_id'] ?? 0));
  if ($activeUid > 0) {
      NotificationService::markSupportRead($activeUid, 'admin');
  }
  $msgs = $activeUid > 0 ? NotificationService::threadForUser($activeUid) : [];
?>
  <div class="adm-grid-2">
    <div class="adm-card">
      <h3>Conversations (<?= count($threads) ?>)</h3>
      <?php if (empty($threads)): ?><div class="adm-empty">No support conversations yet.</div><?php else: ?>
        <?php foreach ($threads as $th): ?>
          <a href="?mod=support&thread=<?= (int) $th['user_id'] ?>" style="display:block;padding:10px 12px;border-radius:8px;margin-bottom:6px;background:<?= $activeUid === (int) $th['user_id'] ? '#163022' : '#0a100e' ?>;border:1px solid var(--adm-border);color:#fff;text-decoration:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;"><strong><?= e($th['account_id']) ?></strong><?php if ((int) ($th['unread_admin'] ?? 0) > 0): ?><span class="adm-state warn"><?= (int) $th['unread_admin'] ?> unread</span><?php endif; ?></div>
            <div class="adm-meta-line" style="margin-top:2px;"><?= e($th['last_message']) ?></div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="adm-card">
      <h3>Reply Thread <?= $activeUid > 0 ? '· User #' . $activeUid : '' ?></h3>
      <?php if ($activeUid <= 0): ?><div class="adm-empty">Select a conversation to reply.</div><?php else: ?>
        <div style="max-height:340px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;margin-bottom:12px;">
          <?php foreach ($msgs as $m): $isAdm = ($m['sender_role'] ?? '') === 'admin'; ?>
            <div style="align-self:<?= $isAdm ? 'flex-end' : 'flex-start' ?>;max-width:85%;background:<?= $isAdm ? '#166534' : '#1b2621' ?>;padding:9px 12px;border-radius:8px;font-size:12.5px;">
              <div><?= nl2br(e($m['body'])) ?></div>
              <div class="tabular" style="font-size:10.5px;color:rgba(255,255,255,0.6);margin-top:3px;"><?= e($m['created_at']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <form method="post">
          <?= csrf_field('admin') ?><input type="hidden" name="action" value="support_reply"><input type="hidden" name="user_id" value="<?= $activeUid ?>">
          <div class="adm-field"><textarea class="adm-textarea" name="message" required placeholder="Write a reply..."></textarea></div>
          <button type="submit" class="adm-btn adm-btn-green">Send Reply</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

<?php elseif ($mod === 'branding'): ?>
  <div class="adm-card">
    <div class="adm-card-head">
      <div>
        <h3>Site Logo, Name &amp; Branding</h3>
        <div class="adm-card-sub">Changes apply immediately across the User Website header, login screen, and splash.</div>
      </div>
    </div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="branding_save">
      <div class="adm-grid-2">
        <div class="adm-field"><label class="adm-label">Site Name</label><input class="adm-input" type="text" name="site_name" value="<?= e($settings['site_name'] ?? 'qqkk0.sbs') ?>" required></div>
        <div class="adm-field"><label class="adm-label">Tagline</label><input class="adm-input" type="text" name="site_tagline" value="<?= e($settings['site_tagline'] ?? '') ?>"></div>
        <div class="adm-field"><label class="adm-label">Jackpot Display Text (blank = —)</label><input class="adm-input" type="text" name="jackpot_display" value="<?= e($settings['jackpot_display'] ?? '') ?>"></div>
        <div class="adm-field"><label class="adm-label">Footer Copyright</label><input class="adm-input" type="text" name="footer_copyright" value="<?= e($settings['footer_copyright'] ?? '') ?>"></div>
      </div>
      <div class="adm-row-divider adm-grid-3">
        <div>
          <label class="adm-label">Header Logo</label>
          <img class="adm-banner-sm" src="<?= e(admin_asset_url((string) ($settings['site_logo_url'] ?? 'assets/images/header_logo_qqkk_1797700245661.jpg'))) ?>" alt="Header Logo" style="object-fit:contain;margin-bottom:8px;">
          <input class="adm-input" type="file" name="site_logo_file" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
          <input class="adm-input" type="text" name="site_logo_url" value="<?= e($settings['site_logo_url'] ?? '') ?>">
        </div>
        <div>
          <label class="adm-label">Auth Screen Logo</label>
          <img class="adm-banner-sm" src="<?= e(admin_asset_url((string) ($settings['auth_logo_url'] ?? 'assets/images/auth_logo_qqkk_1797700247057.jpg'))) ?>" alt="Auth Logo" style="object-fit:contain;margin-bottom:8px;">
          <input class="adm-input" type="file" name="auth_logo_file" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
          <input class="adm-input" type="text" name="auth_logo_url" value="<?= e($settings['auth_logo_url'] ?? '') ?>">
        </div>
        <div>
          <label class="adm-label">Splash Image</label>
          <img class="adm-banner-sm" src="<?= e(admin_asset_url((string) ($settings['splash_image_url'] ?? 'assets/images/splash_qqkk_1797700246180.jpg'))) ?>" alt="Splash" style="margin-bottom:8px;">
          <input class="adm-input" type="file" name="splash_image_file" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
          <input class="adm-input" type="text" name="splash_image_url" value="<?= e($settings['splash_image_url'] ?? '') ?>">
        </div>
      </div>
      <div style="margin-top:14px;"><button type="submit" class="adm-btn adm-btn-green">Save Branding</button></div>
    </form>
  </div>

<?php elseif ($mod === 'site-settings'): ?>
  <div class="adm-card">
    <h3>General Website Settings</h3>
    <form method="post" class="adm-grid-2">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="site_settings_save">
      <div class="adm-field"><label class="adm-label">Site Name</label><input class="adm-input" type="text" name="site_name" value="<?= e($settings['site_name']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Jackpot Display</label><input class="adm-input" type="text" name="jackpot_display" value="<?= e($settings['jackpot_display']) ?>"></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Marquee Notice</label><input class="adm-input" type="text" name="marquee_text" value="<?= e($settings['marquee_text']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Support Name</label><input class="adm-input" type="text" name="support_name" value="<?= e($settings['support_name']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Telegram Label</label><input class="adm-input" type="text" name="support_telegram_label" value="<?= e($settings['support_telegram_label']) ?>"></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Support Greeting</label><input class="adm-input" type="text" name="support_greeting" value="<?= e($settings['support_greeting']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Telegram URL</label><input class="adm-input" type="url" name="telegram_url" value="<?= e($settings['telegram_url']) ?>"></div>
      <div class="adm-field"><label class="adm-label">External Support URL</label><input class="adm-input" type="url" name="support_url" value="<?= e($settings['support_url']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Android App URL</label><input class="adm-input" type="url" name="app_download_url" value="<?= e($settings['app_download_url']) ?>"></div>
      <div class="adm-field"><label class="adm-label">iOS App URL</label><input class="adm-input" type="url" name="ios_download_url" value="<?= e($settings['ios_download_url']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Min Withdrawal (BDT)</label><input class="adm-input" type="number" step="0.01" name="min_withdraw" value="<?= e((string) $settings['min_withdraw']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Max Withdrawal (BDT)</label><input class="adm-input" type="number" step="0.01" name="max_withdraw" value="<?= e((string) $settings['max_withdraw']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Daily Withdrawal Limit</label><input class="adm-input" type="number" name="daily_withdraw_limit" value="<?= (int) $settings['daily_withdraw_limit'] ?>"></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Help Center Body</label><textarea class="adm-textarea" name="help_center_body"><?= e($settings['help_center_body']) ?></textarea></div>
      <div style="grid-column:1/-1;display:flex;gap:18px;flex-wrap:wrap;">
        <label class="adm-check"><input type="checkbox" name="registration_enabled" <?= !empty($settings['registration_enabled']) ? 'checked' : '' ?>> Allow New User Registrations</label>
        <label class="adm-check"><input type="checkbox" name="maintenance_mode" <?= !empty($settings['maintenance_mode']) ? 'checked' : '' ?>> Maintenance Notice Banner</label>
      </div>
      <div><button type="submit" class="adm-btn adm-btn-green">Save Settings</button></div>
    </form>
  </div>

<?php elseif ($mod === 'staff'):
  $admins = AuthService::listAdmins();
  $permCatalog = AuthService::permissionsCatalog();
?>
  <div class="adm-page-head">
    <div>
      <h1>Staff Admins &amp; Permissions</h1>
      <p>Owner Admin has full access. Assign module-level permissions to each Staff Admin.</p>
    </div>
  </div>
  <div class="adm-card">
    <h3>Create Staff Admin Account</h3>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="admin_create_staff">
      <div class="adm-grid-3">
        <div class="adm-field"><label class="adm-label">Username</label><input class="adm-input" type="text" name="username" required minlength="4"></div>
        <div class="adm-field"><label class="adm-label">Email</label><input class="adm-input" type="email" name="email" required></div>
        <div class="adm-field"><label class="adm-label">Display Name</label><input class="adm-input" type="text" name="display_name" required></div>
        <div class="adm-field"><label class="adm-label">Role</label><select class="adm-select" name="role"><option value="admin">Admin</option><option value="finance">Finance</option><option value="support">Support</option></select></div>
        <div class="adm-field"><label class="adm-label">Password (min 10 chars)</label><input class="adm-input" type="password" name="password" required minlength="10"></div>
      </div>
      <div class="adm-field">
        <label class="adm-label">Allowed Modules</label>
        <div class="adm-perm-grid">
          <?php foreach ($permCatalog as $pkey => $plabel): ?>
            <label class="adm-check"><input type="checkbox" name="permissions[]" value="<?= e($pkey) ?>" <?= in_array($pkey, ['dashboard', 'deposits', 'withdrawals', 'support'], true) ? 'checked' : '' ?>> <?= e($plabel) ?></label>
          <?php endforeach; ?>
        </div>
      </div>
      <button type="submit" class="adm-btn adm-btn-gold">Create Staff Admin</button>
    </form>
  </div>

  <div class="adm-card">
    <h3>Admin Accounts (<?= count($admins) ?>)</h3>
    <?php foreach ($admins as $a): $isRowOwner = ($a['role'] ?? '') === 'owner'; $aPerms = (array) ($a['permissions'] ?? []); ?>
      <div class="adm-row-divider">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
          <div>
            <strong><?= e($a['display_name'] ?? $a['username']) ?></strong>
            <span class="adm-meta-line"> · <?= e($a['email']) ?> · <?= e(ucfirst((string) $a['role'])) ?> · Last login: <?= e($a['last_login_at'] ?: 'Never') ?></span>
          </div>
          <span class="adm-state <?= !empty($a['is_active']) ? 'ok' : 'bad' ?>"><?= !empty($a['is_active']) ? 'Active' : 'Disabled' ?></span>
        </div>
        <?php if ($isRowOwner): ?>
          <div class="adm-meta-line">Primary Owner account holds permanent full permissions across all modules.</div>
        <?php else: ?>
          <form method="post">
            <?= csrf_field('admin') ?><input type="hidden" name="action" value="admin_update_staff"><input type="hidden" name="staff_id" value="<?= (int) $a['id'] ?>">
            <div class="adm-grid-3">
              <div class="adm-field"><label class="adm-label">Role</label><select class="adm-select" name="role"><option value="admin" <?= $a['role'] === 'admin' ? 'selected' : '' ?>>Admin</option><option value="finance" <?= $a['role'] === 'finance' ? 'selected' : '' ?>>Finance</option><option value="support" <?= $a['role'] === 'support' ? 'selected' : '' ?>>Support</option></select></div>
              <div class="adm-field"><label class="adm-label">Reset Password (optional)</label><input class="adm-input" type="password" name="new_password" minlength="10" placeholder="Leave blank to keep"></div>
              <div style="display:flex;align-items:center;padding-top:16px;"><label class="adm-check"><input type="checkbox" name="is_active" <?= !empty($a['is_active']) ? 'checked' : '' ?>> Account Active</label></div>
            </div>
            <div class="adm-perm-grid" style="margin-bottom:12px;">
              <?php foreach ($permCatalog as $pkey => $plabel): ?>
                <label class="adm-check"><input type="checkbox" name="permissions[]" value="<?= e($pkey) ?>" <?= in_array($pkey, $aPerms, true) ? 'checked' : '' ?>> <?= e($plabel) ?></label>
              <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:8px;">
              <button type="submit" class="adm-btn adm-btn-green adm-btn-sm">Save Permissions</button>
            </div>
          </form>
          <form method="post" style="display:inline-block;margin-top:8px;" data-confirm="Delete staff admin <?= e($a['email']) ?>?">
            <?= csrf_field('admin') ?><input type="hidden" name="action" value="admin_delete_staff"><input type="hidden" name="staff_id" value="<?= (int) $a['id'] ?>">
            <button type="submit" class="adm-btn adm-btn-red adm-btn-sm">Delete Staff Account</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($mod === 'security-settings'):
  $integrations = SettingsService::externalIntegrationsStatus();
?>
  <div class="adm-card">
    <h3>External Integrations &amp; Storage</h3>
    <div class="adm-table-wrap"><table class="adm-table">
      <thead><tr><th>Integration</th><th>Status</th><th>Active Mode</th></tr></thead>
      <tbody><?php foreach ($integrations as $it): ?>
        <tr>
          <td><strong><?= e($it['name']) ?></strong></td>
          <td><span class="adm-state <?= $it['connected'] ? 'ok' : 'warn' ?>"><?= $it['connected'] ? 'Connected' : 'Not Connected' ?></span></td>
          <td><?= e($it['mode']) ?></td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
  <?php if ($isOwner): ?>
    <div class="adm-card">
      <h3>Security Policies</h3>
      <form method="post" class="adm-grid-3">
        <?= csrf_field('admin') ?><input type="hidden" name="action" value="security_settings_save">
        <div class="adm-field"><label class="adm-label">Max Upload Size (MB)</label><input class="adm-input" type="number" min="1" max="10" name="security_max_upload_mb" value="<?= (int) ($settings['security_max_upload_mb'] ?? 3) ?>"></div>
        <div class="adm-field"><label class="adm-label">Min Admin Password Length</label><input class="adm-input" type="number" min="8" max="32" name="security_min_admin_password" value="<?= (int) ($settings['security_min_admin_password'] ?? 10) ?>"></div>
        <div class="adm-field"><label class="adm-label">Audit Log Retention (Days)</label><input class="adm-input" type="number" min="30" max="3650" name="security_audit_retention_days" value="<?= (int) ($settings['security_audit_retention_days'] ?? 365) ?>"></div>
        <div><button type="submit" class="adm-btn adm-btn-green">Save Policies</button></div>
      </form>
    </div>
  <?php endif; ?>
  <div class="adm-card">
    <h3>Enforced Protections</h3>
    <ul style="font-size:13px;line-height:1.9;color:#cdd8d3;margin:0;padding-left:18px;">
      <li>Separate session cookies: <code><?= e(USER_SESSION_NAME) ?></code> (path <code>/</code>) vs <code><?= e(ADMIN_SESSION_NAME) ?></code> (path <code>/admin</code>, SameSite=Strict).</li>
      <li>User cookies or tokens hitting <code>/admin/api.php</code> receive <strong>403 Forbidden</strong>.</li>
      <li>CSRF verification required on every Admin POST form and JSON mutation.</li>
      <li>Uploaded images are MIME/dimension checked and stored in <code>assets/uploads/</code> with script execution blocked.</li>
      <li>Rate limiting active: max <?= (int) RATE_LIMIT_ADMIN_MAX ?> admin attempts / <?= (int) RATE_LIMIT_ADMIN_WINDOW ?>s.</li>
    </ul>
  </div>

<?php elseif ($mod === 'admin-profile'): ?>
  <div class="adm-card" style="max-width:560px;">
    <h3>Change My Admin Password</h3>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="admin_profile_pwd">
      <div class="adm-field"><label class="adm-label">Current Password</label><input class="adm-input" type="password" name="current_password" required></div>
      <div class="adm-field"><label class="adm-label">New Password (minimum 10 characters)</label><input class="adm-input" type="password" name="new_password" required minlength="10"></div>
      <button type="submit" class="adm-btn adm-btn-green">Update Password</button>
    </form>
  </div>

<?php elseif ($mod === 'audit-logs'):
  $q = (string) ($_GET['q'] ?? '');
  $logs = AuditService::list(250, $q);
?>
  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Immutable Activity Logs (<?= count($logs) ?>)</h3>
      <form method="get" style="display:flex;gap:8px;">
        <input type="hidden" name="mod" value="audit-logs">
        <input class="adm-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search action, actor, IP..." style="width:220px;">
        <button type="submit" class="adm-btn adm-btn-dark adm-btn-sm">Filter</button>
      </form>
    </div>
    <?php if (empty($logs)): ?><div class="adm-empty">No activity logs recorded yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>IP</th></tr></thead>
        <tbody><?php foreach ($logs as $l): ?>
          <tr>
            <td class="tabular" style="white-space:nowrap;"><?= e($l['created_at']) ?></td>
            <td><strong><?= e($l['actor_label']) ?></strong> · <?= e($l['actor_role']) ?></td>
            <td><?= e($l['action']) ?></td>
            <td><?= e($l['target_type']) ?> <?= e($l['target_id']) ?></td>
            <td class="tabular"><?= e($l['ip_address']) ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
<?php endif; ?>
