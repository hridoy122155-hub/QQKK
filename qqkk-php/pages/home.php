<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$settings = SettingsService::all();
$pageTitle = trim((string) ($settings['site_name'] ?? 'qqkk0.sbs')) ?: 'qqkk0.sbs';
$activePage = 'home';
$showBackBar = false;
require BASE_PATH . '/includes/header.php';

$games = GameService::listGames('all', '', true);
$marquee = trim((string) ($settings['marquee_text'] ?? 'Welcome to qqkk0.sbs — Official Gaming Platform.'));
$jpCfg = JackpotService::config();
$jackpot = trim((string) ($jpCfg['prize_pool_display'] ?? $settings['jackpot_display'] ?? ''));

$homeBanners = array_values(array_filter(
    BannerService::listBanners('home', true),
    static fn(array $b): bool => !empty($b['image_url']) && is_safe_url((string) $b['image_url'])
));
$dbCats = GameService::listCategories(true);
$cats = [['id' => 'all', 'label' => 'All', 'icon' => '&#127918;']];
foreach ($dbCats as $c) {
    $cats[] = [
        'id' => (string) ($c['slug'] ?? $c['label'] ?? ''),
        'label' => (string) ($c['label'] ?? $c['slug'] ?? ''),
        'icon' => (string) ($c['icon'] ?? '●'),
    ];
}
$popupEnabled = !empty($settings['popup_enabled']);
$popupTitle = trim((string) ($settings['popup_title'] ?? ''));
$popupBody = trim((string) ($settings['popup_body'] ?? ''));
$popupImage = trim((string) ($settings['popup_image_url'] ?? ''));
$popupHasImg = $popupImage !== '' && is_safe_url($popupImage);
$popupLink = trim((string) ($settings['popup_link_url'] ?? ''));
$popupSafeLink = $popupLink !== '' && (preg_match('#^https?://[^\s]+$#i', $popupLink) === 1 || (str_starts_with($popupLink, 'index.php') && !str_contains($popupLink, '..')));
$popupCta = trim((string) ($settings['popup_cta_label'] ?? 'View Offer')) ?: 'View Offer';
$popupKey = 'qqkk_popup_' . substr(md5($popupTitle . '|' . $popupBody . '|' . $popupImage . '|' . $popupLink), 0, 10);
$footerCopy = trim((string) ($settings['footer_copyright'] ?? ''));
?>

<!-- Banner Carousel -->
<?php if (!empty($homeBanners)): ?>
<div style="position:relative;overflow:hidden;background:#052215;">
  <div id="qqkk-carousel" style="display:flex;transition:transform 0.45s ease;">
    <?php foreach ($homeBanners as $banner):
      $bImg = (string) $banner['image_url'];
      $bTitle = (string) ($banner['title'] ?? 'QQKK Promotion');
      $bLink = trim((string) ($banner['link_url'] ?? ''));
      $bSafeLink = $bLink !== '' && (preg_match('#^https?://[^\s]+$#i', $bLink) === 1 || (str_starts_with($bLink, 'index.php') && !str_contains($bLink, '..')));
      $bExternal = $bSafeLink && preg_match('#^https?://#i', $bLink) === 1;
    ?>
      <?php if ($bSafeLink): ?>
        <a href="<?= e($bLink) ?>"<?= $bExternal ? ' target="_blank" rel="noopener"' : '' ?> style="width:100%;flex-shrink:0;display:block;">
          <img src="<?= e(asset_url($bImg)) ?>" alt="<?= e($bTitle) ?>" style="width:100%;aspect-ratio:16/6.2;object-fit:cover;display:block;" onerror="this.style.display='none';">
        </a>
      <?php else: ?>
        <img src="<?= e(asset_url($bImg)) ?>" alt="<?= e($bTitle) ?>" style="width:100%;flex-shrink:0;aspect-ratio:16/6.2;object-fit:cover;display:block;" onerror="this.style.display='none';">
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Marquee Notice -->
<div style="background:#082b1c;border-top:1px solid rgba(255,255,255,0.08);border-bottom:1px solid rgba(255,255,255,0.08);padding:6px 10px;display:flex;align-items:center;gap:8px;font-size:12px;color:#bbf7d0;overflow:hidden;">
  <span style="flex-shrink:0;color:#4ade80;">&#128226;</span>
  <div style="white-space:nowrap;overflow:hidden;flex:1;">
    <a href="index.php?page=announcements" style="color:#d1fae5;text-decoration:none;display:inline-block;padding-left:100%;animation:qqkk-marquee 20s linear infinite;"><?= e($marquee) ?></a>
  </div>
