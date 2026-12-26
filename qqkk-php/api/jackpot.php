<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$action = (string) ($_GET['action'] ?? ($_POST['action'] ?? 'status'));

try {
    if ($action === 'status' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $u = AuthService::currentUser();
        $st = JackpotService::statusForUser($u ? (int) $u['id'] : null);
        json_response(['ok' => true] + $st);
    }

    if ($action === 'claim' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        require_csrf_post('user', true);
        $u = require_user_api();
        $uid = (int) $u['id'];
        $rl = rate_limit_check('jackpot_claim', (string) $uid, 10, 60);
        if (!$rl['allowed']) {
            json_response(['ok' => false, 'error' => 'Too many requests. Please wait ' . $rl['retry_after'] . 's.'], 429);
        }
        rate_limit_hit('jackpot_claim', (string) $uid, 60);
        $claim = JackpotService::submitClaim($uid);
        $wallet = WalletService::getForUser($uid);
        json_response([
            'ok' => true,
            'claim' => $claim,
            'wallet' => [
                'available_balance' => money($wallet['available_balance'] ?? 0),
                'total_bonus' => money($wallet['total_bonus'] ?? 0),
            ],
            'message' => $claim['status'] === 'approved'
                ? 'Jackpot reward of BDT ' . fmt_money($claim['amount']) . ' has been credited to your wallet.'
                : 'Jackpot claim submitted for BDT ' . fmt_money($claim['amount']) . '. Pending Admin review.',
        ]);
    }

    json_response(['ok' => false, 'error' => 'Unknown action.'], 404);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[QQKK api/jackpot] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
