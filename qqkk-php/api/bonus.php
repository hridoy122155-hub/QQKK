<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$u = require_user_api();
$uid = (int) $u['id'];
$action = (string) ($_GET['action'] ?? 'status');

try {
    if ($action === 'status' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        json_response(['ok' => true, 'data' => BonusService::statusForUser($uid)]);
    }

    require_csrf_post('user', true);

    if ($action === 'claim_daily') {
        $rl = rate_limit_check('daily_bonus_claim', (string) $uid, 15, 60);
        if (!$rl['allowed']) {
            json_response([
                'ok' => false,
                'error' => 'Too many bonus claim attempts. Please wait ' . max(1, (int) $rl['retry_after']) . ' seconds.',
            ], 429);
        }
        rate_limit_hit('daily_bonus_claim', (string) $uid, 60);

        // Strictly ignore any client-supplied amount, user_id, or date parameters.
        $claim = BonusService::claimDaily($uid);
        $wallet = WalletService::getForUser($uid);
        json_response([
            'ok' => true,
            'message' => 'Day ' . $claim['day_number'] . ' Daily Bonus (৳ ' . fmt_money($claim['amount']) . ') credited immediately! New Balance: ৳ ' . fmt_money($wallet['available_balance'] ?? 0) . '.',
            'claim' => $claim,
            'wallet' => $wallet,
            'status' => BonusService::statusForUser($uid),
        ]);
    }

    json_response(['ok' => false, 'error' => 'Unknown bonus action.'], 404);
} catch (RuntimeException $e) {
    json_response([
        'ok' => false,
        'error' => $e->getMessage(),
        'status' => BonusService::statusForUser($uid),
    ], 400);
} catch (Throwable $e) {
    error_log('[QQKK api/bonus] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