</div>
<style>@keyframes qqkk-marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-100%); } }</style>

<!-- Account & Quick Actions Bar -->
<div style="background:linear-gradient(180deg,#0c3823,#092b1b);padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid rgba(255,255,255,0.08);">
  <div style="min-width:0;flex:1;">
    <?php if ($currentUser && $wallet): ?>
      <div style="font-size:11px;color:#bbf7d0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Hello, <?= e($currentUser['account_id']) ?></div>
      <div style="font-size:15px;font-weight:800;color:#fde047;">৳ <span id="qqkk-hdr-bal"><?= fmt_money($wallet['available_balance']) ?></span></div>
    <?php else: ?>
      <div style="font-size:11px;color:#bbf7d0;">Guest Lobby</div>
      <div style="font-size:12.5px;font-weight:700;color:#fff;">Sign in for Wallet &amp; Bonus</div>
    <?php endif; ?>
  </div>
  <div style="display:flex;gap:10px;align-items:center;flex-shrink:0;">
    <a href="index.php?page=deposit" style="text-align:center;color:#fef08a;text-decoration:none;font-size:10.5px;font-weight:700;">
      <div style="font-size:18px;line-height:1.1;">&#128176;</div>Deposit
    </a>
    <a href="index.php?page=withdrawal" style="text-align:center;color:#fef08a;text-decoration:none;font-size:10.5px;font-weight:700;">
      <div style="font-size:18px;line-height:1.1;">&#127942;</div>Withdraw
    </a>
    <a href="index.php?page=daily-bonus" style="text-align:center;color:#fef08a;text-decoration:none;font-size:10.5px;font-weight:700;">
      <div style="font-size:18px;line-height:1.1;">&#127873;</div>Bonus
    </a>
    <a href="index.php?page=support" style="text-align:center;color:#fef08a;text-decoration:none;font-size:10.5px;font-weight:700;">
      <div style="font-size:18px;line-height:1.1;">&#127911;</div>Support
    </a>
  </div>
</div>

