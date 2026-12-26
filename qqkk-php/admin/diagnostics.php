<?php
declare(strict_types=1);

/**
 * QQKK Temporary Production Diagnostics (Owner Admin ONLY)
 *
 * Security:
 * - Strictly requires isolated QQKK_ADMIN_SESS + role === 'owner'.
 * - Never exposes passwords, DB credentials, session IDs, tokens, or raw .env values.
 * - Never calls phpinfo().
 * - Writes a secret-free summary to storage/logs/diagnostics.log (protected by .htaccess).
 * - REMOVE THIS FILE from public_html/admin/diagnostics.php once live verification is complete.
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$admin = require_admin_page();
if (($admin['role'] ?? '') !== 'owner') {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden — QQKK Admin</title><link rel="stylesheet" href="' . e(asset_url('assets/css/admin.css')) . '"></head>';
    echo '<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;"><div class="adm-card" style="max-width:440px;text-align:center;">';
    echo '<h2 style="margin:0 0 8px;color:#f87171;">403 Forbidden</h2>';
    echo '<p style="margin:0 0 16px;color:var(--adm-muted);">Only the Owner Admin can run production diagnostics.</p>';
    echo '<a class="adm-btn adm-btn-green" href="index.php?mod=dashboard">Back to Dashboard</a></div></body></html>';
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow');

$results = [];
$counts = ['PASS' => 0, 'WARNING' => 0, 'FAIL' => 0];

$add = static function (string $group, string $check, string $status, string $detail) use (&$results, &$counts): void {
    $st = in_array($status, ['PASS', 'WARNING', 'FAIL'], true) ? $status : 'WARNING';
    $counts[$st]++;
    $results[] = [
        'group' => $group,
        'check' => $check,
        'status' => $st,
        'detail' => $detail,
    ];
};

/**
 * Case-sensitive file check under BASE_PATH (catches Linux filename casing issues).
 */
$checkDiskAsset = static function (string $relPath): array {
    $norm = qqkk_normalize_asset_path($relPath);
    if ($norm === '' || str_contains($norm, '..') || str_contains($norm, "\0")) {
        return ['ok' => false, 'reason' => 'invalid_path', 'norm' => $norm, 'bytes' => 0];
    }
    if (preg_match('#^https?://#i', $norm) === 1) {
        return ['ok' => true, 'reason' => 'external_url', 'norm' => $norm, 'bytes' => 0];
    }
    $segments = explode('/', $norm);
    $cur = BASE_PATH;
    foreach ($segments as $seg) {
        if ($seg === '' || $seg === '.') {
            continue;
        }
        $entries = @scandir($cur);
        if (!is_array($entries)) {
            return ['ok' => false, 'reason' => 'dir_unreadable', 'norm' => $norm, 'bytes' => 0];
        }
        if (!in_array($seg, $entries, true)) {
            $lowerMap = array_map('strtolower', $entries);
            $reason = in_array(strtolower($seg), $lowerMap, true) ? 'case_mismatch' : 'missing_file';
            return ['ok' => false, 'reason' => $reason, 'norm' => $norm, 'bytes' => 0];
        }
        $cur .= '/' . $seg;
    }
    if (!is_file($cur)) {
        return ['ok' => false, 'reason' => 'not_a_file', 'norm' => $norm, 'bytes' => 0];
    }
    if (!is_readable($cur)) {
        return ['ok' => false, 'reason' => 'unreadable', 'norm' => $norm, 'bytes' => 0];
    }
    return ['ok' => true, 'reason' => 'ok', 'norm' => $norm, 'bytes' => (int) (@filesize($cur) ?: 0)];
};

// ===== 1. PHP RUNTIME & EXTENSIONS =====
$phpVer = PHP_VERSION;
$add('PHP Runtime', 'PHP Version (>= 8.2.0)', version_compare($phpVer, '8.2.0', '>=') ? 'PASS' : 'FAIL', 'Running PHP ' . $phpVer . ' (' . PHP_SAPI . ')');

foreach (['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'json', 'session', 'ctype'] as $ext) {
    $loaded = extension_loaded($ext);
    $required = in_array($ext, ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'json', 'session'], true);
    $add('PHP Extensions', 'ext-' . $ext, $loaded ? 'PASS' : ($required ? 'FAIL' : 'WARNING'), $loaded ? 'Loaded' : 'Not loaded');
}

$displayErr = strtolower((string) ini_get('display_errors'));
$displayErrOff = in_array($displayErr, ['', '0', 'off', 'false', 'none'], true);
$add('PHP Runtime', 'display_errors disabled', $displayErrOff ? 'PASS' : 'WARNING', $displayErrOff ? 'Off (safe for production)' : 'On (disable in production php.ini)');

