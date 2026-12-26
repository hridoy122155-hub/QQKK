<?php
declare(strict_types=1);

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

if ($mod === 'games'):
  $q = (string) ($_GET['q'] ?? '');
  $games = GameService::listGames('all', $q, false);
  $cats = GameService::listCategories(false);
  $provs = GameService::listProviders();
  $editId = (int) ($_GET['edit_id'] ?? 0);
  $editGame = $editId > 0 ? GameService::findGame($editId) : null;
  $demoStats = DemoService::summaryStats();
?>
  <div class="adm-page-head">
    <div>
      <h1>Games Management</h1>
      <p><?= count($games) ?> total titles · Approved artwork preserved · Changes sync live to the User Website</p>
    </div>
  </div>
  <div class="adm-kpis" style="margin-bottom:14px;">
    <div class="adm-kpi"><div class="adm-kpi-label">Demo Wallets</div><div class="adm-kpi-val tabular"><?= (int) $demoStats['wallet_count'] ?></div><div class="adm-kpi-sub">Strictly isolated from real wallets</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Total Demo Rounds</div><div class="adm-kpi-val tabular"><?= (int) $demoStats['total_rounds'] ?></div><div class="adm-kpi-sub">Idempotency-protected rounds</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Virtual PTS Pool</div><div class="adm-kpi-val tabular"><?= fmt_money($demoStats['total_virtual_balance']) ?></div><div class="adm-kpi-sub">Zero real-money value</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Real-Money Wagering</div><div class="adm-kpi-val" style="color:#f87171;">DISABLED</div><div class="adm-kpi-sub">Compliance lock active</div></div>
  </div>

  <?php if ($editGame): ?>
    <div class="adm-card" style="border-color:rgba(34,197,94,0.45);">
      <div class="adm-card-head">
        <h3>Edit Game: <?= e($editGame['title']) ?></h3>
        <a class="adm-btn adm-btn-dark adm-btn-sm" href="?mod=games">Cancel</a>
      </div>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field('admin') ?><input type="hidden" name="action" value="game_update"><input type="hidden" name="id" value="<?= (int) $editGame['id'] ?>">
        <div class="adm-grid-3">
          <div class="adm-field"><label class="adm-label">Game Title</label><input class="adm-input" type="text" name="title" value="<?= e($editGame['title']) ?>" required></div>
          <div class="adm-field"><label class="adm-label">Provider Code</label><input class="adm-input" type="text" name="provider_code" value="<?= e($editGame['provider_code']) ?>" required></div>
          <div class="adm-field"><label class="adm-label">Provider Full Name</label><input class="adm-input" type="text" name="provider_name" value="<?= e($editGame['provider_name'] ?? '') ?>"></div>
          <div class="adm-field"><label class="adm-label">Categories (comma-separated)</label><input class="adm-input" type="text" name="categories_text" value="<?= e(implode(', ', (array) ($editGame['categories'] ?? []))) ?>"></div>
          <div class="adm-field"><label class="adm-label">Sort Order</label><input class="adm-input" type="number" name="sort_order" min="1" value="<?= (int) $editGame['sort_order'] ?>"></div>
          <div class="adm-field"><label class="adm-label">Row / Col</label><div style="display:flex;gap:8px;"><input class="adm-input" type="number" name="row_num" min="1" value="<?= (int) $editGame['row_num'] ?>"><input class="adm-input" type="number" name="col_num" min="1" max="3" value="<?= (int) $editGame['col_num'] ?>"></div></div>
          <div class="adm-field"><label class="adm-label">External API Game Code</label><input class="adm-input" type="text" name="external_game_code" value="<?= e($editGame['external_game_code'] ?? '') ?>" placeholder="Aggregator SKU"></div>
          <div class="adm-field"><label class="adm-label">Upload New Logo / Thumbnail (JPG/PNG/WebP)</label><input class="adm-input" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"></div>
          <div class="adm-field"><label class="adm-label">Or Artwork Path / URL</label><input class="adm-input" type="text" name="image_url" value="<?= e($editGame['image_url'] ?? '') ?>" placeholder="assets/games/..."></div>
          <div class="adm-field"><label class="adm-label">Min Demo Bet (PTS)</label><input class="adm-input" type="number" name="demo_min_bet" min="1" value="<?= (int) ($editGame['demo_min_bet'] ?? 10) ?>"></div>
          <div class="adm-field"><label class="adm-label">Max Demo Bet (PTS)</label><input class="adm-input" type="number" name="demo_max_bet" min="1" value="<?= (int) ($editGame['demo_max_bet'] ?? 500) ?>"></div>
          <div class="adm-field"><label class="adm-label">Demo Launch Mode</label>
            <select class="adm-select" name="demo_mode">
              <option value="original_demo" <?= ($editGame['demo_mode'] ?? 'original_demo') === 'original_demo' ? 'selected' : '' ?>>Original Playable Demo</option>
              <option value="official_url" <?= ($editGame['demo_mode'] ?? '') === 'official_url' ? 'selected' : '' ?>>Official Demo URL (HTTPS iframe)</option>
            </select>
          </div>
        </div>
        <div class="adm-grid-3">
          <div class="adm-field"><label class="adm-label">Game Description</label><input class="adm-input" type="text" name="description" value="<?= e($editGame['description'] ?? '') ?>" placeholder="Short description shown in game rules modal"></div>
          <div class="adm-field"><label class="adm-label">Official Demo Launch URL (optional https://)</label><input class="adm-input" type="url" name="demo_launch_url" value="<?= e($editGame['demo_launch_url'] ?? '') ?>" placeholder="https://official-provider-demo.example/..."></div>
          <div class="adm-field"><label class="adm-label">Custom Stage Background URL (optional)</label><input class="adm-input" type="text" name="background_url" value="<?= e($editGame['background_url'] ?? '') ?>" placeholder="assets/images/... or https://..."></div>
        </div>
        <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin:8px 0 14px;">
          <label class="adm-check"><input type="checkbox" name="is_active" <?= !empty($editGame['is_active']) ? 'checked' : '' ?>> Enabled on User Website</label>
          <label class="adm-check"><input type="checkbox" name="demo_enabled" <?= (!array_key_exists('demo_enabled', $editGame) || !empty($editGame['demo_enabled'])) ? 'checked' : '' ?>> Demo Play Enabled</label>
          <label class="adm-check"><input type="checkbox" name="maintenance_mode" <?= !empty($editGame['maintenance_mode']) ? 'checked' : '' ?>> Maintenance Mode</label>
          <label class="adm-check"><input type="checkbox" name="is_featured" <?= !empty($editGame['is_featured']) ? 'checked' : '' ?>> Featured / Hot</label>
          <label class="adm-check"><input type="checkbox" name="clear_image"> Clear Artwork (Use Fallback Card)</label>
          <select class="adm-select" name="image_fit" style="width:140px;">
            <option value="cover" <?= ($editGame['image_fit'] ?? 'cover') === 'cover' ? 'selected' : '' ?>>Fit: Cover</option>
            <option value="contain" <?= ($editGame['image_fit'] ?? '') === 'contain' ? 'selected' : '' ?>>Fit: Contain</option>
          </select>
        </div>
        <button type="submit" class="adm-btn adm-btn-green">Save Changes</button>
      </form>
    </div>
  <?php endif; ?>

  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Add New Game</h3>
      <span class="adm-meta-line">Existing 38 titles stay unchanged unless edited</span>
    </div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="game_create">
      <div class="adm-grid-3">
        <div class="adm-field"><label class="adm-label">Game Title *</label><input class="adm-input" type="text" name="title" required placeholder="e.g. Sweet Bonanza"></div>
        <div class="adm-field"><label class="adm-label">Provider Code *</label><input class="adm-input" type="text" name="provider_code" list="provList" required placeholder="JILI / PG / PP"></div>
        <div class="adm-field"><label class="adm-label">Provider Name</label><input class="adm-input" type="text" name="provider_name" placeholder="Optional full name"></div>
        <div class="adm-field"><label class="adm-label">Categories (comma-separated)</label><input class="adm-input" type="text" name="categories_text" value="Hot, Slots"></div>
        <div class="adm-field"><label class="adm-label">Sort Order</label><input class="adm-input" type="number" name="sort_order" min="1" value="<?= count($games) + 1 ?>"></div>
        <div class="adm-field"><label class="adm-label">External API Code</label><input class="adm-input" type="text" name="external_game_code" placeholder="Optional SKU"></div>
        <div class="adm-field"><label class="adm-label">Upload Logo / Thumbnail</label><input class="adm-input" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"></div>
        <div class="adm-field"><label class="adm-label">Or Artwork URL / Path</label><input class="adm-input" type="text" name="image_url" placeholder="assets/uploads/games/..."></div>
        <div class="adm-field"><label class="adm-label">Min / Max Demo Bet</label><div style="display:flex;gap:8px;"><input class="adm-input" type="number" name="demo_min_bet" min="1" value="10"><input class="adm-input" type="number" name="demo_max_bet" min="1" value="500"></div></div>
      </div>
      <datalist id="provList"><?php foreach ($provs as $p): ?><option value="<?= e($p['code']) ?>"><?= e($p['name']) ?></option><?php endforeach; ?></datalist>
      <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin:6px 0 12px;">
        <label class="adm-check"><input type="checkbox" name="is_active" checked> Enable immediately</label>
        <label class="adm-check"><input type="checkbox" name="demo_enabled" checked> Demo Enabled</label>
        <label class="adm-check"><input type="checkbox" name="maintenance_mode"> Maintenance</label>
        <label class="adm-check"><input type="checkbox" name="is_featured"> Mark as Hot</label>
      </div>
      <button type="submit" class="adm-btn adm-btn-green">Add Game</button>
    </form>
  </div>

  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Catalog Inventory (<?= count($games) ?>)</h3>
      <form method="get" style="display:flex;gap:8px;">
        <input type="hidden" name="mod" value="games">
        <input class="adm-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search title or provider..." style="width:220px;">
        <button type="submit" class="adm-btn adm-btn-dark adm-btn-sm">Filter</button>
      </form>
    </div>
    <div class="adm-table-wrap"><table class="adm-table">
      <thead><tr><th>Artwork</th><th>Pos</th><th>Title / Categories</th><th>Provider</th><th>Demo Range &amp; Mode</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
      <tbody><?php foreach ($games as $g):
        $img = trim((string) ($g['image_url'] ?? ''));
        $isDemo = !array_key_exists('demo_enabled', $g) || !empty($g['demo_enabled']);
        $isMaint = !empty($g['maintenance_mode']);
        $isOffUrl = (($g['demo_mode'] ?? 'original_demo') === 'official_url' && !empty($g['demo_launch_url']));
      ?>
        <tr>
          <td>
            <?php if ($img !== ''): ?>
              <img class="adm-thumb-sm" src="<?= e(admin_asset_url((string) $img)) ?>" alt="<?= e($g['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="adm-thumb-sm" style="display:flex;align-items:center;justify-content:center;font-size:10px;color:var(--adm-muted);">—</div>
            <?php endif; ?>
          </td>
          <td class="tabular"><strong>#<?= (int) $g['sort_order'] ?></strong><div class="adm-meta-line">R<?= (int) $g['row_num'] ?>C<?= (int) $g['col_num'] ?></div></td>
          <td><strong><?= e($g['title']) ?></strong><div class="adm-meta-line"><?= e(implode(' · ', (array) ($g['categories'] ?? []))) ?></div></td>
          <td><?= e($g['provider_code']) ?></td>
          <td>
            <div style="font-size:11.5px;font-weight:700;"><?= (int) ($g['demo_min_bet'] ?? 10) ?>–<?= (int) ($g['demo_max_bet'] ?? 500) ?> PTS</div>
            <div class="adm-meta-line"><?= $isOffUrl ? 'Official Demo URL' : 'Original Demo' ?></div>
          </td>
          <td style="white-space:nowrap;">
            <span class="adm-state <?= !empty($g['is_active']) ? 'ok' : 'bad' ?>"><?= !empty($g['is_active']) ? 'ON' : 'OFF' ?></span>
            <span class="adm-state <?= $isDemo ? 'ok' : 'muted' ?>"><?= $isDemo ? 'Demo ON' : 'Demo OFF' ?></span>
            <?php if ($isMaint): ?><span class="adm-state bad">Maint</span><?php endif; ?>
          </td>
          <td style="text-align:right;white-space:nowrap;">
            <form method="post" style="display:inline;">
              <?= csrf_field('admin') ?><input type="hidden" name="action" value="game_quick_toggle"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>"><input type="hidden" name="field" value="demo_enabled"><input type="hidden" name="value" value="<?= $isDemo ? '0' : '1' ?>">
              <button class="adm-btn adm-btn-dark adm-btn-sm" type="submit"><?= $isDemo ? 'Pause Demo' : 'Enable Demo' ?></button>
            </form>
            <form method="post" style="display:inline;">
              <?= csrf_field('admin') ?><input type="hidden" name="action" value="game_quick_toggle"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>"><input type="hidden" name="field" value="maintenance_mode"><input type="hidden" name="value" value="<?= $isMaint ? '0' : '1' ?>">
              <button class="adm-btn adm-btn-dark adm-btn-sm" type="submit"><?= $isMaint ? 'End Maint' : 'Maint' ?></button>
            </form>
            <a class="adm-btn adm-btn-green adm-btn-sm" href="../index.php?page=demo-game&id=<?= (int) $g['id'] ?>" target="_blank" rel="noopener">Play</a>
            <a class="adm-btn adm-btn-dark adm-btn-sm" href="?mod=games&edit_id=<?= (int) $g['id'] ?>">Edit</a>
            <?php if ($isOwner): ?>
              <form method="post" style="display:inline;" data-confirm="Permanently delete <?= e($g['title']) ?>?">
                <?= csrf_field('admin') ?><input type="hidden" name="action" value="game_delete"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                <button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>

<?php elseif ($mod === 'game-categories'):
  $cats = GameService::listCategories(false);
?>
  <div class="adm-card">
    <div class="adm-card-head"><h3>Add Game Category</h3></div>
    <form method="post" class="adm-grid-3">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="category_save">
      <div class="adm-field"><label class="adm-label">Category Name</label><input class="adm-input" type="text" name="label" required placeholder="e.g. Crash"></div>
      <div class="adm-field"><label class="adm-label">Slug (exact match)</label><input class="adm-input" type="text" name="slug" required placeholder="e.g. Crash"></div>
      <div class="adm-field"><label class="adm-label">Icon Symbol</label><input class="adm-input" type="text" name="icon" value="●" maxlength="6"></div>
      <div class="adm-field"><label class="adm-label">Sort Order</label><input class="adm-input" type="number" name="sort_order" value="<?= count($cats) + 1 ?>"></div>
      <div style="display:flex;align-items:center;gap:12px;">
        <label class="adm-check"><input type="checkbox" name="is_active" checked> Visible</label>
        <button type="submit" class="adm-btn adm-btn-green">Save Category</button>
      </div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Categories (<?= count($cats) ?>)</h3>
    <div class="adm-table-wrap"><table class="adm-table">
      <thead><tr><th>Order</th><th>Icon</th><th>Label</th><th>Slug</th><th>Status</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($cats as $c): ?>
        <tr>
          <td class="tabular"><?= (int) $c['sort_order'] ?></td>
          <td><?= e($c['icon'] ?? '●') ?></td>
          <td><strong><?= e($c['label']) ?></strong></td>
          <td><code><?= e($c['slug']) ?></code></td>
          <td><span class="adm-state <?= !empty($c['is_active']) ? 'ok' : 'muted' ?>"><?= !empty($c['is_active']) ? 'Active' : 'Hidden' ?></span></td>
          <td>
            <?php if ($isOwner): ?>
              <form method="post" style="display:inline;" data-confirm="Delete category <?= e($c['label']) ?>?">
                <?= csrf_field('admin') ?><input type="hidden" name="action" value="category_delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>

<?php elseif ($mod === 'game-providers'):
  $provs = GameService::listProviders();
  $adapterConfigs = ProviderService::listConfigs();
?>
  <div class="adm-page-head">
    <div>
      <h1>Game Providers &amp; Authorized API Adapters</h1>
      <p>13 official providers tracked honestly · API secrets stay strictly in server ENV vars (never stored in database/JSON)</p>
    </div>
  </div>
  <div class="adm-card">
    <h3>Add Game Provider</h3>
    <form method="post" class="adm-grid-3">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="provider_create">
      <div class="adm-field"><label class="adm-label">Provider Code</label><input class="adm-input" type="text" name="code" required placeholder="e.g. CQ9"></div>
      <div class="adm-field"><label class="adm-label">Provider Name</label><input class="adm-input" type="text" name="name" required placeholder="CQ9 Gaming"></div>
      <div style="display:flex;align-items:center;gap:12px;">
        <label class="adm-check"><input type="checkbox" name="is_active" checked> Enabled</label>
        <button type="submit" class="adm-btn adm-btn-green">Add Provider</button>
      </div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Game Providers (<?= count($provs) ?>)</h3>
    <div class="adm-table-wrap"><table class="adm-table">
      <thead><tr><th>Code</th><th>Name</th><th>Connection Status</th><th>ENV Secret</th><th>State</th><th>Actions</th></tr></thead>
      <tbody><?php foreach ($adapterConfigs as $p):
        $stCls = $p['connection_status'] === 'configured_unverified' ? 'warn' : ($p['connection_status'] === 'disabled' ? 'bad' : 'muted');
      ?>
        <tr>
          <td><strong><?= e($p['code']) ?></strong></td>
          <td><?= e($p['name']) ?></td>
          <td><span class="adm-state <?= $stCls ?>"><?= e($p['connection_label']) ?></span></td>
          <td class="adm-meta-line"><?= $p['env_secret_name'] !== '' ? ('<code>' . e($p['env_secret_name']) . '</code> · ' . ($p['env_secret_present'] ? 'SET' : 'MISSING')) : 'Not configured' ?></td>
          <td>
            <form method="post" style="display:inline;">
              <?= csrf_field('admin') ?><input type="hidden" name="action" value="provider_toggle"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <label class="adm-check"><input type="checkbox" name="is_active" <?= !empty($p['is_active']) ? 'checked' : '' ?> onchange="this.form.submit()"> <?= !empty($p['is_active']) ? 'Enabled' : 'Disabled' ?></label>
            </form>
          </td>
          <td>
            <?php if ($isOwner): ?>
              <form method="post" style="display:inline;" data-confirm="Delete provider <?= e($p['code']) ?>?">
                <?= csrf_field('admin') ?><input type="hidden" name="action" value="provider_delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
  <?php if ($isOwner): ?>
  <div class="adm-card">
    <h3>Configure Authorized Provider Adapter Metadata (Owner Only)</h3>
    <p class="adm-meta-line" style="margin:-4px 0 12px;">Enter only the HTTPS API endpoint and the server environment variable <strong>name</strong> (e.g. <code>JILI_API_SECRET</code>). Never paste raw secrets here.</p>
    <form method="post" class="adm-grid-3">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="provider_config_save">
      <div class="adm-field"><label class="adm-label">Provider</label>
        <select class="adm-select" name="provider_code"><?php foreach ($adapterConfigs as $pc): ?><option value="<?= e($pc['code']) ?>"><?= e($pc['code']) ?> — <?= e($pc['name']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="adm-field"><label class="adm-label">Authorized API Base URL (https://)</label><input class="adm-input" type="url" name="api_base_url" placeholder="https://api.authorized-provider.example"></div>
      <div class="adm-field"><label class="adm-label">Demo Launch Path</label><input class="adm-input" type="text" name="demo_launch_path" placeholder="/v1/demo/launch"></div>
      <div class="adm-field"><label class="adm-label">Server ENV Secret Name</label><input class="adm-input" type="text" name="env_secret_name" placeholder="e.g. JILI_API_SECRET"></div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <label class="adm-check"><input type="checkbox" name="sandbox_mode" checked> Sandbox / Demo Only</label>
        <label class="adm-check"><input type="checkbox" name="adapter_enabled"> Mark Adapter Ready</label>
      </div>
      <div style="display:flex;align-items:flex-end;"><button type="submit" class="adm-btn adm-btn-green">Save Adapter Config</button></div>
    </form>
  </div>
  <?php endif; ?>

<?php elseif ($mod === 'banners'):
  $banners = BannerService::listBanners('all', false);
?>
  <div class="adm-page-head">
    <div>
      <h1>Home Banners</h1>
      <p>Upload, reorder, link, hide, or delete banners displayed on the User Website carousel</p>
    </div>
  </div>
  <div class="adm-card">
    <h3>Add New Banner</h3>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="banner_create">
      <div class="adm-grid-3">
        <div class="adm-field"><label class="adm-label">Banner Title *</label><input class="adm-input" type="text" name="title" required placeholder="e.g. Weekend Bonus"></div>
        <div class="adm-field"><label class="adm-label">Placement</label><select class="adm-select" name="placement"><option value="home">Home Carousel</option><option value="promo">Promotions Page</option><option value="game">Game Highlight</option></select></div>
        <div class="adm-field"><label class="adm-label">Display Order</label><input class="adm-input" type="number" name="sort_order" min="0" value="<?= count($banners) + 1 ?>"></div>
        <div class="adm-field"><label class="adm-label">Upload Banner Image (JPG/PNG/WebP)</label><input class="adm-input" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"></div>
        <div class="adm-field"><label class="adm-label">Or Image URL / Path</label><input class="adm-input" type="text" name="image_url" placeholder="assets/images/..."></div>
        <div class="adm-field"><label class="adm-label">Click Link URL (optional)</label><input class="adm-input" type="text" name="link_url" placeholder="index.php?page=rewards"></div>
      </div>
      <div style="display:flex;gap:14px;align-items:center;">
        <label class="adm-check"><input type="checkbox" name="is_active" checked> Visible on website</label>
        <button type="submit" class="adm-btn adm-btn-green">Upload Banner</button>
      </div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Configured Banners (<?= count($banners) ?>)</h3>
    <?php if (empty($banners)): ?><div class="adm-empty">No banners configured yet.</div><?php else: ?>
      <?php foreach ($banners as $b): ?>
        <form method="post" enctype="multipart/form-data" class="adm-row-divider" style="display:grid;grid-template-columns:130px 1fr;gap:16px;align-items:start;">
          <?= csrf_field('admin') ?><input type="hidden" name="action" value="banner_update"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <div>
            <img class="adm-banner-sm" src="<?= e(admin_asset_url((string) $b['image_url'])) ?>" alt="<?= e($b['title']) ?>">
            <div class="adm-meta-line" style="margin-top:6px;"><?= e(ucfirst((string) $b['placement'])) ?> · Order <?= (int) $b['sort_order'] ?></div>
          </div>
          <div>
            <div class="adm-grid-3">
              <div class="adm-field"><label class="adm-label">Title</label><input class="adm-input" type="text" name="title" value="<?= e($b['title']) ?>" required></div>
              <div class="adm-field"><label class="adm-label">Placement</label><select class="adm-select" name="placement"><option value="home" <?= ($b['placement'] ?? '') === 'home' ? 'selected' : '' ?>>Home</option><option value="promo" <?= ($b['placement'] ?? '') === 'promo' ? 'selected' : '' ?>>Promo</option><option value="game" <?= ($b['placement'] ?? '') === 'game' ? 'selected' : '' ?>>Game</option></select></div>
              <div class="adm-field"><label class="adm-label">Display Order</label><input class="adm-input" type="number" name="sort_order" min="0" value="<?= (int) $b['sort_order'] ?>"></div>
              <div class="adm-field"><label class="adm-label">Link URL</label><input class="adm-input" type="text" name="link_url" value="<?= e($b['link_url'] ?? '') ?>"></div>
              <div class="adm-field"><label class="adm-label">Replace Image File</label><input class="adm-input" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"></div>
              <div class="adm-field"><label class="adm-label">Or Image Path / URL</label><input class="adm-input" type="text" name="image_url" value="<?= e($b['image_url']) ?>"></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
              <label class="adm-check"><input type="checkbox" name="is_active" <?= !empty($b['is_active']) ? 'checked' : '' ?>> Visible</label>
              <div style="display:flex;gap:8px;">
                <button type="submit" class="adm-btn adm-btn-green adm-btn-sm">Save Banner</button>
              </div>
            </div>
          </div>
        </form>
        <div style="text-align:right;margin-top:-6px;margin-bottom:8px;">
          <form method="post" style="display:inline;" data-confirm="Delete banner <?= e($b['title']) ?>?">
            <?= csrf_field('admin') ?><input type="hidden" name="action" value="banner_delete"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <button type="submit" class="adm-btn adm-btn-red adm-btn-sm">Delete Banner</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'media-library'):
  $games = GameService::listGames('all', '', false);
  $banners = BannerService::listBanners('all', false);
?>
  <div class="adm-card">
    <div class="adm-card-head"><h3>Home &amp; Promo Banners (<?= count($banners) ?>)</h3><a class="adm-btn adm-btn-dark adm-btn-sm" href="?mod=banners">Manage Banners</a></div>
    <div class="adm-media-grid">
      <?php foreach ($banners as $b): ?>
        <div class="adm-media-tile">
          <div class="adm-media-thumb"><img src="<?= e(admin_asset_url((string) $b['image_url'])) ?>" alt="<?= e($b['title']) ?>"></div>
          <div class="adm-media-info"><strong><?= e($b['title']) ?></strong><div class="adm-meta-line"><?= e($b['placement']) ?> · <?= !empty($b['is_active']) ? 'Visible' : 'Hidden' ?></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="adm-card">
    <div class="adm-card-head"><h3>Game Artwork &amp; Thumbnails (<?= count($games) ?>)</h3><a class="adm-btn adm-btn-dark adm-btn-sm" href="?mod=games">Edit Games</a></div>
    <div class="adm-media-grid">
      <?php foreach ($games as $g): $img = trim((string) ($g['image_url'] ?? '')); ?>
        <div class="adm-media-tile">
          <div class="adm-media-thumb" style="background:<?= e((string) ($g['fallback_bg'] ?? '#10201a')) ?>;">
            <?php if ($img !== ''): ?><img src="<?= e(admin_asset_url((string) $img)) ?>" alt="<?= e($g['title']) ?>" loading="lazy"><?php else: ?><span style="color:#fde047;font-size:11px;font-weight:700;">Fallback Card</span><?php endif; ?>
          </div>
          <div class="adm-media-info">
            <strong><?= e($g['title']) ?></strong>
            <div class="adm-meta-line"><?= e($g['provider_code']) ?> · <a href="?mod=games&edit_id=<?= (int) $g['id'] ?>">Replace</a></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

<?php elseif ($mod === 'daily-bonus'):
  $cfg = BonusService::dailyConfig();
  $stats = BonusService::dailyBonusStats();
  $logStatus = (string) ($_GET['status'] ?? 'all');
  $logSearch = (string) ($_GET['q'] ?? '');
  $logs = BonusService::listDailyBonusLogs($logStatus, $logSearch);
?>
  <div class="adm-kpis" style="margin-bottom:14px;">
    <div class="adm-kpi"><div class="adm-kpi-label">Total Daily Bonus Paid</div><div class="adm-kpi-val tabular">৳ <?= fmt_money($stats['total_paid']) ?></div><div class="adm-kpi-sub">Auto-credited to main wallets</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Successful Claims</div><div class="adm-kpi-val tabular"><?= (int) $stats['success_count'] ?></div><div class="adm-kpi-sub">Verified &amp; paid instantly</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Rejected Attempts</div><div class="adm-kpi-val tabular"><?= (int) $stats['rejected_count'] ?></div><div class="adm-kpi-sub">Blocked automatically by rules</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Paid Today (<?= e($stats['today']) ?>)</div><div class="adm-kpi-val tabular">৳ <?= fmt_money($stats['today_paid']) ?></div><div class="adm-kpi-sub"><?= (int) $stats['today_count'] ?> claim(s) today</div></div>
  </div>

  <div class="adm-card">
    <h3>Automatic Daily Bonus Configuration</h3>
    <p class="adm-meta-line" style="margin:-4px 0 12px;">Eligible claims credit the member's main wallet balance automatically with zero manual approval required.</p>
    <form method="post" class="adm-grid-2">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="daily_bonus_save">
      <div style="grid-column:1/-1;display:flex;gap:18px;flex-wrap:wrap;">
        <label class="adm-check"><input type="checkbox" name="enabled" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>> Enable Automatic Daily Bonus</label>
        <label class="adm-check"><input type="checkbox" name="require_deposit" <?= !empty($cfg['require_deposit']) ? 'checked' : '' ?>> Require approved deposit (&gt; 0 or Min Deposit)</label>
      </div>
      <div class="adm-field"><label class="adm-label">Cycle Amounts (comma-separated BDT)</label><input class="adm-input" type="text" name="amounts" value="<?= e(implode(', ', $cfg['amounts'])) ?>" required></div>
      <div class="adm-field"><label class="adm-label">Eligible Members Scope</label>
        <select class="adm-select" name="eligible_scope">
          <option value="all_active" <?= $cfg['eligible_scope'] === 'all_active' ? 'selected' : '' ?>>All Active Members</option>
          <option value="deposited" <?= $cfg['eligible_scope'] === 'deposited' ? 'selected' : '' ?>>Deposited Members Only</option>
          <option value="vip_min" <?= $cfg['eligible_scope'] === 'vip_min' ? 'selected' : '' ?>>VIP Level Requirement</option>
        </select>
      </div>
      <div class="adm-field"><label class="adm-label">Minimum Total Deposit (BDT, 0 = optional)</label><input class="adm-input" type="number" step="0.01" min="0" name="min_deposit" value="<?= e((string) $cfg['min_deposit']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Minimum VIP Level (0–20)</label><input class="adm-input" type="number" min="0" max="20" name="min_vip_level" value="<?= (int) $cfg['min_vip_level'] ?>"></div>
      <div class="adm-field"><label class="adm-label">Claim Window Start (HH:MM, optional)</label><input class="adm-input" type="text" name="claim_window_start" placeholder="09:00" value="<?= e((string) $cfg['claim_window_start']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Claim Window End (HH:MM, optional)</label><input class="adm-input" type="text" name="claim_window_end" placeholder="23:00" value="<?= e((string) $cfg['claim_window_end']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Cooldown Between Claims (Hours, 0 = calendar day only)</label><input class="adm-input" type="number" min="0" max="168" name="cooldown_hours" value="<?= (int) $cfg['cooldown_hours'] ?>"></div>
      <div class="adm-field"><label class="adm-label">Daily Reset Hour (0–23)</label><input class="adm-input" type="number" min="0" max="23" name="reset_hour" value="<?= (int) ($cfg['reset_hour'] ?? 0) ?>" required></div>
      <div class="adm-field"><label class="adm-label">Timezone</label><input class="adm-input" type="text" name="timezone" value="<?= e($cfg['timezone']) ?>" required></div>
      <div class="adm-field"><label class="adm-label">Campaign Start Date (optional, YYYY-MM-DD)</label><input class="adm-input" type="text" name="starts_at" placeholder="2026-01-01" value="<?= e((string) $cfg['starts_at']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Campaign End Date (optional, YYYY-MM-DD)</label><input class="adm-input" type="text" name="ends_at" placeholder="2027-12-31" value="<?= e((string) $cfg['ends_at']) ?>"></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Rules &amp; Instructions Text</label><textarea class="adm-textarea" name="rules"><?= e($cfg['rules']) ?></textarea></div>
      <div><button type="submit" class="adm-btn adm-btn-green">Save Automatic Bonus Rules</button></div>
    </form>
  </div>

  <div class="adm-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
      <h3 style="margin:0;">Daily Bonus History &amp; Attempt Logs (<?= count($logs) ?>)</h3>
      <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="hidden" name="mod" value="daily-bonus">
        <select class="adm-select" name="status" style="width:auto;">
          <option value="all" <?= $logStatus === 'all' ? 'selected' : '' ?>>All Attempts</option>
          <option value="approved" <?= $logStatus === 'approved' ? 'selected' : '' ?>>Credited Only</option>
          <option value="rejected" <?= $logStatus === 'rejected' ? 'selected' : '' ?>>Rejected Only</option>
        </select>
        <input class="adm-input" type="text" name="q" value="<?= e($logSearch) ?>" placeholder="Search account / date / reason" style="width:200px;">
        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit">Filter</button>
      </form>
    </div>
    <?php if (empty($logs)): ?><div class="adm-empty">No daily bonus attempts recorded yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>User</th><th>Date / Time</th><th>Day</th><th class="num">Amount</th><th class="num">Balance After</th><th>Rule Applied</th><th>Status</th><th>Reason</th></tr></thead>
        <tbody><?php foreach (array_slice($logs, 0, 150) as $l):
          $snap = is_array($l['rule_snapshot'] ?? null) ? $l['rule_snapshot'] : [];
          $ruleText = 'TZ: ' . ($snap['timezone'] ?? $cfg['timezone']);
          if (!empty($snap['min_deposit'])) $ruleText .= ' · Dep≥' . fmt_money($snap['min_deposit']);
          if (!empty($snap['min_vip_level'])) $ruleText .= ' · VIP≥' . (int) $snap['min_vip_level'];
          if (!empty($snap['cooldown_hours'])) $ruleText .= ' · CD:' . (int) $snap['cooldown_hours'] . 'h';
          $isOk = ($l['status'] ?? '') === 'approved';
        ?>
          <tr>
            <td><?= e($l['account_id'] ?? '') ?> (#<?= (int) ($l['user_id'] ?? 0) ?>)</td>
            <td class="tabular"><?= e($l['claim_date'] ?? '') ?><br><span class="adm-meta-line"><?= e($l['created_at'] ?? '') ?></span></td>
            <td>Day <?= (int) ($l['day_number'] ?? 1) ?></td>
            <td class="num"><?= $isOk ? '৳ ' . fmt_money($l['amount'] ?? 0) : '৳ 0.00' ?></td>
            <td class="num"><?= $l['balance_after'] !== null ? '৳ ' . fmt_money($l['balance_after']) : '—' ?></td>
            <td class="adm-meta-line"><?= e($ruleText) ?></td>
            <td><span class="adm-state <?= $isOk ? 'ok' : 'err' ?>"><?= $isOk ? 'Credited' : 'Rejected' ?></span></td>
            <td style="max-width:220px;font-size:12px;"><?= e((string) ($l['reason'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'rewards'):
  $promos = BonusService::listPromotions(false);
  $grants = BonusService::listAllRewardClaims();
?>
  <?php if ($isOwner): ?>
    <div class="adm-card">
      <h3>Grant Direct Bonus Reward (Owner Only)</h3>
      <form method="post" class="adm-grid-2" data-confirm="Credit bonus reward directly to user wallet?">
        <?= csrf_field('admin') ?><input type="hidden" name="action" value="reward_grant">
        <div class="adm-field"><label class="adm-label">User ID</label><input class="adm-input" type="number" name="user_id" required></div>
        <div class="adm-field"><label class="adm-label">Amount (BDT)</label><input class="adm-input" type="number" step="0.01" min="0.01" name="amount" required></div>
        <div class="adm-field"><label class="adm-label">Title</label><input class="adm-input" type="text" name="title" required placeholder="Event Reward"></div>
        <div class="adm-field"><label class="adm-label">Note</label><input class="adm-input" type="text" name="note"></div>
        <div><button type="submit" class="adm-btn adm-btn-gold">Credit Reward</button></div>
      </form>
    </div>
  <?php endif; ?>
  <div class="adm-card">
    <h3>Publish Promotion</h3>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="promo_create">
      <div class="adm-grid-2">
        <div class="adm-field"><label class="adm-label">Title</label><input class="adm-input" type="text" name="title" required></div>
        <div class="adm-field"><label class="adm-label">Display Reward Amount</label><input class="adm-input" type="number" step="0.01" name="reward_amount" value="0"></div>
      </div>
      <div class="adm-field"><label class="adm-label">Description</label><textarea class="adm-textarea" name="description" required></textarea></div>
      <label class="adm-check" style="margin-bottom:10px;"><input type="checkbox" name="is_active" checked> Active</label>
      <div><button type="submit" class="adm-btn adm-btn-green">Publish Promotion</button></div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Promotions (<?= count($promos) ?>) · Reward Grants (<?= count($grants) ?>)</h3>
    <?php if (empty($promos)): ?><div class="adm-empty">No promotions published yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Title</th><th class="num">Amount</th><th>Status</th><th>Action</th></tr></thead>
        <tbody><?php foreach ($promos as $p): ?>
          <tr>
            <td><strong><?= e($p['title']) ?></strong></td>
            <td class="num">৳ <?= fmt_money($p['reward_amount']) ?></td>
            <td><span class="adm-state <?= !empty($p['is_active']) ? 'ok' : 'muted' ?>"><?= !empty($p['is_active']) ? 'Active' : 'Off' ?></span></td>
            <td><form method="post" style="display:inline;" data-confirm="Delete this promotion?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="promo_delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'vip'):
  $vc = VipService::config();
  $reqs = VipService::listUpgradeRequests();
?>
  <div class="adm-card">
    <h3>VIP Rules &amp; Tiers</h3>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="vip_config_save">
      <div style="margin-bottom:12px;"><label class="adm-check"><input type="checkbox" name="enabled" <?= !empty($vc['enabled']) ? 'checked' : '' ?>> Enable VIP Program</label></div>
      <div class="adm-field" style="max-width:260px;"><label class="adm-label">Unlock Period Days</label><input class="adm-input" type="number" name="unlock_period_days" value="<?= (int) $vc['unlock_period_days'] ?>"></div>
      <div class="adm-field"><label class="adm-label">VIP Rules</label><textarea class="adm-textarea" name="rules"><?= e($vc['rules']) ?></textarea></div>
      <div class="adm-field"><label class="adm-label">Levels JSON</label><textarea class="adm-textarea" name="levels_json" style="font-family:monospace;min-height:110px;"><?= e(json_encode($vc['levels'], JSON_PRETTY_PRINT)) ?></textarea></div>
      <button type="submit" class="adm-btn adm-btn-green">Save VIP Config</button>
    </form>
  </div>
  <div class="adm-card">
    <h3>Assign User VIP Level / Pay Salary</h3>
    <form method="post" class="adm-grid-2">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="vip_set_user">
      <div class="adm-field"><label class="adm-label">User ID</label><input class="adm-input" type="number" name="user_id" required></div>
      <div class="adm-field"><label class="adm-label">New VIP Level</label><input class="adm-input" type="number" min="0" max="20" name="vip_level" required></div>
      <div class="adm-field"><label class="adm-label">Salary Bonus (BDT)</label><input class="adm-input" type="number" step="0.01" min="0" name="salary_bonus" value="0"></div>
      <div class="adm-field"><label class="adm-label">Note</label><input class="adm-input" type="text" name="note"></div>
      <div><button type="submit" class="adm-btn adm-btn-gold">Update VIP</button></div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Upgrade Requests</h3>
    <?php if (empty($reqs)): ?><div class="adm-empty">No upgrade requests yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>User</th><th>Transition</th><th class="num">Deposit / Bet</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($reqs as $r): ?>
          <tr><td><?= e($r['account_id']) ?> (#<?= (int) $r['user_id'] ?>)</td><td>VIP<?= (int) $r['from_level'] ?> &rarr; VIP<?= (int) $r['to_level'] ?></td><td class="num">৳ <?= fmt_money($r['total_deposit']) ?> / ৳ <?= fmt_money($r['total_bet']) ?></td><td><span class="adm-state warn"><?= e(ucfirst((string) $r['status'])) ?></span></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'referral'):
  $rc = ReferralService::config();
  $refs = ReferralService::listAllReferrals();
?>
  <div class="adm-card">
    <h3>Referral Program Settings</h3>
    <form method="post" class="adm-grid-2">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="referral_config_save">
      <div style="grid-column:1/-1;"><label class="adm-check"><input type="checkbox" name="enabled" <?= !empty($rc['enabled']) ? 'checked' : '' ?>> Enable Referral Program</label></div>
      <div class="adm-field"><label class="adm-label">Invite Reward (BDT)</label><input class="adm-input" type="number" step="0.01" name="invite_reward_amount" value="<?= e((string) $rc['invite_reward_amount']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Min Valid Deposit (BDT)</label><input class="adm-input" type="number" step="0.01" name="min_valid_deposit" value="<?= e((string) $rc['min_valid_deposit']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Deposit Rebate %</label><input class="adm-input" type="number" step="0.01" name="deposit_rebate_pct" value="<?= e((string) $rc['deposit_rebate_pct']) ?>"></div>
      <div class="adm-field"><label class="adm-label">Betting Rebate %</label><input class="adm-input" type="number" step="0.01" name="betting_rebate_pct" value="<?= e((string) $rc['betting_rebate_pct']) ?>"></div>
      <div class="adm-field" style="grid-column:1/-1;"><label class="adm-label">Rules</label><textarea class="adm-textarea" name="rules"><?= e($rc['rules']) ?></textarea></div>
      <div><button type="submit" class="adm-btn adm-btn-green">Save Referral Rules</button></div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Credit Referral Reward</h3>
    <form method="post" class="adm-grid-2">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="referral_reward_credit">
      <div class="adm-field"><label class="adm-label">Referrer User ID</label><input class="adm-input" type="number" name="referrer_id" required></div>
      <div class="adm-field"><label class="adm-label">Type</label><select class="adm-select" name="reward_type"><option value="invite">Invite Reward</option><option value="deposit_rebate">Deposit Rebate</option><option value="betting_rebate">Betting Rebate</option></select></div>
      <div class="adm-field"><label class="adm-label">Amount (BDT)</label><input class="adm-input" type="number" step="0.01" min="0.01" name="amount" required></div>
      <div class="adm-field"><label class="adm-label">Note</label><input class="adm-input" type="text" name="note"></div>
      <div><button type="submit" class="adm-btn adm-btn-gold">Credit Reward</button></div>
    </form>
  </div>
  <div class="adm-card">
    <h3>Referral Registrations (<?= count($refs) ?>)</h3>
    <?php if (empty($refs)): ?><div class="adm-empty">No referral records yet.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Referrer</th><th>Invitee</th><th class="num">First Deposit</th><th>Status</th><th>Date</th></tr></thead>
        <tbody><?php foreach ($refs as $r): ?>
          <tr><td>#<?= (int) $r['referrer_id'] ?></td><td><?= e($r['invitee_mask']) ?></td><td class="num">৳ <?= fmt_money($r['first_deposit_amount']) ?></td><td><span class="adm-state <?= $r['status'] === 'qualified' ? 'ok' : 'warn' ?>"><?= e(ucfirst((string) $r['status'])) ?></span></td><td class="tabular"><?= e($r['registered_date']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'betting-records'):
  $bets = GameService::listAllBettingRecords((string) ($_GET['q'] ?? ''));
?>
  <div class="adm-card">
    <h3>Betting Records (Read-Only from Aggregator Feed)</h3>
    <?php if (empty($bets)): ?><div class="adm-empty">No betting records yet. Live sync requires a connected Game Aggregator API.</div><?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Round</th><th>User</th><th>Game</th><th class="num">Bet</th><th class="num">Win/Loss</th><th>Date</th></tr></thead>
        <tbody><?php foreach ($bets as $b): ?>
          <tr><td><?= e($b['round_id']) ?></td><td>#<?= (int) $b['user_id'] ?></td><td><?= e($b['game_title']) ?></td><td class="num">৳ <?= fmt_money($b['bet_amount']) ?></td><td class="num">৳ <?= fmt_money($b['win_loss']) ?></td><td class="tabular"><?= e($b['bet_date']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($mod === 'jackpot'):
  $jpCfg = JackpotService::config();
  $jpStatus = (string) ($_GET['status'] ?? 'all');
  $jpClaims = JackpotService::listClaims($jpStatus, (string) ($_GET['q'] ?? ''));
  $jpPending = count(JackpotService::listClaims('pending'));
  $jpApproved = count(JackpotService::listClaims('approved'));
?>
  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Jackpot Campaign Management</h3>
      <span class="adm-state warn">Live Provider Jackpot API: Not Connected</span>
    </div>
    <p class="adm-meta-line" style="margin-bottom:14px;">
      Displayed prize pool text is strictly Admin-configured (leave blank to show <strong>—</strong>). Claims are validated server-side against approved deposits, betting totals, VIP level, account status, campaign dates, claim cap, and duplicate lock.
    </p>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field('admin') ?>
      <input type="hidden" name="action" value="jackpot_config_save">
      <div class="adm-grid-3" style="margin-bottom:12px;">
        <div class="adm-field">
          <label class="adm-label">Campaign Title</label>
          <input class="adm-input" type="text" name="title" value="<?= e($jpCfg['title']) ?>" required maxlength="80">
        </div>
        <div class="adm-field">
          <label class="adm-label">Campaign ID (change to start a new round)</label>
          <input class="adm-input" type="text" name="campaign_id" value="<?= e($jpCfg['campaign_id']) ?>" required maxlength="64" pattern="[a-zA-Z0-9_-]+">
        </div>
        <div class="adm-field">
          <label class="adm-label">Claim Mode</label>
          <select class="adm-select" name="claim_mode">
            <option value="manual_review" <?= $jpCfg['claim_mode'] === 'manual_review' ? 'selected' : '' ?>>Manual Review (Admin Approval Required)</option>
            <option value="instant_eligible" <?= $jpCfg['claim_mode'] === 'instant_eligible' ? 'selected' : '' ?>>Instant Eligible (Auto-Credit Verified Users)</option>
            <option value="disabled" <?= $jpCfg['claim_mode'] === 'disabled' ? 'selected' : '' ?>>Disabled (Display Only)</option>
          </select>
        </div>
      </div>

      <div class="adm-grid-4" style="margin-bottom:12px;">
        <div class="adm-field">
          <label class="adm-label">Prize Pool Display (blank = —)</label>
          <input class="adm-input" type="text" name="prize_pool_display" value="<?= e($jpCfg['prize_pool_display']) ?>" placeholder="e.g. ৳ 100,000">
        </div>
        <div class="adm-field">
          <label class="adm-label">Claimable Reward (BDT)</label>
          <input class="adm-input" type="number" step="0.01" min="0" name="reward_amount" value="<?= e((string) $jpCfg['reward_amount']) ?>">
        </div>
        <div class="adm-field">
          <label class="adm-label">Max Total Claims (0 = unlimited)</label>
          <input class="adm-input" type="number" min="0" name="max_claims" value="<?= (int) $jpCfg['max_claims'] ?>">
        </div>
        <div class="adm-field" style="display:flex;align-items:flex-end;padding-bottom:6px;">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;font-weight:600;">
            <input type="checkbox" name="enabled" value="1" <?= !empty($jpCfg['enabled']) ? 'checked' : '' ?>>
            Enable Jackpot on Website
          </label>
        </div>
      </div>

      <div class="adm-grid-3" style="margin-bottom:12px;">
        <div class="adm-field">
          <label class="adm-label">Min Approved Deposit (BDT)</label>
          <input class="adm-input" type="number" step="0.01" min="0" name="min_deposit" value="<?= e((string) $jpCfg['min_deposit']) ?>">
        </div>
        <div class="adm-field">
          <label class="adm-label">Min Verified Bet Total (BDT)</label>
          <input class="adm-input" type="number" step="0.01" min="0" name="min_bet" value="<?= e((string) $jpCfg['min_bet']) ?>">
        </div>
        <div class="adm-field">
          <label class="adm-label">Min VIP Level</label>
          <input class="adm-input" type="number" min="0" max="20" name="min_vip_level" value="<?= (int) $jpCfg['min_vip_level'] ?>">
        </div>
      </div>

      <div class="adm-grid-2" style="margin-bottom:12px;">
        <div class="adm-field">
          <label class="adm-label">Start Date/Time (YYYY-MM-DD HH:MM, optional)</label>
          <input class="adm-input" type="text" name="starts_at" value="<?= e($jpCfg['starts_at']) ?>" placeholder="2026-12-01 00:00">
        </div>
        <div class="adm-field">
          <label class="adm-label">End Date/Time (YYYY-MM-DD HH:MM, optional)</label>
          <input class="adm-input" type="text" name="ends_at" value="<?= e($jpCfg['ends_at']) ?>" placeholder="2026-12-31 23:59">
        </div>
      </div>

      <div class="adm-row-divider adm-grid-2" style="margin-bottom:12px;">
        <div class="adm-field">
          <label class="adm-label">Jackpot Logo Artwork</label>
          <div style="background:#052e16;border:1px solid rgba(250,204,21,0.35);border-radius:10px;padding:10px;text-align:center;margin-bottom:8px;">
            <img src="<?= e(admin_asset_url($jpCfg['logo_url'])) ?>" alt="Jackpot Logo" style="max-height:72px;width:auto;max-width:100%;object-fit:contain;">
          </div>
          <input class="adm-input" type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
          <input class="adm-input" type="text" name="logo_url" value="<?= e($jpCfg['logo_url']) ?>" placeholder="assets/images/jackpot/jackpot_logo.svg">
          <label style="display:flex;align-items:center;gap:6px;margin-top:6px;font-size:12px;color:var(--adm-muted);cursor:pointer;">
            <input type="checkbox" name="restore_default_logo" value="1"> Restore default JACKPOT logo artwork
          </label>
        </div>
        <div class="adm-field">
          <label class="adm-label">Optional Jackpot Page Banner</label>
          <?php if ($jpCfg['banner_url'] !== ''): ?>
            <img class="adm-banner-sm" src="<?= e(admin_asset_url($jpCfg['banner_url'])) ?>" alt="Jackpot Banner" style="margin-bottom:8px;">
          <?php else: ?>
            <div class="adm-meta-line" style="padding:18px 10px;border:1px dashed var(--adm-border);border-radius:8px;text-align:center;margin-bottom:8px;">No banner uploaded</div>
          <?php endif; ?>
          <input class="adm-input" type="file" name="banner_file" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
          <input class="adm-input" type="text" name="banner_url" value="<?= e($jpCfg['banner_url']) ?>" placeholder="Optional https:// or assets/ path">
          <?php if ($jpCfg['banner_url'] !== ''): ?>
            <label style="display:flex;align-items:center;gap:6px;margin-top:6px;font-size:12px;color:var(--adm-muted);cursor:pointer;">
              <input type="checkbox" name="clear_banner" value="1"> Remove banner
            </label>
          <?php endif; ?>
        </div>
      </div>

      <div class="adm-field" style="margin-bottom:10px;">
        <label class="adm-label">Description</label>
        <textarea class="adm-textarea" name="description" rows="2"><?= e($jpCfg['description']) ?></textarea>
      </div>
      <div class="adm-field" style="margin-bottom:14px;">
        <label class="adm-label">Campaign Rules (shown on Jackpot page)</label>
        <textarea class="adm-textarea" name="rules" rows="4"><?= e($jpCfg['rules']) ?></textarea>
      </div>
      <button type="submit" class="adm-btn adm-btn-green">Save Jackpot Configuration</button>
    </form>
  </div>

  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Jackpot Claims Queue (Pending: <?= $jpPending ?> · Approved: <?= $jpApproved ?>)</h3>
      <div class="adm-seg">
        <?php foreach (['all', 'pending', 'approved', 'rejected'] as $s): ?>
          <a class="<?= $jpStatus === $s ? 'active' : '' ?>" href="?mod=jackpot&status=<?= $s ?>"><?= ucfirst($s) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (empty($jpClaims)): ?>
      <div class="adm-empty">No Jackpot claims recorded yet.</div>
    <?php else: ?>
      <div class="adm-table-wrap"><table class="adm-table">
        <thead><tr><th>Claim / User</th><th>Campaign</th><th>Eligibility Snapshot</th><th class="num">Reward</th><th>Status</th><th>Action</th></tr></thead>
        <tbody><?php foreach ($jpClaims as $jc): $js = (string) ($jc['status'] ?? 'pending'); ?>
          <tr>
            <td><strong>#<?= (int) $jc['id'] ?> · <?= e($jc['account_id']) ?></strong><div class="adm-meta-line"><?= e($jc['created_at']) ?></div></td>
            <td><?= e($jc['campaign_title']) ?><div class="adm-meta-line"><code><?= e($jc['campaign_id']) ?></code></div></td>
            <td class="adm-meta-line">Dep: ৳<?= fmt_money($jc['snapshot_deposit'] ?? 0) ?> · Bet: ৳<?= fmt_money($jc['snapshot_bet'] ?? 0) ?> · VIP<?= (int) ($jc['snapshot_vip'] ?? 0) ?></td>
            <td class="num">৳ <?= fmt_money($jc['amount']) ?></td>
            <td><span class="adm-state <?= $js === 'approved' ? 'ok' : ($js === 'pending' ? 'warn' : 'bad') ?>"><?= e(ucfirst($js)) ?></span></td>
            <td>
              <?php if ($js === 'pending'): ?>
                <form method="post" style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;margin-bottom:4px;" data-lock-submit data-confirm="Approve Jackpot claim and credit user wallet?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="jackpot_claim_approve"><input type="hidden" name="id" value="<?= (int) $jc['id'] ?>"><input class="adm-input" type="text" name="note" value="Verified &amp; Approved" style="width:120px;padding:4px 6px;font-size:11px;"><button class="adm-btn adm-btn-green adm-btn-sm" type="submit">Approve</button></form>
                <form method="post" style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;" data-lock-submit data-confirm="Reject this Jackpot claim?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="jackpot_claim_reject"><input type="hidden" name="id" value="<?= (int) $jc['id'] ?>"><input class="adm-input" type="text" name="note" value="Ineligible" style="width:120px;padding:4px 6px;font-size:11px;"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Reject</button></form>
              <?php else: ?><span class="adm-meta-line"><?= e($jc['admin_note'] ?: 'Processed') ?></span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
<?php elseif ($mod === 'compliance'):
  $jurisdictions = ComplianceService::listJurisdictions();
  $latestRecon = ComplianceService::reconciliationSnapshot(false);
  $reconHistory = ComplianceService::listReconciliationSnapshots(8);
  $gateSample = ComplianceService::canProcessRealMoneyWagering(0, 'BD');
?>
  <div class="adm-page-head">
    <div>
      <h1>Compliance, Licensing &amp; Financial Separation</h1>
      <p>All real-money wagering endpoints are strictly <strong>DISABLED by default</strong>. Zero fake licenses or fake KYC approvals.</p>
    </div>
    <form method="post">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="reconciliation_run">
      <button type="submit" class="adm-btn adm-btn-gold">Record Reconciliation Snapshot</button>
    </form>
  </div>

  <div class="adm-kpis" style="margin-bottom:14px;">
    <div class="adm-kpi"><div class="adm-kpi-label">Real-Money Wagering</div><div class="adm-kpi-val" style="color:#f87171;"><?= ComplianceService::globalRealMoneyEnabled() ? 'ENV ON' : 'DISABLED' ?></div><div class="adm-kpi-sub">api/real-bet.php returns 403</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">KYC / AML Adapter</div><div class="adm-kpi-val" style="color:#facc15;">DISABLED</div><div class="adm-kpi-sub">Interface stub ready</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Age Verification</div><div class="adm-kpi-val" style="color:#facc15;">DISABLED</div><div class="adm-kpi-sub">Minimum 18+ stub ready</div></div>
    <div class="adm-kpi"><div class="adm-kpi-label">Wallet Isolation</div><div class="adm-kpi-val" style="color:#4ade80;">ISOLATED</div><div class="adm-kpi-sub">Real BDT ≠ Demo PTS</div></div>
  </div>

  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Real vs Virtual Demo Financial Reconciliation</h3>
      <span class="adm-state ok"><?= e($latestRecon['isolation_status']) ?></span>
    </div>
    <div class="adm-grid-3">
      <div><span class="adm-label">Real Member Wallets</span><strong class="tabular" style="font-size:18px;"><?= (int) $latestRecon['real_wallet_count'] ?> (৳ <?= fmt_money($latestRecon['real_available_total']) ?>)</strong><div class="adm-meta-line">Held: ৳ <?= fmt_money($latestRecon['real_held_total']) ?> · Tx: <?= (int) $latestRecon['real_tx_count'] ?></div></div>
      <div><span class="adm-label">Approved Real Deposits / Withdrawals</span><strong class="tabular" style="font-size:16px;">৳ <?= fmt_money($latestRecon['real_approved_deposits']) ?> / ৳ <?= fmt_money($latestRecon['real_approved_withdrawals']) ?></strong><div class="adm-meta-line">Never touched by Demo games</div></div>
      <div><span class="adm-label">Isolated Demo Wallets (PTS)</span><strong class="tabular" style="font-size:18px;"><?= (int) $latestRecon['demo_wallet_count'] ?> (<?= fmt_money($latestRecon['demo_virtual_pts_total']) ?> PTS)</strong><div class="adm-meta-line">Rounds: <?= (int) $latestRecon['demo_rounds_total'] ?> · Zero real value</div></div>
    </div>
  </div>

  <div class="adm-card">
    <h3>Jurisdiction &amp; Licensing Registry</h3>
    <div class="adm-table-wrap"><table class="adm-table">
      <thead><tr><th>Country</th><th>Status</th><th>Real-Money</th><th>License Authority / Ref</th><th>Min Age</th><th>Notes</th></tr></thead>
      <tbody><?php foreach ($jurisdictions as $j): ?>
        <tr>
          <td><strong><?= e($j['country_code']) ?></strong> — <?= e($j['country_name']) ?></td>
          <td><span class="adm-state <?= !empty($j['real_money_enabled']) ? 'warn' : 'bad' ?>"><?= e($j['status']) ?></span></td>
          <td><?= !empty($j['real_money_enabled']) ? 'Enabled' : 'DISABLED' ?></td>
          <td class="adm-meta-line"><?= ($j['license_reference'] ?? '') !== '' ? (e($j['license_authority']) . ' · <code>' . e($j['license_reference']) . '</code>') : 'Unlicensed (None)' ?></td>
          <td><?= (int) ($j['min_age'] ?? 18) ?>+</td>
          <td style="max-width:260px;font-size:12px;"><?= e($j['notes'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>

  <div class="adm-card">
    <h3>Update Jurisdiction Compliance Record</h3>
    <form method="post" class="adm-grid-3">
      <?= csrf_field('admin') ?><input type="hidden" name="action" value="jurisdiction_save">
      <div class="adm-field"><label class="adm-label">Country Code (ISO-2)</label><input class="adm-input" type="text" name="country_code" maxlength="2" required placeholder="e.g. BD"></div>
      <div class="adm-field"><label class="adm-label">Country Name</label><input class="adm-input" type="text" name="country_name" required placeholder="Bangladesh"></div>
      <div class="adm-field"><label class="adm-label">Minimum Age</label><input class="adm-input" type="number" name="min_age" min="18" max="25" value="18"></div>
      <div class="adm-field"><label class="adm-label">License Authority (if licensed)</label><input class="adm-input" type="text" name="license_authority" placeholder="Leave blank if unlicensed"></div>
      <div class="adm-field"><label class="adm-label">License Reference (if licensed)</label><input class="adm-input" type="text" name="license_reference" placeholder="Leave blank if unlicensed"></div>
      <div class="adm-field"><label class="adm-label">Notes</label><input class="adm-input" type="text" name="notes" placeholder="Compliance notes"></div>
      <div style="grid-column:1/-1;display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
        <label class="adm-check"><input type="checkbox" name="real_money_enabled"> Enable Real-Money (Locked OFF for BD &amp; without ENV flag + real license)</label>
        <button type="submit" class="adm-btn adm-btn-green">Save Compliance Record</button>
      </div>
    </form>
  </div>

  <div class="adm-card">
    <h3>Compliance Gate Check (Bangladesh Default)</h3>
    <ul style="margin:6px 0 0;padding-left:18px;font-size:12.5px;color:var(--adm-muted);line-height:1.6;">
      <?php foreach ($gateSample['reasons'] as $rs): ?><li><?= e($rs) ?></li><?php endforeach; ?>
    </ul>
  </div>

  <?php if (!empty($reconHistory)): ?>
  <div class="adm-card">
    <h3>Saved Reconciliation Snapshots (<?= count($reconHistory) ?>)</h3>
    <div class="adm-table-wrap"><table class="adm-table">
      <thead><tr><th>Checked At</th><th class="num">Real Bal</th><th class="num">Real Tx</th><th class="num">Demo PTS</th><th class="num">Demo Rounds</th><th>Status</th></tr></thead>
      <tbody><?php foreach ($reconHistory as $rh): ?>
        <tr>
          <td class="tabular"><?= e($rh['checked_at'] ?? '') ?></td>
          <td class="num">৳ <?= fmt_money($rh['real_available_total'] ?? 0) ?></td>
          <td class="num"><?= (int) ($rh['real_tx_count'] ?? 0) ?></td>
          <td class="num"><?= fmt_money($rh['demo_virtual_pts_total'] ?? 0) ?></td>
          <td class="num"><?= (int) ($rh['demo_rounds_total'] ?? 0) ?></td>
          <td><span class="adm-state ok"><?= e($rh['isolation_status'] ?? 'strictly_isolated') ?></span></td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
  <?php endif; ?>
<?php endif; ?>