<!-- Lobby Layout: Left Category Sidebar + Right 3-Col Game Grid -->
<div style="display:flex;gap:8px;padding:10px 8px;align-items:flex-start;">
  <aside style="width:66px;flex-shrink:0;display:flex;flex-direction:column;gap:6px;position:sticky;top:60px;">
    <?php foreach ($cats as $i => $cat): ?>
      <button type="button" class="qqkk-cat-btn" data-cat="<?= e($cat['id']) ?>" style="border:1px solid <?= $i === 0 ? '#fde047' : 'rgba(255,255,255,0.1)' ?>;background:<?= $i === 0 ? 'linear-gradient(135deg,#15803d,#0f5132)' : 'rgba(0,0,0,0.28)' ?>;color:#fff;border-radius:10px;padding:8px 3px;display:flex;flex-direction:column;align-items:center;gap:2px;font-size:10px;font-weight:700;cursor:pointer;">
        <span style="font-size:17px;line-height:1;"><?= $i === 0 ? $cat['icon'] : e($cat['icon']) ?></span>
        <span><?= e($cat['label']) ?></span>
      </button>
    <?php endforeach; ?>
  </aside>

  <section style="flex:1;min-width:0;">
    <!-- Preserved Clickable Jackpot Banner -->
    <?php if (!empty($jpCfg['enabled'])): ?>
      <a href="index.php?page=jackpot" aria-label="Open <?= e($jpCfg['title']) ?> page" style="display:block;text-decoration:none;background:linear-gradient(155deg,#072d1c 0%,#0f3d26 52%,#041b10 100%);border:1px solid rgba(250,204,21,0.5);border-radius:12px;padding:8px 10px 9px;text-align:center;margin-bottom:8px;box-shadow:0 4px 14px rgba(0,0,0,0.35);">
        <div style="display:flex;justify-content:center;align-items:center;margin-bottom:2px;">
          <img src="<?= e(asset_url($jpCfg['logo_url'])) ?>" alt="<?= e($jpCfg['title']) ?>" style="max-height:46px;width:auto;max-width:92%;object-fit:contain;display:block;filter:drop-shadow(0 2px 6px rgba(0,0,0,0.45));" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
          <span style="display:none;font-size:20px;font-weight:900;letter-spacing:1.5px;color:#fde047;text-shadow:0 2px 8px rgba(0,0,0,0.55);"><?= e($jpCfg['title']) ?></span>
        </div>
        <div style="font-size:19px;font-weight:900;color:#fde68a;letter-spacing:0.8px;line-height:1.15;text-shadow:0 2px 4px rgba(0,0,0,0.65);">
          <?= $jackpot !== '' ? e($jackpot) : '—' ?>
        </div>
        <div style="font-size:10px;color:#bbf7d0;margin-top:2px;">
          <?= $jackpot !== '' ? 'Tap to view eligibility &amp; rules' : 'Tap for Jackpot details &amp; eligibility' ?>
        </div>
      </a>
    <?php endif; ?>

    <!-- Live Search Bar -->
    <div class="php-game-search">
      <span style="font-size:13px;opacity:0.75;">&#128269;</span>
      <input type="search" id="qqkk-game-search" placeholder="Search games or providers (e.g. JILI, Crazy 777)...">
    </div>

    <!-- Exact 38-Game Preserved Grid -->
    <div id="qqkk-games-grid" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;">
      <?php foreach ($games as $g):
        $img = trim((string) ($g['image_url'] ?? ''));
        $hasImg = $img !== '' && is_safe_url($img);
        $catList = implode(',', (array) ($g['categories'] ?? []));
        $isDemoOn = !array_key_exists('demo_enabled', $g) || !empty($g['demo_enabled']);
        $isMaint = !empty($g['maintenance_mode']);
      ?>
        <button type="button"
                class="qqkk-game-card"
                data-id="<?= (int) $g['id'] ?>"
                data-slug="<?= e((string) ($g['slug'] ?? '')) ?>"
                data-title="<?= e(strtolower((string) $g['title'])) ?>"
                data-provider="<?= e(strtolower((string) ($g['provider_code'] ?? '') . ' ' . (string) ($g['provider_name'] ?? ''))) ?>"
                data-cats="<?= e(strtolower($catList)) ?>"
                data-maint="<?= $isMaint ? '1' : '0' ?>"
                data-demo="<?= $isDemoOn ? '1' : '0' ?>"
                style="padding:0;border:1px solid rgba(255,255,255,0.14);border-radius:10px;overflow:hidden;background:#0a2e1d;color:#fff;text-align:center;cursor:pointer;display:flex;flex-direction:column;">
          <div style="position:relative;width:100%;aspect-ratio:48/52;background:<?= e((string) ($g['fallback_bg'] ?? 'linear-gradient(145deg,#15803d,#064e3b)')) ?>;display:flex;align-items:center;justify-content:center;overflow:hidden;">
            <?php if ($hasImg):
              $fit = (($g['image_fit'] ?? 'cover') === 'contain') ? 'contain' : 'cover';
            ?>
              <img src="<?= e(asset_url($img)) ?>" alt="<?= e($g['title']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:<?= $fit ?>;display:block;" onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
              <div style="display:none;padding:6px;text-align:center;">
                <div style="font-size:10px;font-weight:800;color:#fde047;letter-spacing:0.6px;margin-bottom:3px;"><?= e($g['provider_code']) ?></div>
                <div style="font-size:11.5px;font-weight:800;color:#fff;line-height:1.2;text-shadow:0 1px 3px rgba(0,0,0,0.65);"><?= e($g['title']) ?></div>
              </div>
            <?php else: ?>
              <div style="padding:6px;text-align:center;">
                <div style="font-size:10px;font-weight:800;color:#fde047;letter-spacing:0.6px;margin-bottom:3px;"><?= e($g['provider_code']) ?></div>
                <div style="font-size:11.5px;font-weight:800;color:#fff;line-height:1.2;text-shadow:0 1px 3px rgba(0,0,0,0.65);"><?= e($g['title']) ?></div>
              </div>
            <?php endif; ?>
            <span style="position:absolute;top:4px;right:4px;background:rgba(0,0,0,0.68);color:#fde047;font-size:8.5px;font-weight:800;padding:1px 4px;border-radius:4px;"><?= e($g['provider_code']) ?></span>
            <?php if ($isMaint): ?>
              <span style="position:absolute;top:4px;left:4px;background:#b91c1c;color:#fff;font-size:8px;font-weight:900;padding:1px 4px;border-radius:4px;">MAINT</span>
            <?php endif; ?>
          </div>
          <div style="padding:4px 4px 5px;font-size:10.5px;font-weight:700;color:#ecfdf5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%;box-sizing:border-box;">
            <?= e($g['title']) ?>
          </div>
        </button>
      <?php endforeach; ?>
    </div>

    <div id="qqkk-games-empty" class="php-empty" style="display:none;color:#d1fae5;">
      <strong style="color:#fff;">No records found.</strong>
      Try a different game title or category.
    </div>

    <!-- App Download Buttons (Configured by Admin) -->
    <?php $androidUrl = trim((string) ($settings['app_download_url'] ?? '')); $iosUrl = trim((string) ($settings['ios_download_url'] ?? '')); ?>
    <div style="margin-top:14px;background:rgba(0,0,0,0.22);border:1px solid rgba(255,255,255,0.1);border-radius:12px;padding:10px;">
      <div style="font-size:11.5px;font-weight:700;color:#fde047;margin-bottom:8px;">Application</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
        <?php if ($androidUrl !== '' && is_safe_url($androidUrl)): ?>
          <a href="<?= e($androidUrl) ?>" target="_blank" rel="noopener" style="background:#16a34a;color:#fff;text-decoration:none;border-radius:8px;padding:9px;text-align:center;font-size:12px;font-weight:700;">Android Download</a>
        <?php else: ?>
          <button type="button" onclick="QQKK.modal('App Download','Android APK download URL has not been configured yet.')" style="background:#16a34a;color:#fff;border:0;border-radius:8px;padding:9px;font-size:12px;font-weight:700;cursor:pointer;">Android Download</button>
        <?php endif; ?>
        <?php if ($iosUrl !== '' && is_safe_url($iosUrl)): ?>
          <a href="<?= e($iosUrl) ?>" target="_blank" rel="noopener" style="background:#0f766e;color:#fff;text-decoration:none;border-radius:8px;padding:9px;text-align:center;font-size:12px;font-weight:700;">iOS Download</a>
        <?php else: ?>
          <button type="button" onclick="QQKK.modal('App Download','iOS app download URL has not been configured yet.')" style="background:#0f766e;color:#fff;border:0;border-radius:8px;padding:9px;font-size:12px;font-weight:700;cursor:pointer;">iOS Download</button>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($footerCopy !== ''): ?>
      <div style="margin-top:12px;text-align:center;font-size:10.5px;color:rgba(209,250,229,0.62);padding-bottom:6px;"><?= e($footerCopy) ?></div>
    <?php endif; ?>
  </section>
