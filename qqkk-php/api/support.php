<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$u = require_user_api();
$uid = (int) $u['id'];
$action = (string) ($_GET['action'] ?? 'messages');

try {
    if ($action === 'messages' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        NotificationService::markSupportRead($uid, 'user');
        json_response(['ok' => true, 'items' => NotificationService::threadForUser($uid)]);
    }

    require_csrf_post('user', true);
    $body = read_json_input();

    if ($action === 'send') {
        $msg = NotificationService::sendSupportMessage(
            $uid,
            'user',
            (string) ($body['message'] ?? ''),
            null,
            (string) ($u['account_id'] ?? $u['username'])
        );
        json_response(['ok' => true, 'item' => $msg]);
    }

    json_response(['ok' => false, 'error' => 'Unknown support action.'], 404);
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[QQKK api/support] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
