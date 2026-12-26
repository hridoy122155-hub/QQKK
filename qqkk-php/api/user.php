<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$u = require_user_api();
$uid = (int) $u['id'];
$action = (string) ($_GET['action'] ?? 'profile');

try {
    if ($action === 'profile' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        json_response([
            'ok' => true,
            'user' => $u,
            'profile' => UserService::getProfile($uid),
            'security' => UserService::securityScore($uid),
        ]);
    }

    if ($action === 'vip_status' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        json_response(['ok' => true, 'data' => VipService::statusForUser($uid)]);
    }

    if ($action === 'referral_summary' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $range = (string) ($_GET['range'] ?? 'all');
        json_response(['ok' => true, 'data' => ReferralService::summaryForUser($uid, $range)]);
    }

    if ($action === 'notifications' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        json_response(['ok' => true, 'items' => NotificationService::forUser($uid)]);
    }

    require_csrf_post('user', true);
    $body = read_json_input();

    if ($action === 'update_profile') {
        $profile = UserService::updateProfile($uid, $body);
        json_response(['ok' => true, 'message' => 'Profile saved successfully.', 'profile' => $profile]);
    }

    if ($action === 'bind_wallet') {
        $profile = UserService::bindWalletNumber(
            $uid,
            (string) ($body['method'] ?? ''),
            (string) ($body['number'] ?? '')
        );
        json_response(['ok' => true, 'message' => 'Wallet number bound successfully.', 'profile' => $profile]);
    }

    if ($action === 'vip_upgrade') {
        $req = VipService::requestUpgrade($uid);
        json_response(['ok' => true, 'message' => 'VIP upgrade request submitted for Admin review.', 'request' => $req]);
    }

    if ($action === 'mark_notifications_read') {
        NotificationService::markRead($uid, (int) ($body['notification_id'] ?? 0));
        json_response(['ok' => true, 'message' => 'Marked as read.']);
    }

    json_response(['ok' => false, 'error' => 'Unknown user action.'], 404);
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[QQKK api/user] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
