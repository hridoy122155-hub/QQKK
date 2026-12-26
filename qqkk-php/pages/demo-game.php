<?php
declare(strict_types=1);

/**
 * Playable Demo Game Launcher Page (User Panel)
 *
 * Route: index.php?page=demo-game&id=<id> (or &slug=<slug>)
 * Runs the shared QQKKDemoGames engine inside an isolated Virtual DEMO PTS session.
 * Never affects Real Money Wallet, Deposits, Withdrawals, Daily Bonus, or Transactions.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

$gameId = (int) ($_GET['id'] ?? 0);
$slug = trim((string) ($_GET['slug'] ?? ''));
$game = $gameId > 0 ? GameService::findGame($gameId) : ($slug !== '' ? GameService::findGameBySlug($slug) : null);

if (!$game) {
    http_response_code(404);
    $pageTitle = 'Game Not Found';
    require BASE_PATH . '/includes/header.php';
    echo '<div style="padding:28px 16px;text-align:center;"><h2>Game Not Found</h2><p style="opacity:0.8;">The requested demo game could not be found.</p><a href="index.php" style="display:inline-block;margin-top:12px;background:#16a34a;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:700;">Back to Lobby</a></div>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$csrfToken = csrf_token('user');
$img = trim((string) ($game['image_url'] ?? ''));
$safeImg = ($img !== '' && is_safe_url($img)) ? asset_url($img) : '';
$rawDemoUrl = trim((string) ($game['demo_launch_url'] ?? ''));
$safeDemoUrl = ($rawDemoUrl !== '' && preg_match('#^https://[^\s]+$#i', $rawDemoUrl)) ? $rawDemoUrl : '';
$demoMode = (($game['demo_mode'] ?? 'original_demo') === 'official_url' && $safeDemoUrl !== '') ? 'official_url' : 'original_demo';

$rawBgUrl = trim((string) ($game['background_url'] ?? ''));
$safeBgUrl = ($rawBgUrl !== '' && is_safe_url($rawBgUrl)) ? asset_url($rawBgUrl) : '';

$bootConfig = [
    'gameId' => (int) $game['id'],
    'slug' => (string) ($game['slug'] ?? ''),
    'title' => (string) ($game['title'] ?? ''),
    'provider' => (string) ($game['provider_code'] ?? ''),
    'providerFull' => (string) ($game['provider_name'] ?? $game['provider_code'] ?? ''),
    'imageUrl' => $safeImg,
    'backgroundUrl' => $safeBgUrl,
    'description' => (string) ($game['description'] ?? ''),
    'minBet' => max(1, (int) ($game['demo_min_bet'] ?? 10)),
    'maxBet' => max(1, (int) ($game['demo_max_bet'] ?? 500)),
    'isActive' => !empty($game['is_active']),
    'demoEnabled' => !array_key_exists('demo_enabled', $game) || !empty($game['demo_enabled']),
    'maintenanceMode' => !empty($game['maintenance_mode']),
    'demoMode' => $demoMode,
    'demoLaunchUrl' => $safeDemoUrl,
    'walletMode' => 'server',
    'apiUrl' => 'api/demo.php',
    'csrf' => $csrfToken,
    'isAuthenticated' => $currentUser !== null,
    'pointsEnabled' => !DemoEngine::isPointsDisabled((string) ($game['slug'] ?? '')),
    'engineType' => DemoEngine::engineForSlug((string) ($game['slug'] ?? '')),
    'inline' => true,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= e($game['title']) ?> — Free Play (Virtual Points) — QQKK</title>
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/qqkk-demo-games.css')) ?>">
</head>
<body style="margin:0;background:#041910;overflow:hidden;">
  <div id="qqkk-demo-mount" style="width:100vw;min-height:100vh;min-height:100dvh;"></div>
  <script src="<?= e(asset_url('assets/js/qqkk-demo-games.js')) ?>"></script>
  <script>
    (function () {
      var cfg = <?= json_encode($bootConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      cfg.onExit = function () { window.location.href = 'index.php'; };
      if (window.QQKKDemoGames) {
        window.QQKKDemoGames.mount(document.getElementById('qqkk-demo-mount'), cfg);
      }
    })();
  </script>
</body>
</html>