$openBasedir = trim((string) ini_get('open_basedir'));
$add('PHP Runtime', 'open_basedir restriction', $openBasedir === '' ? 'PASS' : 'WARNING', $openBasedir === '' ? 'None' : 'Active (ensure storage/ and uploads/ remain inside allowed path)');

$sessPath = trim((string) ini_get('session.save_path'));
if (str_contains($sessPath, ';')) {
    $parts = explode(';', $sessPath);
    $sessPath = (string) end($parts);
}
$sessOk = ($sessPath !== '' && @is_dir($sessPath) && @is_writable($sessPath));
$add('PHP Runtime', 'Session save path writable', $sessOk ? 'PASS' : 'FAIL', $sessOk ? 'Writable' : 'Not writable (check storage/sessions/ permissions)');

// ===== 2. ENVIRONMENT & CONFIG (SECRET-FREE) =====
$envLoaded = defined('QQKK_ENV_LOADED') && QQKK_ENV_LOADED === true;
$add('Configuration', '.env file loaded', $envLoaded ? 'PASS' : 'FAIL', $envLoaded ? 'Loaded' : 'Not found in public_html/.env or config/.env');
$add('Configuration', 'APP_URL setting', APP_URL === 'https://qqkk0.sbs' ? 'PASS' : 'WARNING', APP_URL !== '' ? APP_URL : '(empty)');
$isHttps = qqkk_is_https();
$add('Configuration', 'Current request HTTPS', $isHttps ? 'PASS' : 'WARNING', $isHttps ? 'HTTPS detected' : 'Non-HTTPS request detected (enable SSL & HTTPS redirect)');
$add('Configuration', 'DB_ENABLED flag', DB_ENABLED ? 'PASS' : 'FAIL', DB_ENABLED ? 'true' : 'false');
$cfgDiag = MysqlStorage::diagnoseConfig();
$add('Configuration', 'MySQL config completeness', $cfgDiag === null ? 'PASS' : 'FAIL', $cfgDiag === null ? 'Structurally complete (credentials hidden)' : 'Issue code: ' . $cfgDiag);
$add('Configuration', 'SMS_OTP_ENABLED compliance', !SMS_OTP_ENABLED ? 'PASS' : 'WARNING', SMS_OTP_ENABLED ? 'true (verify real SMS gateway)' : 'false (expected)');
$realMoneyFlag = defined('QQKK_ENABLE_LICENSED_REAL_MONEY') && QQKK_ENABLE_LICENSED_REAL_MONEY;
$add('Configuration', 'Real-money mode locked off', !$realMoneyFlag ? 'PASS' : 'WARNING', $realMoneyFlag ? 'Enabled (requires valid license)' : 'Disabled (expected)');

// ===== 3. MYSQL CONNECTIVITY & ALL 46 TABLES =====
$expectedTables = [
    'users', 'admins', 'wallets', 'transactions', 'payment_methods', 'deposits', 'withdrawals',
    'wallet_holds', 'payment_transactions', 'game_providers', 'games', 'game_sessions',
    'betting_records', 'vip_levels', 'vip_history', 'vip_salary', 'referrals', 'referral_rewards',
    'bonuses', 'bonus_claims', 'announcements', 'mailbox', 'support_messages', 'user_profiles',
    'user_settings', 'site_settings', 'audit_logs', 'password_resets', 'auth_sessions',
    'idempotency_keys', 'home_banners', 'game_categories', 'popup_campaigns', 'jackpot_campaigns',
    'jackpot_claims', 'daily_bonus_logs', 'demo_wallets', 'demo_game_history', 'provider_connections',
    'jurisdiction_records', 'compliance_checks', 'reconciliation_snapshots',
    'payment_merchant_configs', 'payment_receipts', 'payment_verifications', 'qqkk_storage_collections',
];

