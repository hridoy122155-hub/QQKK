<?php
declare(strict_types=1);

/**
 * Isolated Server-Authoritative Virtual Demo Wallet & Round Service
 *
 * STRICT ISOLATION & SECURITY:
 * - Never touches Real Money Wallets (`wallets`), Deposits, Withdrawals,
 *   Daily Bonus, Jackpot, or Real `transactions`.
 * - NEVER accepts client-submitted payout, winnings, balance, multiplier,
 *   crash point, card hands, drawn balls, or round outcomes.
 * - All supported outcomes are computed server-side via DemoEngine (CSPRNG random_int()).
 * - All state-changing mutations require an authenticated active user session
 *   and execute inside atomic MySQL InnoDB transactions with SELECT ... FOR UPDATE.
 * - Client-canvas arcade games (`fish`) have points-changing actions disabled.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/demo_engine.php';

final class DemoService
{
    public const DEFAULT_BALANCE = 0.00;
    public const MAX_PAYOUT_MULTIPLIER = 120.0;
    public const MAX_HISTORY_PER_ACTOR = 100;
    public const MAX_OPEN_ROUNDS_STORED = 500;
    public const MAX_HISTORY_STORED = 2000;

    public static function actorKey(?array $user = null): string
    {
        if ($user && !empty($user['id'])) {
            return 'user:' . (int) $user['id'];
        }
        return 'guest:readonly';
    }

    private static function requireActiveActor(?array $user): string
    {
        if (!$user || empty($user['id'])) {
            throw new RuntimeException('Please sign in to play with non-cashable Virtual Points.', 401);
        }
        if (($user['account_status'] ?? 'active') !== 'active') {
            throw new RuntimeException('Your account is currently restricted from starting demo rounds.', 403);
        }
        return 'user:' . (int) $user['id'];
    }

    private static function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    private static function makeRoundId(string $prefix): string
    {
        $clean = preg_replace('/[^a-z0-9]/', '', strtolower($prefix)) ?: 'rnd';
        return substr($clean, 0, 12) . '_' . bin2hex(random_bytes(12));
    }

    private static function parseIdempotencyKey(string $raw): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9._:-]/', '', trim($raw)) ?? '';
        if (strlen($clean) < 8 || strlen($clean) > 80) {
            throw new InvalidArgumentException('A valid idempotency_key (8-80 characters) is required.');
        }
        return $clean;
    }

    /**
     * Strictly validate a game and confirm server-authoritative points are enabled.
     *
     * @return array{game: array<string, mixed>, spec: array<string, mixed>, slug: string, engine: string}
     */
    private static function resolvePlayableGame(int $gameId, string $slug): array
    {
        $game = $gameId > 0 ? GameService::findGame($gameId) : GameService::findGameBySlug($slug);
        if (!$game) {
            throw new InvalidArgumentException('Game not found.');
        }
        if (empty($game['is_active'])) {
            throw new RuntimeException('This game is currently disabled by Admin.', 403);
        }
        if (isset($game['demo_enabled']) && empty($game['demo_enabled'])) {
            throw new RuntimeException('Demo mode is currently disabled for this game.', 403);
        }
        if (!empty($game['maintenance_mode'])) {
            throw new RuntimeException('This game is currently in maintenance mode.', 403);
        }
        $resolvedSlug = strtolower(trim((string) ($game['slug'] ?? '')));
        $spec = DemoEngine::specForSlug($resolvedSlug);
        if ($spec === null) {
            throw new RuntimeException('Server-side calculation is not available for this game.', 403);
        }
        $engine = (string) ($spec['engine'] ?? '');
        if ($engine === 'fish' || DemoEngine::isPointsDisabled($resolvedSlug)) {
            throw new RuntimeException('DEMO_POINTS_DISABLED: Virtual points play is disabled for client-canvas arcade games. Visual free-play only.', 403);
        }
        return ['game' => $game, 'spec' => $spec, 'slug' => $resolvedSlug, 'engine' => $engine];
    }

    /**
     * Strict bet parser rejecting negative, zero (unless allowed free spin), NaN, Infinity,
     * scientific notation, arrays, booleans, or values outside server game limits.
     */
    private static function parseStrictBet(mixed $rawBet, array $game, bool $allowZero = false): float
    {
        if (is_bool($rawBet) || is_array($rawBet) || is_object($rawBet) || $rawBet === null) {
            throw new InvalidArgumentException('Invalid bet amount.');
        }
        $str = trim((string) $rawBet);
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $str)) {
            throw new InvalidArgumentException('Bet amount must be a positive number with at most 2 decimals.');
        }
        $bet = round((float) $str, 2);
        if (!is_finite($bet)) {
            throw new InvalidArgumentException('Invalid bet amount.');
        }
        $minBet = max(1.0, (float) ($game['demo_min_bet'] ?? 10));
        $maxBet = max($minBet, (float) ($game['demo_max_bet'] ?? 500));
        if ($allowZero && $bet === 0.0) {
            return 0.0;
        }
        if ($bet < $minBet || $bet > $maxBet) {
            throw new InvalidArgumentException('Demo bet must be between ' . number_format($minBet, 0) . ' and ' . number_format($maxBet, 0) . ' PTS.');
        }
        return $bet;
    }

    private static function findOrInitWalletIndex(StorageInterface $store, array &$wallets, string $actor, ?int $userId): int
    {
        foreach ($wallets as $i => $w) {
            if (($w['actor_key'] ?? '') === $actor) {
                return $i;
            }
        }
        $wallets[] = [
            'id' => $store->nextId($wallets),
            'actor_key' => $actor,
            'user_id' => $userId,
            'balance' => self::DEFAULT_BALANCE,
            'total_rounds' => 0,
            'total_wagered' => 0.0,
            'total_won' => 0.0,
            'reset_count' => 0,
            'created_at' => now_iso(),
            'updated_at' => now_iso(),
        ];
        return count($wallets) - 1;
    }

    private static function findHistoryByIdempotency(array $history, string $actor, string $key): ?array
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            $row = $history[$i];
            if (($row['actor_key'] ?? '') === $actor && ($row['idempotency_key'] ?? '') === $key) {
                return $row;
            }
        }
        return null;
    }

    private static function stateKey(string $actor, string $slug): string
    {
        return $actor . '|' . strtolower($slug);
    }

    /**
     * Read isolated demo wallet. Guests receive a read-only zero-balance snapshot without
     * persisting guest records into MySQL.
     */
    public static function getWallet(?array $user = null): array
    {
        if (!$user || empty($user['id'])) {
            return [
                'id' => 0,
                'actor_key' => 'guest:readonly',
                'user_id' => null,
                'balance' => self::DEFAULT_BALANCE,
                'total_rounds' => 0,
                'total_wagered' => 0.0,
                'total_won' => 0.0,
                'reset_count' => 0,
            ];
        }
        $actor = 'user:' . (int) $user['id'];
        $uid = (int) $user['id'];
        return DataService::store()->transaction(static function (StorageInterface $store) use ($actor, $uid): array {
            $wallets = $store->read('demo_wallets');
            $idx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);
            $store->write('demo_wallets', $wallets);
            return $wallets[$idx];
        });
    }

    public static function getGameState(?array $user, string $slug): array
    {
        if (!$user || empty($user['id']) || $slug === '') {
            return ['free_spins' => 0, 'charge' => 0, 'open_round' => null];
        }
        $actor = 'user:' . (int) $user['id'];
        $sKey = self::stateKey($actor, $slug);
        $states = DataService::read('demo_state');
        $st = isset($states[$sKey]) && is_array($states[$sKey]) ? $states[$sKey] : ['free_spins' => 0, 'charge' => 0];

        $openRound = null;
        $rounds = DataService::read('demo_rounds');
        for ($i = count($rounds) - 1; $i >= 0; $i--) {
            $r = $rounds[$i];
            if (($r['actor_key'] ?? '') === $actor
                && strtolower((string) ($r['slug'] ?? '')) === strtolower($slug)
                && ($r['status'] ?? '') === 'open'
            ) {
                if (($r['engine'] ?? '') === 'crash') {
                    $openRound = [
                        'round_id' => (string) $r['round_id'],
                        'engine' => 'crash',
                        'bet' => (float) ($r['bet'] ?? 0),
                        'started_at_ms' => (int) ($r['started_at_ms'] ?? 0),
                        'auto_cashout' => (float) ($r['auto_cashout'] ?? 0),
                    ];
                } elseif (($r['engine'] ?? '') === 'poker') {
                    $openRound = [
                        'round_id' => (string) $r['round_id'],
                        'engine' => 'poker',
                        'poker_mode' => (string) ($r['poker_mode'] ?? ''),
                        'bet' => (float) ($r['bet'] ?? 0),
                        'hand' => $r['hand'] ?? [],
                    ];
                }
                break;
            }
        }

        return [
            'free_spins' => (int) ($st['free_spins'] ?? 0),
            'charge' => (int) ($st['charge'] ?? 0),
            'open_round' => $openRound,
        ];
    }

    public static function resetWallet(?array $user = null): array
    {
        self::requireActiveActor($user);
        // Clean-start policy: never auto-refill free demo points. Returns current isolated wallet.
        return self::getWallet($user);
    }

    public static function getHistory(?array $user = null, string $slug = '', int $limit = 40): array
    {
        if (!$user || empty($user['id'])) {
            return [];
        }
        $actor = 'user:' . (int) $user['id'];
        $slugNorm = strtolower(trim($slug));
        $rows = array_reverse(DataService::read('demo_history'));
        $out = [];
        foreach ($rows as $row) {
            if (($row['actor_key'] ?? '') !== $actor) {
                continue;
            }
            if ($slugNorm !== '' && strtolower((string) ($row['slug'] ?? '')) !== $slugNorm) {
                continue;
            }
            $out[] = $row;
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    /**
     * Play a single-phase server-authoritative round:
     * Slots (24), Wheel (3), Lottery (1), Sports (1), Cockfight (1).
     *
     * @param array<string, mixed> $playerInput
     * @return array<string, mixed>
     */
    public static function playInstantRound(
        ?array $user,
        int $gameId,
        string $slug,
        mixed $rawBet,
        array $playerInput,
        string $rawIdempKey
    ): array {
        $actor = self::requireActiveActor($user);
        $uid = (int) $user['id'];
        $cleanKey = self::parseIdempotencyKey($rawIdempKey);
        $resolved = self::resolvePlayableGame($gameId, $slug);
        $game = $resolved['game'];
        $spec = $resolved['spec'];
        $resolvedSlug = $resolved['slug'];
        $engine = $resolved['engine'];

        if ($engine === 'crash') {
            throw new InvalidArgumentException('Crash games must use crash_start and crash_cashout actions.');
        }
        if ($engine === 'poker') {
            throw new InvalidArgumentException('Poker games must use poker_deal and poker_act actions.');
        }

        $isGridSlot = in_array($engine, ['slot_card_cascade', 'slot_ways_cascade', 'slot_cluster_feature'], true);
        $requestedBet = self::parseStrictBet($rawBet, $game, $isGridSlot);
        $sKey = self::stateKey($actor, $resolvedSlug);

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $actor, $uid, $game, $spec, $resolvedSlug, $engine, $isGridSlot, $requestedBet, $playerInput, $cleanKey, $sKey
        ): array {
            $wallets = $store->read('demo_wallets');
            $history = $store->read('demo_history');
            $states = $store->read('demo_state');
            $wIdx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);

            // Replay / duplicate submission protection inside locked transaction
            $dup = self::findHistoryByIdempotency($history, $actor, $cleanKey);
            if ($dup !== null) {
                return [
                    'duplicate' => true,
                    'balance' => round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2),
                    'entry' => $dup,
                    'outcome' => $dup['outcome'] ?? null,
                    'free_spins' => (int) ($states[$sKey]['free_spins'] ?? 0),
                    'charge' => (int) ($states[$sKey]['charge'] ?? 0),
                ];
            }

            $curState = isset($states[$sKey]) && is_array($states[$sKey])
                ? $states[$sKey]
                : ['free_spins' => 0, 'free_spin_bet' => 0.0, 'charge' => 0];
            $freeSpins = max(0, (int) ($curState['free_spins'] ?? 0));
            $freeSpinBet = max(0.0, (float) ($curState['free_spin_bet'] ?? 0.0));
            $charge = max(0, min(100, (int) ($curState['charge'] ?? 0)));

            // Only grid slots support server-tracked free spins (bet === 0)
            if ($requestedBet === 0.0 && (!$isGridSlot || $engine === 'slot_cluster_feature' || $freeSpins <= 0)) {
                throw new InvalidArgumentException('Bet amount must be within the allowed game limits.');
            }

            $outcome = match ($engine) {
                'slot_card_cascade', 'slot_ways_cascade', 'slot_cluster_feature' =>
                    DemoEngine::playGridSlot($spec, $requestedBet, $freeSpins, $charge, $freeSpinBet),
                'slot_multiplier_reel' =>
                    DemoEngine::playMultiplierSlot($spec, $requestedBet),
                'slot_classic_3reel' =>
                    DemoEngine::playClassic3Reel($spec, $requestedBet),
                'wheel' =>
                    DemoEngine::playWheel($spec, $requestedBet, (string) ($playerInput['pick'] ?? '')),
                'lottery' =>
                    DemoEngine::playLottery($requestedBet, is_array($playerInput['numbers'] ?? null) ? $playerInput['numbers'] : []),
                'sports' =>
                    DemoEngine::playSports($requestedBet, (string) ($playerInput['match_id'] ?? ''), (string) ($playerInput['pick'] ?? '')),
                'cockfight' =>
                    DemoEngine::playCockfight($requestedBet, (string) ($playerInput['side'] ?? '')),
                default => throw new RuntimeException('Unsupported game engine.'),
            };

            $chargedBet = round((float) ($outcome['charged_bet'] ?? $requestedBet), 2);
            $payout = round(max(0.0, (float) ($outcome['payout'] ?? 0.0)), 2);

            $balBefore = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
            if ($chargedBet > $balBefore) {
                throw new RuntimeException('Insufficient Game Wallet PTS. Lower your bet or check your balance.');
            }
            $balAfter = round($balBefore - $chargedBet + $payout, 2);
            $net = round($payout - $chargedBet, 2);

            if ($isGridSlot) {
                $states[$sKey] = [
                    'free_spins' => (int) ($outcome['free_spins_after'] ?? 0),
                    'free_spin_bet' => (float) ($outcome['free_spin_bet_after'] ?? 0.0),
                    'charge' => (int) ($outcome['charge_after'] ?? 0),
                    'updated_at' => now_iso(),
                ];
                $store->write('demo_state', $states);
            }

            $wallets[$wIdx]['balance'] = $balAfter;
            $wallets[$wIdx]['total_rounds'] = ((int) ($wallets[$wIdx]['total_rounds'] ?? 0)) + 1;
            $wallets[$wIdx]['total_wagered'] = round(((float) ($wallets[$wIdx]['total_wagered'] ?? 0)) + $chargedBet, 2);
            $wallets[$wIdx]['total_won'] = round(((float) ($wallets[$wIdx]['total_won'] ?? 0)) + $payout, 2);
            $wallets[$wIdx]['updated_at'] = now_iso();
            $store->write('demo_wallets', $wallets);

            $entry = [
                'id' => $store->nextId($history),
                'idempotency_key' => $cleanKey,
                'actor_key' => $actor,
                'user_id' => $uid,
                'game_id' => (int) ($game['id'] ?? 0),
                'slug' => $resolvedSlug,
                'game_title' => (string) ($game['title'] ?? ''),
                'provider_code' => (string) ($game['provider_code'] ?? ''),
                'bet' => $chargedBet,
                'payout' => $payout,
                'net' => $net,
                'multiplier' => round((float) ($outcome['multiplier'] ?? 0.0), 4),
                'balance_before' => $balBefore,
                'balance_after' => $balAfter,
                'result' => (string) ($outcome['summary'] ?? ($payout > 0 ? 'Win' : 'No match')),
                'outcome' => $outcome,
                'server_verified' => true,
                'time' => date('H:i:s'),
                'created_at' => now_iso(),
            ];
            $history[] = $entry;
            if (count($history) > self::MAX_HISTORY_STORED) {
                $history = array_slice($history, -self::MAX_HISTORY_STORED);
            }
            $store->write('demo_history', $history);

            return [
                'duplicate' => false,
                'balance' => $balAfter,
                'entry' => $entry,
                'outcome' => $outcome,
                'free_spins' => $isGridSlot ? (int) ($outcome['free_spins_after'] ?? 0) : 0,
                'charge' => $isGridSlot ? (int) ($outcome['charge_after'] ?? 0) : 0,
            ];
        });
    }

    /**
     * Phase 1 Crash: deduct bet atomically & store secret server-side crash point.
     *
     * @return array<string, mixed>
     */
    public static function crashStart(
        ?array $user,
        int $gameId,
        string $slug,
        mixed $rawBet,
        mixed $rawAutoCashout,
        string $rawIdempKey
    ): array {
        $actor = self::requireActiveActor($user);
        $uid = (int) $user['id'];
        $cleanKey = self::parseIdempotencyKey($rawIdempKey);
        $resolved = self::resolvePlayableGame($gameId, $slug);
        if ($resolved['engine'] !== 'crash') {
            throw new InvalidArgumentException('Game is not a crash flight game.');
        }
        $game = $resolved['game'];
        $spec = $resolved['spec'];
        $resolvedSlug = $resolved['slug'];
        $bet = self::parseStrictBet($rawBet, $game, false);
        $maxCap = min(DemoEngine::MAX_MULTIPLIER_HARD_CAP, max(2.0, (float) ($spec['maxCap'] ?? 50.0)));

        $autoCashout = 0.0;
        if ($rawAutoCashout !== null && $rawAutoCashout !== '' && $rawAutoCashout !== 0 && $rawAutoCashout !== '0') {
            if (!is_numeric($rawAutoCashout) || !is_finite((float) $rawAutoCashout)) {
                throw new InvalidArgumentException('Invalid auto-cashout target.');
            }
            $val = round((float) $rawAutoCashout, 2);
            if ($val > 0.0 && ($val < 1.1 || $val > $maxCap)) {
                throw new InvalidArgumentException('Auto-cashout target must be between 1.10x and ' . number_format($maxCap, 2) . 'x.');
            }
            $autoCashout = $val;
        }

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $actor, $uid, $game, $spec, $resolvedSlug, $bet, $autoCashout, $cleanKey, $maxCap
        ): array {
            $wallets = $store->read('demo_wallets');
            $rounds = $store->read('demo_rounds');
            $history = $store->read('demo_history');
            $wIdx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);

            // Idempotency check on start
            for ($i = count($rounds) - 1; $i >= 0; $i--) {
                $r = $rounds[$i];
                if (($r['actor_key'] ?? '') === $actor && ($r['start_key'] ?? '') === $cleanKey) {
                    return [
                        'duplicate' => true,
                        'round_id' => (string) $r['round_id'],
                        'status' => (string) $r['status'],
                        'bet' => (float) $r['bet'],
                        'started_at_ms' => (int) $r['started_at_ms'],
                        'speed_rate' => (float) ($spec['speedRate'] ?? 0.145),
                        'max_cap' => $maxCap,
                        'auto_cashout' => (float) ($r['auto_cashout'] ?? 0),
                        'balance' => round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2),
                    ];
                }
            }

            // Auto-close any expired/crashed open round for this actor & game before launching a new one
            $nowMs = self::nowMs();
            $changedHistory = false;
            for ($i = count($rounds) - 1; $i >= 0; $i--) {
                $r = $rounds[$i];
                if (($r['actor_key'] ?? '') !== $actor || ($r['slug'] ?? '') !== $resolvedSlug || ($r['status'] ?? '') !== 'open') {
                    continue;
                }
                $elapsed = max(0, $nowMs - (int) ($r['started_at_ms'] ?? $nowMs));
                $curM = DemoEngine::crashMultiplierAt($spec, $elapsed);
                $cp = (float) ($r['crash_point'] ?? 1.01);
                if ($curM >= $cp) {
                    $rounds[$i]['status'] = 'settled';
                    $rounds[$i]['payout'] = 0.0;
                    $rounds[$i]['exit_mult'] = 0.0;
                    $rounds[$i]['settled_at'] = now_iso();
                    $history[] = [
                        'id' => $store->nextId($history),
                        'idempotency_key' => 'auto_crash:' . $r['round_id'],
                        'actor_key' => $actor,
                        'user_id' => $uid,
                        'game_id' => (int) ($r['game_id'] ?? 0),
                        'slug' => $resolvedSlug,
                        'game_title' => (string) ($r['game_title'] ?? ''),
                        'provider_code' => (string) ($r['provider_code'] ?? ''),
                        'bet' => round((float) $r['bet'], 2),
                        'payout' => 0.0,
                        'net' => -round((float) $r['bet'], 2),
                        'multiplier' => 0.0,
                        'balance_before' => round((float) ($wallets[$wIdx]['balance'] ?? 0), 2),
                        'balance_after' => round((float) ($wallets[$wIdx]['balance'] ?? 0), 2),
                        'result' => 'Crashed @ ' . number_format($cp, 2) . 'x',
                        'server_verified' => true,
                        'time' => date('H:i:s'),
                        'created_at' => now_iso(),
                    ];
                    $changedHistory = true;
                } else {
                    throw new RuntimeException('You already have an active flight round for this game. Cash out first.');
                }
            }
            if ($changedHistory) {
                if (count($history) > self::MAX_HISTORY_STORED) {
                    $history = array_slice($history, -self::MAX_HISTORY_STORED);
                }
                $store->write('demo_history', $history);
            }

            $balBefore = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
            if ($bet > $balBefore) {
                throw new RuntimeException('Insufficient Game Wallet PTS. Lower your bet or check your balance.');
            }
            $balAfter = round($balBefore - $bet, 2);

            $wallets[$wIdx]['balance'] = $balAfter;
            $wallets[$wIdx]['total_rounds'] = ((int) ($wallets[$wIdx]['total_rounds'] ?? 0)) + 1;
            $wallets[$wIdx]['total_wagered'] = round(((float) ($wallets[$wIdx]['total_wagered'] ?? 0)) + $bet, 2);
            $wallets[$wIdx]['updated_at'] = now_iso();
            $store->write('demo_wallets', $wallets);

            $roundId = self::makeRoundId('cr');
            $crashPoint = DemoEngine::rollCrashPoint($spec);
            $rounds[] = [
                'round_id' => $roundId,
                'start_key' => $cleanKey,
                'settle_key' => '',
                'actor_key' => $actor,
                'user_id' => $uid,
                'game_id' => (int) ($game['id'] ?? 0),
                'slug' => $resolvedSlug,
                'game_title' => (string) ($game['title'] ?? ''),
                'provider_code' => (string) ($game['provider_code'] ?? ''),
                'engine' => 'crash',
                'bet' => $bet,
                'auto_cashout' => $autoCashout,
                'crash_point' => $crashPoint, // SECRET — NEVER returned until settled
                'started_at_ms' => $nowMs,
                'balance_before_start' => $balBefore,
                'status' => 'open',
                'payout' => 0.0,
                'exit_mult' => 0.0,
                'created_at' => now_iso(),
                'settled_at' => null,
            ];
            if (count($rounds) > self::MAX_OPEN_ROUNDS_STORED) {
                $rounds = array_slice($rounds, -self::MAX_OPEN_ROUNDS_STORED);
            }
            $store->write('demo_rounds', $rounds);

            return [
                'duplicate' => false,
                'round_id' => $roundId,
                'status' => 'open',
                'bet' => $bet,
                'started_at_ms' => $nowMs,
                'speed_rate' => (float) ($spec['speedRate'] ?? 0.145),
                'max_cap' => $maxCap,
                'auto_cashout' => $autoCashout,
                'balance' => $balAfter,
            ];
        });
    }

    /**
     * Phase 2 Crash: settle strictly using server clock vs secret server-side crash point.
     *
     * @return array<string, mixed>
     */
    public static function crashCashout(?array $user, string $roundId, string $rawIdempKey): array
    {
        $actor = self::requireActiveActor($user);
        $uid = (int) $user['id'];
        $cleanKey = self::parseIdempotencyKey($rawIdempKey);
        $cleanRoundId = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($roundId)) ?? '';
        if ($cleanRoundId === '') {
            throw new InvalidArgumentException('round_id is required.');
        }

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $actor, $uid, $cleanRoundId, $cleanKey
        ): array {
            $wallets = $store->read('demo_wallets');
            $rounds = $store->read('demo_rounds');
            $history = $store->read('demo_history');
            $wIdx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);

            $rIdx = -1;
            foreach ($rounds as $i => $r) {
                if (($r['round_id'] ?? '') === $cleanRoundId) {
                    $rIdx = $i;
                    break;
                }
            }
            if ($rIdx === -1) {
                throw new InvalidArgumentException('Crash round not found.');
            }
            $round = $rounds[$rIdx];
            if (($round['actor_key'] ?? '') !== $actor || ($round['engine'] ?? '') !== 'crash') {
                throw new RuntimeException('You are not authorized to settle this round.', 403);
            }

            // Already settled -> idempotent replay response
            if (($round['status'] ?? '') !== 'open') {
                $existingEntry = self::findHistoryByIdempotency($history, $actor, (string) ($round['settle_key'] ?? ''));
                return [
                    'duplicate' => true,
                    'round_id' => $cleanRoundId,
                    'won' => ((float) ($round['payout'] ?? 0)) > 0,
                    'exit_mult' => (float) ($round['exit_mult'] ?? 0),
                    'crash_point' => (float) ($round['crash_point'] ?? 0),
                    'payout' => (float) ($round['payout'] ?? 0),
                    'balance' => round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2),
                    'entry' => $existingEntry,
                ];
            }

            $spec = DemoEngine::specForSlug((string) ($round['slug'] ?? ''));
            if ($spec === null) {
                throw new RuntimeException('Game specification unavailable.');
            }

            $nowMs = self::nowMs();
            $elapsedMs = max(0, $nowMs - (int) ($round['started_at_ms'] ?? $nowMs));
            $currentM = DemoEngine::crashMultiplierAt($spec, $elapsedMs);
            $crashPoint = (float) ($round['crash_point'] ?? 1.01);
            $autoTarget = (float) ($round['auto_cashout'] ?? 0.0);
            $bet = round((float) ($round['bet'] ?? 0.0), 2);

            $won = false;
            $exitMult = 0.0;
            if ($autoTarget >= 1.1 && $autoTarget < $crashPoint && $currentM >= $autoTarget) {
                $won = true;
                $exitMult = $autoTarget;
            } elseif ($currentM < $crashPoint) {
                $won = true;
                $exitMult = $currentM;
            }

            $payout = $won ? round($bet * min(DemoEngine::MAX_MULTIPLIER_HARD_CAP, $exitMult), 2) : 0.0;
            $balBeforeSettle = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
            $balAfter = round($balBeforeSettle + $payout, 2);

            $wallets[$wIdx]['balance'] = $balAfter;
            $wallets[$wIdx]['total_won'] = round(((float) ($wallets[$wIdx]['total_won'] ?? 0)) + $payout, 2);
            $wallets[$wIdx]['updated_at'] = now_iso();
            $store->write('demo_wallets', $wallets);

            $rounds[$rIdx]['status'] = 'settled';
            $rounds[$rIdx]['settle_key'] = $cleanKey;
            $rounds[$rIdx]['exit_mult'] = $exitMult;
            $rounds[$rIdx]['payout'] = $payout;
            $rounds[$rIdx]['settled_at'] = now_iso();
            $store->write('demo_rounds', $rounds);

            $summary = $won
                ? ('Cashed @ ' . number_format($exitMult, 2) . 'x')
                : ('Crashed @ ' . number_format($crashPoint, 2) . 'x');

            $entry = [
                'id' => $store->nextId($history),
                'idempotency_key' => $cleanKey,
                'actor_key' => $actor,
                'user_id' => $uid,
                'game_id' => (int) ($round['game_id'] ?? 0),
                'slug' => (string) ($round['slug'] ?? ''),
                'game_title' => (string) ($round['game_title'] ?? ''),
                'provider_code' => (string) ($round['provider_code'] ?? ''),
                'bet' => $bet,
                'payout' => $payout,
                'net' => round($payout - $bet, 2),
                'multiplier' => $won ? $exitMult : 0.0,
                'balance_before' => round((float) ($round['balance_before_start'] ?? ($balBeforeSettle + $bet)), 2),
                'balance_after' => $balAfter,
                'result' => $summary,
                'server_verified' => true,
                'time' => date('H:i:s'),
                'created_at' => now_iso(),
            ];
            $history[] = $entry;
            if (count($history) > self::MAX_HISTORY_STORED) {
                $history = array_slice($history, -self::MAX_HISTORY_STORED);
            }
            $store->write('demo_history', $history);

            return [
                'duplicate' => false,
                'round_id' => $cleanRoundId,
                'won' => $won,
                'exit_mult' => $exitMult,
                'crash_point' => $crashPoint,
                'payout' => $payout,
                'balance' => $balAfter,
                'entry' => $entry,
            ];
        });
    }

    /**
     * Check an active crash round against server clock without ever leaking a future crash_point.
     * Auto-settles as crashed (0 payout) if elapsed server time has passed the secret crash point.
     *
     * @return array<string, mixed>
     */
    public static function crashCheck(?array $user, string $roundId): array
    {
        $actor = self::requireActiveActor($user);
        $uid = (int) $user['id'];
        $cleanRoundId = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($roundId)) ?? '';
        if ($cleanRoundId === '') {
            throw new InvalidArgumentException('round_id is required.');
        }

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $actor, $uid, $cleanRoundId
        ): array {
            $wallets = $store->read('demo_wallets');
            $rounds = $store->read('demo_rounds');
            $history = $store->read('demo_history');
            $wIdx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);

            $rIdx = -1;
            foreach ($rounds as $i => $r) {
                if (($r['round_id'] ?? '') === $cleanRoundId) {
                    $rIdx = $i;
                    break;
                }
            }
            if ($rIdx === -1) {
                throw new InvalidArgumentException('Crash round not found.');
            }
            $round = $rounds[$rIdx];
            if (($round['actor_key'] ?? '') !== $actor || ($round['engine'] ?? '') !== 'crash') {
                throw new RuntimeException('You are not authorized to inspect this round.', 403);
            }

            if (($round['status'] ?? '') !== 'open') {
                $existingEntry = self::findHistoryByIdempotency($history, $actor, (string) ($round['settle_key'] ?? ''));
                return [
                    'settled' => true,
                    'crashed' => ((float) ($round['payout'] ?? 0)) <= 0.0,
                    'won' => ((float) ($round['payout'] ?? 0)) > 0.0,
                    'exit_mult' => (float) ($round['exit_mult'] ?? 0),
                    'crash_point' => (float) ($round['crash_point'] ?? 0),
                    'payout' => (float) ($round['payout'] ?? 0),
                    'balance' => round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2),
                    'entry' => $existingEntry,
                ];
            }

            $spec = DemoEngine::specForSlug((string) ($round['slug'] ?? ''));
            if ($spec === null) {
                throw new RuntimeException('Game specification unavailable.');
            }

            $nowMs = self::nowMs();
            $elapsedMs = max(0, $nowMs - (int) ($round['started_at_ms'] ?? $nowMs));
            $currentM = DemoEngine::crashMultiplierAt($spec, $elapsedMs);
            $crashPoint = (float) ($round['crash_point'] ?? 1.01);
            $autoTarget = (float) ($round['auto_cashout'] ?? 0.0);
            $bet = round((float) ($round['bet'] ?? 0.0), 2);

            if ($autoTarget >= 1.1 && $autoTarget < $crashPoint && $currentM >= $autoTarget) {
                $payout = round($bet * min(DemoEngine::MAX_MULTIPLIER_HARD_CAP, $autoTarget), 2);
                $balBeforeSettle = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
                $balAfter = round($balBeforeSettle + $payout, 2);
                $settleKey = 'auto_out:' . $cleanRoundId;

                $wallets[$wIdx]['balance'] = $balAfter;
                $wallets[$wIdx]['total_won'] = round(((float) ($wallets[$wIdx]['total_won'] ?? 0)) + $payout, 2);
                $wallets[$wIdx]['updated_at'] = now_iso();
                $store->write('demo_wallets', $wallets);

                $rounds[$rIdx]['status'] = 'settled';
                $rounds[$rIdx]['settle_key'] = $settleKey;
                $rounds[$rIdx]['exit_mult'] = $autoTarget;
                $rounds[$rIdx]['payout'] = $payout;
                $rounds[$rIdx]['settled_at'] = now_iso();
                $store->write('demo_rounds', $rounds);

                $entry = [
                    'id' => $store->nextId($history),
                    'idempotency_key' => $settleKey,
                    'actor_key' => $actor,
                    'user_id' => $uid,
                    'game_id' => (int) ($round['game_id'] ?? 0),
                    'slug' => (string) ($round['slug'] ?? ''),
                    'game_title' => (string) ($round['game_title'] ?? ''),
                    'provider_code' => (string) ($round['provider_code'] ?? ''),
                    'bet' => $bet,
                    'payout' => $payout,
                    'net' => round($payout - $bet, 2),
                    'multiplier' => $autoTarget,
                    'balance_before' => round((float) ($round['balance_before_start'] ?? ($balBeforeSettle + $bet)), 2),
                    'balance_after' => $balAfter,
                    'result' => 'Cashed @ ' . number_format($autoTarget, 2) . 'x',
                    'server_verified' => true,
                    'time' => date('H:i:s'),
                    'created_at' => now_iso(),
                ];
                $history[] = $entry;
                if (count($history) > self::MAX_HISTORY_STORED) {
                    $history = array_slice($history, -self::MAX_HISTORY_STORED);
                }
                $store->write('demo_history', $history);

                return [
                    'settled' => true,
                    'crashed' => false,
                    'won' => true,
                    'exit_mult' => $autoTarget,
                    'crash_point' => $crashPoint,
                    'payout' => $payout,
                    'balance' => $balAfter,
                    'entry' => $entry,
                ];
            }

            if ($currentM >= $crashPoint) {
                $settleKey = 'auto_crash:' . $cleanRoundId;
                $rounds[$rIdx]['status'] = 'settled';
                $rounds[$rIdx]['settle_key'] = $settleKey;
                $rounds[$rIdx]['exit_mult'] = 0.0;
                $rounds[$rIdx]['payout'] = 0.0;
                $rounds[$rIdx]['settled_at'] = now_iso();
                $store->write('demo_rounds', $rounds);

                $balNow = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
                $entry = [
                    'id' => $store->nextId($history),
                    'idempotency_key' => $settleKey,
                    'actor_key' => $actor,
                    'user_id' => $uid,
                    'game_id' => (int) ($round['game_id'] ?? 0),
                    'slug' => (string) ($round['slug'] ?? ''),
                    'game_title' => (string) ($round['game_title'] ?? ''),
                    'provider_code' => (string) ($round['provider_code'] ?? ''),
                    'bet' => $bet,
                    'payout' => 0.0,
                    'net' => -$bet,
                    'multiplier' => 0.0,
                    'balance_before' => round((float) ($round['balance_before_start'] ?? ($balNow + $bet)), 2),
                    'balance_after' => $balNow,
                    'result' => 'Crashed @ ' . number_format($crashPoint, 2) . 'x',
                    'server_verified' => true,
                    'time' => date('H:i:s'),
                    'created_at' => now_iso(),
                ];
                $history[] = $entry;
                if (count($history) > self::MAX_HISTORY_STORED) {
                    $history = array_slice($history, -self::MAX_HISTORY_STORED);
                }
                $store->write('demo_history', $history);

                return [
                    'settled' => true,
                    'crashed' => true,
                    'won' => false,
                    'exit_mult' => 0.0,
                    'crash_point' => $crashPoint,
                    'payout' => 0.0,
                    'balance' => $balNow,
                    'entry' => $entry,
                ];
            }

            // Still in flight — NEVER expose crash_point
            return [
                'settled' => false,
                'crashed' => false,
                'current_m' => $currentM,
                'elapsed_ms' => $elapsedMs,
            ];
        });
    }

    /**
     * Phase 1 Poker: deduct bet atomically & deal from a CSPRNG deck held strictly on the server.
     *
     * @return array<string, mixed>
     */
    public static function pokerDeal(
        ?array $user,
        int $gameId,
        string $slug,
        mixed $rawBet,
        string $rawIdempKey
    ): array {
        $actor = self::requireActiveActor($user);
        $uid = (int) $user['id'];
        $cleanKey = self::parseIdempotencyKey($rawIdempKey);
        $resolved = self::resolvePlayableGame($gameId, $slug);
        if ($resolved['engine'] !== 'poker') {
            throw new InvalidArgumentException('Game is not a poker game.');
        }
        $game = $resolved['game'];
        $spec = $resolved['spec'];
        $resolvedSlug = $resolved['slug'];
        $pokerMode = (string) ($spec['pokerMode'] ?? 'video_poker');
        $bet = self::parseStrictBet($rawBet, $game, false);

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $actor, $uid, $game, $resolvedSlug, $pokerMode, $bet, $cleanKey
        ): array {
            $wallets = $store->read('demo_wallets');
            $rounds = $store->read('demo_rounds');
            $wIdx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);

            for ($i = count($rounds) - 1; $i >= 0; $i--) {
                $r = $rounds[$i];
                if (($r['actor_key'] ?? '') === $actor && ($r['start_key'] ?? '') === $cleanKey) {
                    return [
                        'duplicate' => true,
                        'round_id' => (string) $r['round_id'],
                        'poker_mode' => (string) $r['poker_mode'],
                        'bet' => (float) $r['bet'],
                        'hand' => $r['hand'],
                        'status' => (string) $r['status'],
                        'balance' => round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2),
                    ];
                }
            }

            foreach ($rounds as $r) {
                if (($r['actor_key'] ?? '') === $actor && ($r['slug'] ?? '') === $resolvedSlug && ($r['status'] ?? '') === 'open') {
                    throw new RuntimeException('Finish your active hand before dealing a new one.');
                }
            }

            $balBefore = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
            if ($bet > $balBefore) {
                throw new RuntimeException('Insufficient Game Wallet PTS. Lower your bet or check your balance.');
            }
            $balAfter = round($balBefore - $bet, 2);

            $wallets[$wIdx]['balance'] = $balAfter;
            $wallets[$wIdx]['total_rounds'] = ((int) ($wallets[$wIdx]['total_rounds'] ?? 0)) + 1;
            $wallets[$wIdx]['total_wagered'] = round(((float) ($wallets[$wIdx]['total_wagered'] ?? 0)) + $bet, 2);
            $wallets[$wIdx]['updated_at'] = now_iso();
            $store->write('demo_wallets', $wallets);

            $deck = DemoEngine::makeDeck();
            $isKingdom = $pokerMode === 'kingdom_3card';
            $hand = array_splice($deck, 0, $isKingdom ? 3 : 5);
            $dealer = $isKingdom ? array_splice($deck, 0, 3) : [];
            $roundId = self::makeRoundId('pk');

            $rounds[] = [
                'round_id' => $roundId,
                'start_key' => $cleanKey,
                'settle_key' => '',
                'actor_key' => $actor,
                'user_id' => $uid,
                'game_id' => (int) ($game['id'] ?? 0),
                'slug' => $resolvedSlug,
                'game_title' => (string) ($game['title'] ?? ''),
                'provider_code' => (string) ($game['provider_code'] ?? ''),
                'engine' => 'poker',
                'poker_mode' => $pokerMode,
                'bet' => $bet,
                'hand' => $hand,
                'dealer' => $dealer, // SECRET until settled
                'deck' => $deck,     // SECRET — never exposed to client
                'balance_before_start' => $balBefore,
                'status' => 'open',
                'payout' => 0.0,
                'created_at' => now_iso(),
                'settled_at' => null,
            ];
            if (count($rounds) > self::MAX_OPEN_ROUNDS_STORED) {
                $rounds = array_slice($rounds, -self::MAX_OPEN_ROUNDS_STORED);
            }
            $store->write('demo_rounds', $rounds);

            return [
                'duplicate' => false,
                'round_id' => $roundId,
                'poker_mode' => $pokerMode,
                'bet' => $bet,
                'hand' => $hand,
                'player_eval_preview' => $isKingdom ? DemoEngine::eval3CardPoker($hand)['name'] : '',
                'status' => 'open',
                'balance' => $balAfter,
            ];
        });
    }

    /**
     * Phase 2 Poker: draw held cards (video_poker) or play/fold showdown (kingdom_3card) server-side.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function pokerAct(?array $user, string $roundId, array $payload, string $rawIdempKey): array
    {
        $actor = self::requireActiveActor($user);
        $uid = (int) $user['id'];
        $cleanKey = self::parseIdempotencyKey($rawIdempKey);
        $cleanRoundId = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($roundId)) ?? '';
        if ($cleanRoundId === '') {
            throw new InvalidArgumentException('round_id is required.');
        }

        return DataService::store()->transaction(static function (StorageInterface $store) use (
            $actor, $uid, $cleanRoundId, $payload, $cleanKey
        ): array {
            $wallets = $store->read('demo_wallets');
            $rounds = $store->read('demo_rounds');
            $history = $store->read('demo_history');
            $wIdx = self::findOrInitWalletIndex($store, $wallets, $actor, $uid);

            $rIdx = -1;
            foreach ($rounds as $i => $r) {
                if (($r['round_id'] ?? '') === $cleanRoundId) {
                    $rIdx = $i;
                    break;
                }
            }
            if ($rIdx === -1) {
                throw new InvalidArgumentException('Poker round not found.');
            }
            $round = $rounds[$rIdx];
            if (($round['actor_key'] ?? '') !== $actor || ($round['engine'] ?? '') !== 'poker') {
                throw new RuntimeException('You are not authorized to act on this round.', 403);
            }

            if (($round['status'] ?? '') !== 'open') {
                $existingEntry = self::findHistoryByIdempotency($history, $actor, (string) ($round['settle_key'] ?? ''));
                return [
                    'duplicate' => true,
                    'round_id' => $cleanRoundId,
                    'outcome' => $round['settlement'] ?? null,
                    'payout' => (float) ($round['payout'] ?? 0),
                    'balance' => round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2),
                    'entry' => $existingEntry,
                ];
            }

            $bet = round((float) ($round['bet'] ?? 0), 2);
            $mode = (string) ($round['poker_mode'] ?? 'video_poker');
            $hand = is_array($round['hand'] ?? null) ? $round['hand'] : [];
            $dealer = is_array($round['dealer'] ?? null) ? $round['dealer'] : [];
            $deck = is_array($round['deck'] ?? null) ? $round['deck'] : [];

            $settlement = [];
            $payout = 0.0;
            $mult = 0.0;
            $summary = '';

            if ($mode === 'kingdom_3card') {
                $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
                if (!in_array($decision, ['play', 'fold'], true)) {
                    throw new InvalidArgumentException('Decision must be "play" or "fold".');
                }
                if ($decision === 'fold') {
                    $mult = 0.5;
                    $payout = round($bet * 0.5, 2);
                    $summary = 'Folded hand';
                    $settlement = [
                        'poker_mode' => 'kingdom_3card',
                        'decision' => 'fold',
                        'hand' => $hand,
                        'dealer' => $dealer,
                        'outcome' => 'fold',
                        'multiplier' => $mult,
                        'payout' => $payout,
                        'summary' => $summary,
                    ];
                } else {
                    $pe = DemoEngine::eval3CardPoker($hand);
                    $de = DemoEngine::eval3CardPoker($dealer);
                    $won = $pe['score'] > $de['score'];
                    $tie = $pe['score'] === $de['score'];
                    $mult = $won ? (2.0 + ($pe['bonus'] >= 2 ? (float) $pe['bonus'] : 0.0)) : ($tie ? 1.0 : 0.0);
                    $payout = round($bet * $mult, 2);
                    $summary = $pe['name'] . ' vs ' . $de['name'];
                    $settlement = [
                        'poker_mode' => 'kingdom_3card',
                        'decision' => 'play',
                        'hand' => $hand,
                        'dealer' => $dealer,
                        'player_eval' => $pe,
                        'dealer_eval' => $de,
                        'outcome' => $won ? 'win' : ($tie ? 'tie' : 'lose'),
                        'multiplier' => $mult,
                        'payout' => $payout,
                        'summary' => $summary,
                    ];
                }
            } else {
                $holdRaw = $payload['hold'] ?? null;
                if (!is_array($holdRaw) || count($holdRaw) !== 5) {
                    throw new InvalidArgumentException('hold must be an array of 5 boolean flags.');
                }
                for ($i = 0; $i < 5; $i++) {
                    if (empty($holdRaw[$i])) {
                        $nextCard = array_pop($deck);
                        if (!is_array($nextCard)) {
                            throw new RuntimeException('Deck state corrupted.');
                        }
                        $hand[$i] = $nextCard;
                    }
                }
                $ev = DemoEngine::eval5CardPoker($hand);
                $mult = min(DemoEngine::MAX_MULTIPLIER_HARD_CAP, (float) $ev['mult']);
                $payout = round($bet * $mult, 2);
                $summary = $ev['name'] . ($mult > 0 ? (' (' . $ev['mult'] . 'x)') : '');
                $settlement = [
                    'poker_mode' => 'video_poker',
                    'hand' => $hand,
                    'eval' => $ev,
                    'multiplier' => $mult,
                    'payout' => $payout,
                    'summary' => $summary,
                ];
            }

            $balBeforeSettle = round((float) ($wallets[$wIdx]['balance'] ?? self::DEFAULT_BALANCE), 2);
            $balAfter = round($balBeforeSettle + $payout, 2);

            $wallets[$wIdx]['balance'] = $balAfter;
            $wallets[$wIdx]['total_won'] = round(((float) ($wallets[$wIdx]['total_won'] ?? 0)) + $payout, 2);
            $wallets[$wIdx]['updated_at'] = now_iso();
            $store->write('demo_wallets', $wallets);

            $rounds[$rIdx]['status'] = 'settled';
            $rounds[$rIdx]['settle_key'] = $cleanKey;
            $rounds[$rIdx]['payout'] = $payout;
            $rounds[$rIdx]['settlement'] = $settlement;
            $rounds[$rIdx]['deck'] = [];
            $rounds[$rIdx]['settled_at'] = now_iso();
            $store->write('demo_rounds', $rounds);

            $entry = [
                'id' => $store->nextId($history),
                'idempotency_key' => $cleanKey,
                'actor_key' => $actor,
                'user_id' => $uid,
                'game_id' => (int) ($round['game_id'] ?? 0),
                'slug' => (string) ($round['slug'] ?? ''),
                'game_title' => (string) ($round['game_title'] ?? ''),
                'provider_code' => (string) ($round['provider_code'] ?? ''),
                'bet' => $bet,
                'payout' => $payout,
                'net' => round($payout - $bet, 2),
                'multiplier' => $mult,
                'balance_before' => round((float) ($round['balance_before_start'] ?? ($balBeforeSettle + $bet)), 2),
                'balance_after' => $balAfter,
                'result' => substr($summary, 0, 120),
                'server_verified' => true,
                'time' => date('H:i:s'),
                'created_at' => now_iso(),
            ];
            $history[] = $entry;
            if (count($history) > self::MAX_HISTORY_STORED) {
                $history = array_slice($history, -self::MAX_HISTORY_STORED);
            }
            $store->write('demo_history', $history);

            return [
                'duplicate' => false,
                'round_id' => $cleanRoundId,
                'outcome' => $settlement,
                'payout' => $payout,
                'balance' => $balAfter,
                'entry' => $entry,
            ];
        });
    }

    public static function summaryStats(): array
    {
        $wallets = DataService::read('demo_wallets');
        $history = DataService::read('demo_history');
        $totalVirtualBal = 0.0;
        $totalRounds = 0;
        $totalWagered = 0.0;
        $totalWon = 0.0;
        foreach ($wallets as $w) {
            $totalVirtualBal += (float) ($w['balance'] ?? 0);
            $totalRounds += (int) ($w['total_rounds'] ?? 0);
            $totalWagered += (float) ($w['total_wagered'] ?? 0);
            $totalWon += (float) ($w['total_won'] ?? 0);
        }
        return [
            'wallet_count' => count($wallets),
            'history_count' => count($history),
            'total_virtual_balance' => round($totalVirtualBal, 2),
            'total_rounds' => $totalRounds,
            'total_wagered' => round($totalWagered, 2),
            'total_won' => round($totalWon, 2),
        ];
    }

    /**
     * Owner-only cleanup utility: clears isolated demo records and resets demo_wallets to 0.00.
     * NEVER touches legitimate users, real wallets, deposits, withdrawals, or transactions.
     */
    public static function wipeDemoRecords(bool $wipeHistory, bool $resetWallets, int $ownerId, string $ownerLabel): array
    {
        $summary = DataService::store()->transaction(static function (StorageInterface $store) use ($wipeHistory, $resetWallets): array {
            $historyDeleted = 0;
            $walletsReset = 0;
            if ($wipeHistory) {
                $hist = $store->read('demo_history');
                $historyDeleted = count($hist);
                $store->write('demo_history', []);
                $store->write('demo_rounds', []);
                $store->write('demo_state', []);
            }
            if ($resetWallets) {
                $wallets = $store->read('demo_wallets');
                foreach ($wallets as $i => $w) {
                    $wallets[$i]['balance'] = 0.00;
                    $wallets[$i]['total_rounds'] = 0;
                    $wallets[$i]['total_wagered'] = 0.00;
                    $wallets[$i]['total_won'] = 0.00;
                    $wallets[$i]['updated_at'] = now_iso();
                    $walletsReset++;
                }
                $store->write('demo_wallets', $wallets);
            }
            return [
                'history_deleted' => $historyDeleted,
                'wallets_reset' => $walletsReset,
            ];
        });
        AuditService::log('admin', $ownerId, $ownerLabel, 'wipe_demo_records', 'demo', 'clean_start', $summary);
        return $summary;
    }
}
