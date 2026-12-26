<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$u = require_user_api();
$uid = (int) $u['id'];
$action = (string) ($_GET['action'] ?? 'summary');

try {
    if ($action === 'summary' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        json_response([
            'ok' => true,
            'wallet' => WalletService::getForUser($uid),
            'deposits' => DepositService::forUser($uid),
            'withdrawals' => WithdrawalService::forUser($uid),
        ]);
    }

    if ($action === 'transactions' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $type = (string) ($_GET['type'] ?? 'all');
        $range = (string) ($_GET['range'] ?? 'all');
        $search = (string) ($_GET['q'] ?? '');
        json_response(['ok' => true, 'items' => TransactionService::forUser($uid, $type, $range, $search)]);
    }

    if ($action === 'receipt' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $type = (string) ($_GET['type'] ?? 'deposit');
        $ref = (string) ($_GET['ref'] ?? '');
        $rcp = PaymentGatewayService::buildReceipt($type, $ref, $uid);
        if (!$rcp) {
            json_response(['ok' => false, 'error' => 'Receipt not found or access denied.'], 404);
        }
        json_response(['ok' => true, 'receipt' => $rcp]);
    }

    require_csrf_post('user', true);
    $body = read_json_input();

    if ($action === 'deposit') {
        $dep = DepositService::createRequest(
            $uid,
            (string) ($body['method_code'] ?? ''),
            (float) ($body['amount'] ?? 0),
            (string) ($body['trx_id'] ?? ''),
            (string) ($body['sender_number'] ?? ''),
            (string) ($body['idempotency_key'] ?? '')
        );
        json_response([
            'ok' => true,
            'message' => 'Deposit request submitted (' . $dep['deposit_ref'] . '). Awaiting Admin verification.',
            'deposit' => $dep,
        ]);
    }

    if ($action === 'withdraw') {
        $wd = WithdrawalService::createRequest(
            $uid,
            (string) ($body['method_code'] ?? ''),
            (string) ($body['destination_number'] ?? ''),
            (float) ($body['amount'] ?? 0),
            (string) ($body['withdraw_password'] ?? ''),
            (string) ($body['idempotency_key'] ?? '')
        );
        json_response([
            'ok' => true,
            'message' => 'Withdrawal request submitted (' . $wd['withdrawal_ref'] . '). Amount reserved until processed.',
            'withdrawal' => $wd,
            'wallet' => WalletService::getForUser($uid),
        ]);
    }

    if ($action === 'cancel_withdraw') {
        $wd = WithdrawalService::cancelByUser($uid, (int) ($body['withdrawal_id'] ?? 0));
        json_response([
            'ok' => true,
            'message' => 'Withdrawal cancelled and reserved balance returned.',
            'withdrawal' => $wd,
            'wallet' => WalletService::getForUser($uid),
        ]);
    }

    json_response(['ok' => false, 'error' => 'Unknown wallet action.'], 404);
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[QQKK api/wallet] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected server error.'], 500);
}
