<?php
declare(strict_types=1);

/**
 * Isolated Admin Panel JSON API
 * Requires active QQKK_ADMIN_SESS + granular RBAC permission + CSRF on mutations.
 * Ordinary user cookies/tokens receive 403 Forbidden.
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$action = (string) ($_GET['action'] ?? 'ping');

try {
    if ($action === 'ping') {
        $admin = require_admin_api('dashboard');
        json_response(['ok' => true, 'admin' => $admin, 'storage' => DataService::status()]);
    }
    if ($action === 'support_messages') {
        require_admin_api('support');
        $uid = (int) ($_GET['user_id'] ?? 0);
        NotificationService::markSupportRead($uid, 'admin');
        json_response(['ok' => true, 'items' => NotificationService::threadForUser($uid)]);
    }
    if ($action === 'games_list') {
        require_admin_api('games');
        json_response(['ok' => true, 'items' => GameService::listGames('all', '', false)]);
    }
    if ($action === 'banners_list') {
        require_admin_api('banners');
        json_response(['ok' => true, 'items' => BannerService::listBanners('all', false)]);
    }

    require_csrf_post('admin', true);
    $body = read_json_input();

    if ($action === 'deposit_approve') {
        $admin = require_admin_api('deposits');
        $res = DepositService::approve((int) ($body['id'] ?? 0), (string) ($body['note'] ?? ''), (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'deposit' => $res]);
    }
    if ($action === 'deposit_reject') {
        $admin = require_admin_api('deposits');
        $res = DepositService::reject((int) ($body['id'] ?? 0), (string) ($body['note'] ?? ''), (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'deposit' => $res]);
    }
    if ($action === 'withdrawal_approve') {
        $admin = require_admin_api('withdrawals');
        $res = WithdrawalService::approve((int) ($body['id'] ?? 0), (string) ($body['note'] ?? ''), (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'withdrawal' => $res]);
    }
    if ($action === 'withdrawal_reject') {
        $admin = require_admin_api('withdrawals');
        $res = WithdrawalService::reject((int) ($body['id'] ?? 0), (string) ($body['note'] ?? ''), (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'withdrawal' => $res]);
    }
    if ($action === 'wallet_adjust') {
        $admin = require_owner_api();
        $res = WalletService::adminAdjustBalance((int) ($body['user_id'] ?? 0), (float) ($body['new_balance'] ?? 0), (string) ($body['reason'] ?? ''), (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'wallet' => $res]);
    }
    if ($action === 'game_toggle') {
        $admin = require_admin_api('games');
        $res = GameService::updateGame((int) ($body['id'] ?? 0), ['is_active' => !empty($body['is_active'])], (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'game' => $res]);
    }
    if ($action === 'banner_toggle') {
        $admin = require_admin_api('banners');
        $res = BannerService::updateBanner((int) ($body['id'] ?? 0), ['is_active' => !empty($body['is_active'])], (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'banner' => $res]);
    }
    if ($action === 'support_reply') {
        $admin = require_admin_api('support');
        $res = NotificationService::sendSupportMessage((int) ($body['user_id'] ?? 0), 'admin', (string) ($body['message'] ?? ''), (int) $admin['id'], (string) ($admin['display_name'] ?? 'QQKK Support'));
        json_response(['ok' => true, 'item' => $res]);
    }
    if ($action === 'wipe_demo_records') {
        $admin = require_owner_api();
        if (strtoupper(trim((string) ($body['confirm'] ?? ''))) !== 'WIPE') {
            json_response(['ok' => false, 'error' => 'Typed confirmation WIPE is required.'], 422);
        }
        $wipeHistory = !array_key_exists('wipe_history', $body) || !empty($body['wipe_history']);
        $resetWallets = !array_key_exists('reset_wallets', $body) || !empty($body['reset_wallets']);
        $summary = DemoService::wipeDemoRecords($wipeHistory, $resetWallets, (int) $admin['id'], (string) ($admin['email'] ?? $admin['username']));
        json_response(['ok' => true, 'summary' => $summary]);
    }

    require_admin_api();
    json_response(['ok' => false, 'error' => 'Unknown admin action.'], 404);
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[QQKK admin/api] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