</div>

<?php if ($popupEnabled && ($popupTitle !== '' || $popupBody !== '' || $popupHasImg)): ?>
<div id="qqkk-home-popup" data-key="<?= e($popupKey) ?>" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.72);z-index:92;align-items:center;justify-content:center;padding:18px;">
  <div style="background:#fff;color:#111827;width:100%;max-width:360px;border-radius:16px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,0.5);">
    <?php if ($popupHasImg): ?>
      <img src="<?= e(asset_url($popupImage)) ?>" alt="<?= e($popupTitle !== '' ? $popupTitle : 'Announcement') ?>" style="width:100%;max-height:220px;object-fit:cover;display:block;">
    <?php endif; ?>
    <div style="padding:16px;">
      <?php if ($popupTitle !== ''): ?>
        <div style="font-size:16px;font-weight:800;color:#064e3b;margin-bottom:6px;"><?= e($popupTitle) ?></div>
      <?php endif; ?>
      <?php if ($popupBody !== ''): ?>
        <div style="font-size:13px;line-height:1.55;color:#374151;white-space:pre-line;"><?= e($popupBody) ?></div>
      <?php endif; ?>
      <div style="display:flex;gap:8px;margin-top:14px;justify-content:flex-end;">
        <button type="button" id="qqkk-popup-close" style="background:#e5e7eb;color:#111827;border:0;border-radius:8px;padding:8px 14px;font-size:12.5px;font-weight:700;cursor:pointer;">Close</button>
        <?php if ($popupSafeLink): ?>
          <a href="<?= e($popupLink) ?>"<?= preg_match('#^https?://#i', $popupLink) ? ' target="_blank" rel="noopener"' : '' ?> id="qqkk-popup-cta" style="background:#15803d;color:#fff;text-decoration:none;border-radius:8px;padding:8px 16px;font-size:12.5px;font-weight:700;display:inline-flex;align-items:center;"><?= e($popupCta) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  var box = document.getElementById('qqkk-home-popup');
  if (!box) return;
  var key = box.getAttribute('data-key') || 'qqkk_popup';
  try {
    if (sessionStorage.getItem(key) === '1') return;
  } catch (e) {}
  box.style.display = 'flex';
  function dismiss(){
    box.style.display = 'none';
    try { sessionStorage.setItem(key, '1'); } catch (e) {}
  }
  var c = document.getElementById('qqkk-popup-close');
  if (c) c.addEventListener('click', dismiss);
  var cta = document.getElementById('qqkk-popup-cta');
  if (cta) cta.addEventListener('click', function(){ try { sessionStorage.setItem(key, '1'); } catch (e) {} });
  box.addEventListener('click', function(ev){ if (ev.target === box) dismiss(); });
})();
</script>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>