try {
    $pdo = DataService::mysql()->pdo();
    $ver = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
    $isMaria = stripos($ver, 'mariadb') !== false;
    $numVer = preg_replace('/[^0-9.]/', '', explode('-', $ver)[0]) ?? '0.0.0';
    $verOk = $isMaria ? version_compare($numVer, '10.2.7', '>=') : version_compare($numVer, '5.7.8', '>=');
    $add('MySQL Database', 'Connection & Server Version', $verOk ? 'PASS' : 'WARNING', ($isMaria ? 'MariaDB ' : 'MySQL ') . $ver . ($verOk ? ' (JSON/CHECK compatible)' : ' (older than 5.7.8 / 10.2.7)'));

    $existing = [];
    $stmt = $pdo->query('SHOW TABLES');
    while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
        if (isset($row[0])) {
            $existing[] = strtolower((string) $row[0]);
        }
    }
    $existingSet = array_flip($existing);
    $missingTables = [];
    foreach ($expectedTables as $t) {
        if (!isset($existingSet[strtolower($t)])) {
            $missingTables[] = $t;
        }
    }
    $add(
        'MySQL Database',
        'Expected 46 InnoDB tables',
        empty($missingTables) ? 'PASS' : 'FAIL',
        empty($missingTables)
            ? 'All 46/46 tables present'
            : (count($expectedTables) - count($missingTables)) . '/46 present. Missing: ' . implode(', ', $missingTables)
    );
} catch (Throwable $e) {
    $add('MySQL Database', 'Connection & Schema Check', 'FAIL', 'Database check failed (see storage/logs/php_errors.log for details).');
}

// ===== 4. DIRECTORIES & .HTACCESS PERMISSIONS =====
$dirSpecs = [
    'storage' => true,
    'storage/logs' => true,
    'storage/sessions' => true,
    'assets/uploads' => true,
    'assets/images' => false,
    'assets/games' => false,
    'assets/css' => false,
    'assets/js' => false,
];
foreach ($dirSpecs as $dir => $mustWrite) {
    $full = BASE_PATH . '/' . $dir;
    $exists = @is_dir($full);
    $readable = $exists && @is_readable($full);
    $writable = $exists && @is_writable($full);
    if (!$exists) {
        $add('Directories', $dir . '/', 'FAIL', 'Directory missing');
    } elseif (!$readable) {
        $add('Directories', $dir . '/', 'FAIL', 'Not readable (fix permissions to 0755)');
    } elseif ($mustWrite && !$writable) {
        $add('Directories', $dir . '/', 'FAIL', 'Not writable (fix permissions to 0755/0775)');
    } else {
        $add('Directories', $dir . '/', 'PASS', $mustWrite ? 'Exists, readable, writable' : 'Exists and readable');
    }
}

$uploadsHt = BASE_PATH . '/assets/uploads/.htaccess';
if (is_file($uploadsHt) && is_readable($uploadsHt)) {
    $htTxt = (string) file_get_contents($uploadsHt);
    $hasExecCgi = stripos($htTxt, '-ExecCGI') !== false;
    $add('Security Files', 'assets/uploads/.htaccess', !$hasExecCgi ? 'PASS' : 'WARNING', !$hasExecCgi ? 'Present and cPanel-safe (no -ExecCGI)' : 'Contains Options -ExecCGI (may cause HTTP 500 on strict AllowOverride)');
} else {
    $add('Security Files', 'assets/uploads/.htaccess', 'WARNING', 'Missing or unreadable');
}

// ===== 5. BASE PATH & ASSET URL GENERATION =====
$basePath = qqkk_base_path();
$add('URL Generation', 'qqkk_base_path()', 'PASS', $basePath === '' ? '/ (domain root)' : $basePath);
$add('URL Generation', 'active_base_url()', 'PASS', active_base_url());

foreach (['assets/css/qqkk.css', 'assets/css/admin.css', 'assets/css/qqkk-demo-games.css', 'assets/js/app.js', 'assets/js/admin.js', 'assets/js/qqkk-demo-games.js'] as $staticAsset) {
    $info = $checkDiskAsset($staticAsset);
    $url = asset_url($staticAsset);
    $add('Static Assets', $staticAsset, $info['ok'] ? 'PASS' : 'FAIL', $info['ok'] ? 'OK (' . $info['bytes'] . ' B) -> ' . $url : 'Issue: ' . $info['reason'] . ' -> ' . $url);
}

// ===== 6. LOGO, BRANDING & BANNER DATABASE PATHS =====
$settings = [];
try {
    $settings = SettingsService::all();
} catch (Throwable $e) {
    $add('Branding Assets', 'Load SettingsService::all()', 'FAIL', 'Unable to read site settings from database.');
}

