<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$action = (string) ($_GET['action'] ?? 'list');

try {
    if ($action === 'list') {
        $cat = (string) ($_GET['category'] ?? 'all');
        $q = (string) ($_GET['q'] ?? '');
        json_response([
            'ok' => true,
            'games' => GameService::listGames($cat, $q, true),
            'providers' => GameService::listProviders(),
            'categories' => GameService::listCategories(true),
            'banners' => BannerService::listBanners('home', true),
        ]);
    }

    if ($action === 'launch') {
        $id = (int) ($_GET['id'] ?? 0);
        $status = GameService::launchStatus($id);
        json_response($status, !empty($status['ok']) ? 200 : 200);
    }

    if ($action === 'betting_records') {
        $u = require_user_api();
        $range = (string) ($_GET['range'] ?? 'all');
        $provider = (string) ($_GET['provider'] ?? 'all');
        json_response([
            'ok' => true,
            'items' => GameService::bettingRecordsForUser((int) $u['id'], $range, $provider),
        ]);
    }

    if ($action === 'providers') {
        json_response([
            'ok' => true,
            'providers' => ProviderService::publicStatusList(),
        ]);
    }

    json_response(['ok' => false, 'error' => 'Unknown games action.'], 404);
} catch (Throwable $e) {
    error_log('[QQKK api/games] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
