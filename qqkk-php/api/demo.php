<?php
declare(strict_types=1);

/**
 * Isolated Server-Authoritative Virtual Demo Games JSON API
 *
 * SECURITY GUARANTEES:
 * - Strictly manages Virtual Demo Points ("DEMO PTS") ONLY.
 * - Never mutates Real Money Wallets, Deposits, Withdrawals, Daily Bonus, or Transactions.
 * - All POST endpoints require an authenticated, active user session + valid CSRF token.
 * - Rejects any client-submitted payout, winnings, balance, multiplier, crash point,
 *   cards, balls, or game outcome fields.
 * - Computes all supported game results & payouts strictly on the server via DemoEngine.
 * - Disables points-changing actions for client-canvas fish arcade games (HTTP 403).
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$FORBIDDEN_CLIENT_FIELDS = [
    'payout', 'winnings', 'win', 'win_amount', 'balance', 'balance_before',
    'balance_after', 'multiplier', 'mult', 'net', 'crash_point', 'result',
    'result_amount', 'outcome', 'hits', 'drawn', 'dealer', 'hand', 'deck',
    'board', 'cells', 'slice_index', 'winner', 'target_hit', 'free_spins',
    'charge', 'started_at_ms', 'actor_key', 'user_id',
];

try {
    if ($method === 'GET') {
        $user = AuthService::currentUser();
        $action = (string) ($_GET['action'] ?? 'status');
        $slug = (string) ($_GET['slug'] ?? '');
        if ($action === 'status') {
            $wallet = DemoService::getWallet($user);
            $history = DemoService::getHistory($user, $slug, 40);
            $gameState = DemoService::getGameState($user, $slug);
            $pointsEnabled = $slug === '' ? true : !DemoEngine::isPointsDisabled($slug);
            json_response([
                'ok' => true,
                'authenticated' => $user !== null,
                'currency' => 'DEMO PTS',
                'points_enabled' => $pointsEnabled,
                'balance' => round((float) ($wallet['balance'] ?? DemoService::DEFAULT_BALANCE), 2),
                'total_rounds' => (int) ($wallet['total_rounds'] ?? 0),
                'free_spins' => $gameState['free_spins'],
                'charge' => $gameState['charge'],
                'open_round' => $gameState['open_round'],
                'history' => $history,
            ]);
        }
        if ($action === 'history') {
            $user = require_user_api();
            json_response([
                'ok' => true,
                'history' => DemoService::getHistory($user, $slug, 60),
            ]);
        }
        json_response(['ok' => false, 'error' => 'Unknown demo GET action.'], 404);
    }

    if ($method === 'POST') {
        $user = require_user_api();
        if (($user['account_status'] ?? 'active') !== 'active') {
            json_response(['ok' => false, 'error' => 'Your account is currently restricted.'], 403);
        }
        require_csrf_post('user', true);
        $body = read_json_input();
        $payload = count($body) > 0 ? $body : $_POST;

        // Strictly reject any attempt to submit client-computed outcome/payout/balance fields (case-insensitive)
        $lowerPayloadKeys = array_change_key_case($payload, CASE_LOWER);
        foreach ($FORBIDDEN_CLIENT_FIELDS as $field) {
            if (array_key_exists($field, $lowerPayloadKeys)) {
                json_response([
                    'ok' => false,
                    'code' => 'CLIENT_OUTCOME_FORBIDDEN',
                    'error' => 'Client-submitted payout, balance, multiplier, or game result fields are not permitted.',
                ], 400);
            }
        }

        $action = (string) ($payload['action'] ?? '');
        $gameId = (int) ($payload['game_id'] ?? 0);
        $slug = (string) ($payload['slug'] ?? '');
        $idempKey = (string) ($payload['idempotency_key'] ?? ($payload['request_id'] ?? ''));

        // Per-user rate limits (separate higher bucket for active flight status checks)
        $rlScope = $action === 'crash_check' ? 'demo_poll' : 'demo_play';
        $rlMax = $action === 'crash_check' ? 300 : 90;
        $rl = rate_limit_check($rlScope, (string) $user['id'], $rlMax, 60);
        if (!$rl['allowed']) {
            json_response([
                'ok' => false,
                'code' => 'RATE_LIMITED',
                'error' => 'Too many game requests. Please wait ' . $rl['retry_after'] . ' seconds.',
            ], 429);
        }
        rate_limit_hit($rlScope, (string) $user['id'], 60);

        if ($action === 'reset') {
            $wallet = DemoService::resetWallet($user);
            json_response([
                'ok' => true,
                'balance' => round((float) ($wallet['balance'] ?? DemoService::DEFAULT_BALANCE), 2),
                'message' => 'Game Wallet balance synced (automatic free refills are disabled).',
            ]);
        }

        if ($action === 'round') {
            $res = DemoService::playInstantRound(
                $user,
                $gameId,
                $slug,
                $payload['bet'] ?? null,
                [
                    'pick' => $payload['pick'] ?? '',
                    'numbers' => $payload['numbers'] ?? null,
                    'match_id' => $payload['match_id'] ?? '',
                    'side' => $payload['side'] ?? '',
                ],
                $idempKey
            );
            json_response([
                'ok' => true,
                'server_verified' => true,
                'duplicate' => !empty($res['duplicate']),
                'balance' => $res['balance'],
                'entry' => $res['entry'],
                'outcome' => $res['outcome'],
                'free_spins' => $res['free_spins'],
                'charge' => $res['charge'],
            ]);
        }

        if ($action === 'crash_start') {
            $res = DemoService::crashStart(
                $user,
                $gameId,
                $slug,
                $payload['bet'] ?? null,
                $payload['auto_cashout'] ?? null,
                $idempKey
            );
            json_response(array_merge(['ok' => true, 'server_verified' => true], $res));
        }

        if ($action === 'crash_cashout') {
            $res = DemoService::crashCashout(
                $user,
                (string) ($payload['round_id'] ?? ''),
                $idempKey
            );
            json_response(array_merge(['ok' => true, 'server_verified' => true], $res));
        }

        if ($action === 'crash_check') {
            $res = DemoService::crashCheck(
                $user,
                (string) ($payload['round_id'] ?? '')
            );
            json_response(array_merge(['ok' => true, 'server_verified' => true], $res));
        }

        if ($action === 'poker_deal') {
            $res = DemoService::pokerDeal(
                $user,
                $gameId,
                $slug,
                $payload['bet'] ?? null,
                $idempKey
            );
            json_response(array_merge(['ok' => true, 'server_verified' => true], $res));
        }

        if ($action === 'poker_act') {
            $res = DemoService::pokerAct(
                $user,
                (string) ($payload['round_id'] ?? ''),
                [
                    'decision' => $payload['decision'] ?? '',
                    'hold' => $payload['hold'] ?? null,
                ],
                $idempKey
            );
            json_response(array_merge(['ok' => true, 'server_verified' => true], $res));
        }

        json_response(['ok' => false, 'error' => 'Unknown demo POST action.'], 404);
    }

    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (RuntimeException $e) {
    $code = $e->getCode();
    $status = in_array($code, [400, 401, 403, 409, 422, 429], true) ? $code : 400;
    json_response(['ok' => false, 'error' => $e->getMessage()], $status);
} catch (Throwable $e) {
    error_log('[QQKK api/demo] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    json_response(['ok' => false, 'error' => 'Unexpected demo server error.'], 500);
}