foreach ([
    'site_logo_url' => 'Header Logo',
    'auth_logo_url' => 'Auth Logo',
    'splash_image_url' => 'Splash Image',
    'popup_image_url' => 'Popup Image',
] as $key => $label) {
    $val = trim((string) ($settings[$key] ?? ''));
    if ($val === '') {
        $add('Branding Assets', $label . ' (' . $key . ')', $key === 'popup_image_url' ? 'PASS' : 'WARNING', $key === 'popup_image_url' ? 'Not set (optional)' : 'Empty in DB settings');
        continue;
    }
    if (!is_safe_url($val)) {
        $add('Branding Assets', $label . ' (' . $key . ')', 'FAIL', 'Unsafe or disallowed path format');
        continue;
    }
    $info = $checkDiskAsset($val);
    $url = asset_url($val);
    $add('Branding Assets', $label . ' (' . $key . ')', $info['ok'] ? 'PASS' : 'FAIL', $info['ok'] ? 'OK (' . $info['bytes'] . ' B) -> ' . $url : 'Issue: ' . $info['reason'] . ' (' . $val . ')');
}

try {
    $banners = BannerService::listBanners('all', false);
    $badBanners = [];
    foreach ($banners as $b) {
        $img = trim((string) ($b['image_url'] ?? ''));
        if ($img === '') {
            continue;
        }
        $info = $checkDiskAsset($img);
        if (!$info['ok']) {
            $badBanners[] = (string) ($b['id'] ?? '?') . ':' . $info['reason'];
        }
    }
    $add('Branding Assets', 'Banners artwork (' . count($banners) . ' records)', empty($badBanners) ? 'PASS' : 'FAIL', empty($badBanners) ? 'All configured banner files exist and are readable' : 'Issues: ' . implode(', ', $badBanners));
} catch (Throwable $e) {
    $add('Branding Assets', 'Banners artwork', 'WARNING', 'Unable to inspect banners table.');
}

$payMethods = is_array($settings['payment_methods'] ?? null) ? $settings['payment_methods'] : [];
$badPayLogos = [];
foreach ($payMethods as $pm) {
    $logo = trim((string) ($pm['logo_url'] ?? ''));
    if ($logo === '') {
        continue;
    }
    $info = $checkDiskAsset($logo);
    if (!$info['ok']) {
        $badPayLogos[] = (string) ($pm['code'] ?? '?') . ':' . $info['reason'];
    }
}
$add('Branding Assets', 'Payment logos (' . count($payMethods) . ' methods)', empty($badPayLogos) ? 'PASS' : 'FAIL', empty($badPayLogos) ? 'All payment logo files exist and are readable' : 'Issues: ' . implode(', ', $badPayLogos));

// ===== 7. 38 GAMES CATALOG & ARTWORK =====
try {
    $games = GameService::listGames('all', '', false);
    $present = 0;
    $emptyArt = [];
    $brokenArt = [];
    foreach ($games as $g) {
        $slug = (string) ($g['slug'] ?? '?');
        $img = trim((string) ($g['image_url'] ?? ''));
        if ($img === '') {
            $emptyArt[] = $slug;
            continue;
        }
        $info = $checkDiskAsset($img);
        if ($info['ok']) {
            $present++;
        } else {
            $brokenArt[] = $slug . ':' . $info['reason'];
        }
    }
    $add('Games Catalog', 'Total games count', count($games) === 38 ? 'PASS' : 'WARNING', count($games) . ' games loaded (expected 38)');
    $add(
        'Games Catalog',
        'Game artwork files',
        empty($brokenArt) ? (empty($emptyArt) ? 'PASS' : 'WARNING') : 'FAIL',
        $present . ' valid, ' . count($emptyArt) . ' empty original tile(s), ' . count($brokenArt) . ' broken'
            . (!empty($brokenArt) ? ' [' . implode(', ', $brokenArt) . ']' : '')
    );
} catch (Throwable $e) {
    $add('Games Catalog', 'Load games catalog', 'FAIL', 'Unable to load games from database.');
}

// ===== 8. KEY ROUTES ON DISK =====
$routes = [
    'index.php', 'login.php', 'register.php', 'logout.php',
    'admin/index.php', 'admin/login.php', 'admin/setup.php', 'admin/api.php', 'admin/receipt.php',
    'api/auth.php', 'api/games.php', 'api/demo.php', 'api/real-bet.php', 'api/wallet.php',
    'api/user.php', 'api/bonus.php', 'api/jackpot.php', 'api/support.php', 'api/oauth.php',
];
$missingRoutes = [];
foreach ($routes as $rt) {
    $p = BASE_PATH . '/' . $rt;
    if (!is_file($p) || !is_readable($p)) {
        $missingRoutes[] = $rt;
    }
}
$add('Application Routes', 'Core PHP entrypoints (' . count($routes) . ')', empty($missingRoutes) ? 'PASS' : 'FAIL', empty($missingRoutes) ? 'All entrypoints exist and are readable' : 'Missing/unreadable: ' . implode(', ', $missingRoutes));

