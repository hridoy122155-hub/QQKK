<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = 'Search Games';
$activePage = 'search';
$showBackBar = true;
$backUrl = 'index.php';
require BASE_PATH . '/includes/header.php';

$initialQuery = trim((string) ($_GET['q'] ?? ''));
$allGames = GameService::listGames('all', '', true);
$totalGames = count($allGames);
?>

<div style="padding:12px;">
  <form method="get" action="index.php" onsubmit="return false;" style="margin:0;">
    <input type="hidden" name="page" value="search">
    <div style="display:flex;align-items:center;gap:8px;background:rgba(0,0,0,0.34);border:1px solid rgba(255,255,255,0.22);border-radius:10px;padding:0 10px;height:44px;">
      <span style="font-size:15px;color:#bbf7d0;line-height:1;" aria-hidden="true">&#128269;</span>
      <input id="qqkk-global-search-input"
             type="search"
             name="q"
             value="<?= e($initialQuery) ?>"
             placeholder="Search any game..."
             autocomplete="off"
             aria-label="Search any game"
             style="flex:1;min-width:0;border:0;background:transparent;color:#fff;font-size:14px;outline:none;">
      <button type="button"
              id="qqkk-global-search-clear"
              aria-label="Clear search"
              style="width:24px;height:24px;border-radius:50%;border:0;background:rgba(255,255,255,0.18);color:#fff;font-size:15px;line-height:1;display:<?= $initialQuery !== '' ? 'inline-flex' : 'none' ?>;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;">&times;</button>
    </div>
  </form>

  <div id="qqkk-global-search-meta" style="font-size:11.5px;color:#bbf7d0;margin:8px 2px 10px;">
    Showing all <?= (int) $totalGames ?> catalog games
  </div>

  <div id="qqkk-global-search-grid" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;">
    <?php foreach ($allGames as $g):
      $img = trim((string) ($g['image_url'] ?? ''));
      $hasImg = $img !== '' && is_safe_url($img);
      $fit = (($g['image_fit'] ?? 'cover') === 'contain') ? 'contain' : 'cover';
      $provCode = (string) ($g['provider_code'] ?? '');
      $provName = trim((string) ($g['provider_name'] ?? '')) ?: $provCode;
      $catText = implode(' ', (array) ($g['categories'] ?? []));
      $haystack = strtolower(trim($g['title'] . ' ' . $provCode . ' ' . $provName . ' ' . $catText));
      $isDemoOn = !array_key_exists('demo_enabled', $g) || !empty($g['demo_enabled']);
      $isMaint = !empty($g['maintenance_mode']);
    ?>
      <a href="index.php?page=demo-game&amp;id=<?= (int) $g['id'] ?>"
         class="qqkk-gsearch-card"
         data-search="<?= e($haystack) ?>"
         style="text-decoration:none;border:1px solid rgba(255,255,255,0.14);border-radius:10px;overflow:hidden;background:#0a2e1d;color:#fff;text-align:center;display:flex;flex-direction:column;">
        <div style="position:relative;width:100%;aspect-ratio:48/52;background:<?= e((string) ($g['fallback_bg'] ?? 'linear-gradient(145deg,#15803d,#064e3b)')) ?>;display:flex;align-items:center;justify-content:center;overflow:hidden;">
          <?php if ($hasImg): ?>
            <img src="<?= e(asset_url($img)) ?>" alt="<?= e($g['title']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:<?= $fit ?>;display:block;" onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
            <div style="display:none;padding:6px;text-align:center;">
              <div style="font-size:10px;font-weight:800;color:#fde047;letter-spacing:0.6px;margin-bottom:3px;"><?= e($provCode) ?></div>
              <div style="font-size:11.5px;font-weight:800;color:#fff;line-height:1.2;text-shadow:0 1px 3px rgba(0,0,0,0.65);"><?= e($g['title']) ?></div>
            </div>
          <?php else: ?>
            <div style="padding:6px;text-align:center;">
              <div style="font-size:10px;font-weight:800;color:#fde047;letter-spacing:0.6px;margin-bottom:3px;"><?= e($provCode) ?></div>
              <div style="font-size:11.5px;font-weight:800;color:#fff;line-height:1.2;text-shadow:0 1px 3px rgba(0,0,0,0.65);"><?= e($g['title']) ?></div>
            </div>
          <?php endif; ?>
          <span style="position:absolute;top:4px;right:4px;background:rgba(0,0,0,0.68);color:#fde047;font-size:8.5px;font-weight:800;padding:1px 4px;border-radius:4px;"><?= e($provCode) ?></span>
          <?php if ($isMaint): ?>
            <span style="position:absolute;top:4px;left:4px;background:#b91c1c;color:#fff;font-size:8px;font-weight:900;padding:1px 4px;border-radius:4px;">MAINT</span>
          <?php endif; ?>
        </div>
        <div style="padding:4px 4px 1px;font-size:10.5px;font-weight:700;color:#ecfdf5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%;box-sizing:border-box;">
          <?= e($g['title']) ?>
        </div>
        <div style="padding:0 4px 5px;font-size:9.5px;color:#fde68a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;opacity:0.9;">
          <?= e($provName) ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <div id="qqkk-global-search-empty" style="display:none;text-align:center;padding:36px 16px;color:#bbf7d0;font-size:13px;line-height:1.5;">
    <div style="font-size:14.5px;font-weight:700;color:#fff;margin-bottom:4px;">No games found</div>
    <div>Try a different game or provider name.</div>
  </div>
</div>

<script>
(function () {
  var input = document.getElementById('qqkk-global-search-input');
  var clearBtn = document.getElementById('qqkk-global-search-clear');
  var meta = document.getElementById('qqkk-global-search-meta');
  var empty = document.getElementById('qqkk-global-search-empty');
  var cards = Array.prototype.slice.call(document.querySelectorAll('.qqkk-gsearch-card'));

  function runFilter() {
    var raw = input ? input.value : '';
    var q = raw.trim().toLowerCase();
    if (clearBtn) clearBtn.style.display = raw.length > 0 ? 'inline-flex' : 'none';
    var visible = 0;
    cards.forEach(function (card) {
      var hay = card.getAttribute('data-search') || '';
      var match = !q || hay.indexOf(q) !== -1;
      card.style.display = match ? 'flex' : 'none';
      if (match) visible++;
    });
    if (meta) {
      meta.textContent = q
        ? visible + (visible === 1 ? ' game' : ' games') + ' found across all categories'
        : 'Showing all ' + visible + ' catalog games';
    }
    if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
  }

  if (input) {
    input.addEventListener('input', runFilter);
  }
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      if (input) {
        input.value = '';
        input.focus();
      }
      runFilter();
    });
  }
  runFilter();
})();
</script>

<?php require BASE_PATH . '/includes/footer.php'; ?>