// ===== 9. WRITE SECRET-FREE SUMMARY TO PRIVATE LOG =====
$logDir = STORAGE_PATH . '/logs';
$logWritten = false;
if (@is_dir($logDir) && @is_writable($logDir)) {
    $failedNames = array_map(
        static fn (array $r): string => $r['group'] . ':' . $r['check'] . '=' . $r['status'],
        array_values(array_filter($results, static fn (array $r): bool => $r['status'] !== 'PASS'))
    );
    $entry = sprintf(
        "[%s] [QQKK Diagnostics] actor=%s PASS=%d WARNING=%d FAIL=%d issues=%s\n",
        gmdate('c'),
        preg_replace('/[^a-zA-Z0-9_.@-]/', '', (string) ($admin['username'] ?? 'owner')) ?? 'owner',
        $counts['PASS'],
        $counts['WARNING'],
        $counts['FAIL'],
        empty($failedNames) ? 'none' : implode('; ', $failedNames)
    );
    $logWritten = @file_put_contents($logDir . '/diagnostics.log', $entry, FILE_APPEND | LOCK_EX) !== false;
}

if (strtolower((string) ($_GET['format'] ?? '')) === 'json') {
    json_response([
        'ok' => $counts['FAIL'] === 0,
        'generated_at_utc' => gmdate('c'),
        'summary' => $counts,
        'log_written' => $logWritten,
        'checks' => $results,
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Production Diagnostics — QQKK Owner Admin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
</head>
<body style="margin:0;padding:24px 16px;background:#091510;color:#e5e7eb;font-family:system-ui,-apple-system,sans-serif;">
  <div style="max-width:980px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
      <div>
        <h1 style="margin:0;font-size:22px;color:#fff;">QQKK Production Diagnostics</h1>
        <div style="font-size:12.5px;color:#94a3b8;margin-top:4px;">Owner Admin only &bull; Secret-free report &bull; <?= e(gmdate('Y-m-d H:i:s')) ?> UTC</div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="adm-btn adm-btn-dark adm-btn-sm" href="diagnostics.php?format=json">JSON Export</a>
        <a class="adm-btn adm-btn-green adm-btn-sm" href="index.php?mod=dashboard">Back to Dashboard</a>
      </div>
    </div>

    <div style="background:#422006;border:1px solid #a16207;color:#fef3c7;border-radius:10px;padding:12px 14px;font-size:12.5px;margin-bottom:16px;line-height:1.5;">
      <strong>Temporary Tool:</strong> Delete <code>public_html/admin/diagnostics.php</code> after completing live verification.
      Summary logged to <code>storage/logs/diagnostics.log</code>: <strong><?= $logWritten ? 'Yes' : 'No (check folder permissions)' ?></strong>.
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:18px;">
      <div class="adm-card" style="padding:14px;border-left:4px solid #22c55e;">
        <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;font-weight:700;">Pass</div>
        <div style="font-size:28px;font-weight:800;color:#4ade80;"><?= (int) $counts['PASS'] ?></div>
      </div>
      <div class="adm-card" style="padding:14px;border-left:4px solid #eab308;">
        <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;font-weight:700;">Warning</div>
        <div style="font-size:28px;font-weight:800;color:#facc15;"><?= (int) $counts['WARNING'] ?></div>
      </div>
      <div class="adm-card" style="padding:14px;border-left:4px solid #ef4444;">
        <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;font-weight:700;">Fail</div>
        <div style="font-size:28px;font-weight:800;color:#f87171;"><?= (int) $counts['FAIL'] ?></div>
      </div>
    </div>

    <div class="adm-card" style="padding:0;overflow:hidden;">
      <table class="adm-table" style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
          <tr>
            <th style="text-align:left;padding:10px 12px;">Group</th>
            <th style="text-align:left;padding:10px 12px;">Check</th>
            <th style="text-align:left;padding:10px 12px;">Status</th>
            <th style="text-align:left;padding:10px 12px;">Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($results as $r):
            $cls = $r['status'] === 'PASS' ? 'ok' : ($r['status'] === 'WARNING' ? 'warn' : 'bad');
          ?>
            <tr>
              <td style="padding:9px 12px;color:#cbd5e1;white-space:nowrap;"><?= e($r['group']) ?></td>
              <td style="padding:9px 12px;color:#fff;font-weight:600;"><?= e($r['check']) ?></td>
              <td style="padding:9px 12px;"><span class="adm-state <?= $cls ?>"><?= e($r['status']) ?></span></td>
              <td style="padding:9px 12px;color:#cbd5e1;word-break:break-word;"><?= e($r['detail']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
