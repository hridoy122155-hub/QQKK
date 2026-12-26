<?php
declare(strict_types=1);

/**
 * Daily Bonus (Fully Automatic Credit), Reward Claims & Promotions Service
 *
 * - Evaluates ALL Admin-configured eligibility rules strictly server-side:
 *   enabled toggle, account status & wallet hold, campaign dates, daily claim window,
 *   minimum approved deposit, minimum VIP level, eligible member scope, cooldown hours,
 *   and deterministic server-day lock (daily_{uid}_{YYYY-MM-DD}).
 * - Never trusts bonus amounts, user IDs, or dates from client requests.
 * - Credits main wallet + writes immutable ledger entry + logs success/rejection atomically.
 * - Rejected attempts are recorded in daily_bonus_logs (NOT daily_bonus_claims) so a user
 *   who later satisfies deposit/VIP/window requirements can still claim on the same day.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class BonusService
{
    public static function dailyConfig(): array
    {
        $cfg = SettingsService::all()['daily_bonus'] ?? [];
        $rawAmounts = is_array($cfg['amounts'] ?? null) ? $cfg['amounts'] : [7, 12, 17, 22, 27, 37, 57];
        $amounts = array_values(array_map(static fn($v): float => max(0.0, money($v)), $rawAmounts));
        if (count($amounts) < 1) {
            $amounts = [7.0, 12.0, 17.0, 22.0, 27.0, 37.0, 57.0];
        }
        $scope = (string) ($cfg['eligible_scope'] ?? 'all_active');
        if (!in_array($scope, ['all_active', 'deposited', 'vip_min'], true)) {
            $scope = 'all_active';
        }
        $winStart = self::normalizeTimeHHMM((string) ($cfg['claim_window_start'] ?? ''));
        $winEnd = self::normalizeTimeHHMM((string) ($cfg['claim_window_end'] ?? ''));
        $minDeposit = max(0.0, money($cfg['min_deposit'] ?? 0));
        $requireDeposit = !empty($cfg['require_deposit']) || $minDeposit > 0 || $scope === 'deposited';

        return [
            'enabled' => !empty($cfg['enabled']),
            'amounts' => $amounts,
            'timezone' => self::safeTimezone((string) ($cfg['timezone'] ?? APP_TIMEZONE)),
            'reset_hour' => max(0, min(23, (int) ($cfg['reset_hour'] ?? 0))),
            'claim_window_start' => $winStart,
            'claim_window_end' => $winEnd,
            'cooldown_hours' => max(0, min(168, (int) ($cfg['cooldown_hours'] ?? 0))),
            'require_deposit' => $requireDeposit,
            'min_deposit' => $minDeposit,
            'min_vip_level' => max(0, min(20, (int) ($cfg['min_vip_level'] ?? 0))),
            'eligible_scope' => $scope,
            'starts_at' => trim((string) ($cfg['starts_at'] ?? '')),
            'ends_at' => trim((string) ($cfg['ends_at'] ?? '')),
            'rules' => (string) ($cfg['rules'] ?? 'Eligible members receive one automatic Daily Bonus per server day directly to their main wallet balance.'),
        ];
    }

    private static function safeTimezone(string $tz): string
    {
        $candidate = trim($tz);
        if ($candidate !== '') {
            try {
                new DateTimeZone($candidate);
                return $candidate;
            } catch (Throwable) {
                // fall back below
            }
        }
        return defined('APP_TIMEZONE') ? APP_TIMEZONE : 'UTC';
    }

    private static function normalizeTimeHHMM(string $raw): string
    {
        $v = trim($raw);
        if ($v === '') {
            return '';
        }
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $v, $m) !== 1) {
            return '';
        }
        $hh = (int) $m[1];
        $mm = (int) $m[2];
        if ($hh < 0 || $hh > 23 || $mm < 0 || $mm > 59) {
            return '';
        }
        return sprintf('%02d:%02d', $hh, $mm);
    }

    private static function nowInTz(string $tz): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable('now', new DateTimeZone(self::safeTimezone($tz)));
        } catch (Throwable) {
            return new DateTimeImmutable('now', new DateTimeZone('UTC'));
        }
    }

    private static function effectiveBonusDate(string $tz, int $resetHour, ?DateTimeImmutable $now = null): string
    {
        $dt = $now ?? self::nowInTz($tz);
        if ($resetHour > 0) {
            $dt = $dt->modify('-' . $resetHour . ' hours');
        }
        return $dt->format('Y-m-d');
    }

    private static function parseDateBoundary(string $raw, string $tz, bool $endOfDay): ?DateTimeImmutable
    {
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        try {
            $zone = new DateTimeZone(self::safeTimezone($tz));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) === 1) {
                $s .= $endOfDay ? ' 23:59:59' : ' 00:00:00';
            }
            $s = str_replace('T', ' ', $s);
            return new DateTimeImmutable($s, $zone);
        } catch (Throwable) {
            return null;
        }
    }

    private static function isWithinClaimWindow(DateTimeImmutable $now, string $startHHMM, string $endHHMM): bool
    {
        if ($startHHMM === '' && $endHHMM === '') {
            return true;
        }
        $cur = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        $start = $startHHMM !== '' ? (((int) substr($startHHMM, 0, 2)) * 60 + (int) substr($startHHMM, 3, 2)) : 0;
        $end = $endHHMM !== '' ? (((int) substr($endHHMM, 0, 2)) * 60 + (int) substr($endHHMM, 3, 2)) : (23 * 60 + 59);
        if ($start <= $end) {
            return $cur >= $start && $cur <= $end;
        }
        // Overnight window (e.g., 22:00 - 06:00)
        return $cur >= $start || $cur <= $end;
    }

    private static function computeNextStreakDay(string $lastDate, int $lastDay, int $cycleLen, string $tz, int $resetHour = 0, ?DateTimeImmutable $now = null): int
    {
        if ($lastDate === '') {
            return 1;
        }
        try {
            $dt = $now ?? self::nowInTz($tz);
            if ($resetHour > 0) {
                $dt = $dt->modify('-' . $resetHour . ' hours');
            }
            $yesterday = $dt->modify('-1 day')->format('Y-m-d');
            if ($lastDate === $yesterday) {
                return ($lastDay % max(1, $cycleLen)) + 1;
            }
        } catch (Throwable) {
            // Fall back to Day 1 if timezone parsing fails
        }
        return 1;
    }

    private static function evaluateEligibility(
        ?array $user,
        array $wallet,
        array $cfg,
        array $userClaims,
        ?DateTimeImmutable $now = null
    ): array {
        $nowDt = $now ?? self::nowInTz($cfg['timezone']);
        $today = self::effectiveBonusDate($cfg['timezone'], $cfg['reset_hour'], $nowDt);

        usort($userClaims, static function (array $a, array $b): int {
            $cmp = strcmp((string) ($b['claim_date'] ?? ''), (string) ($a['claim_date'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });

        $claimedToday = false;
        $lastClaimDate = '';
        $lastClaimAt = '';
        $streak = 0;
        if (!empty($userClaims)) {
            $last = $userClaims[0];
            $lastClaimDate = (string) ($last['claim_date'] ?? '');
            $lastClaimAt = (string) ($last['created_at'] ?? '');
            $claimedToday = ($lastClaimDate === $today);
            $streak = (int) ($last['day_number'] ?? 1);
        }

        $totalDays = count($cfg['amounts']);
        $dayNum = $claimedToday
            ? max(1, min($totalDays, $streak))
            : self::computeNextStreakDay($lastClaimDate, $streak, $totalDays, $cfg['timezone'], $cfg['reset_hour'], $nowDt);
        $rewardAmount = money($cfg['amounts'][max(0, min($totalDays - 1, $dayNum - 1))] ?? 0.0);

        $acctStatus = strtolower((string) ($user['account_status'] ?? $user['status'] ?? 'active'));
        $walletHold = !empty($wallet['is_on_hold']);
        $acctActive = $user !== null && $acctStatus === 'active' && !$walletHold;

        $startDt = self::parseDateBoundary($cfg['starts_at'], $cfg['timezone'], false);
        $endDt = self::parseDateBoundary($cfg['ends_at'], $cfg['timezone'], true);
        $startedOk = ($startDt === null || $nowDt >= $startDt);
        $endedOk = ($endDt === null || $nowDt <= $endDt);
        $windowOk = self::isWithinClaimWindow($nowDt, $cfg['claim_window_start'], $cfg['claim_window_end']);

        $totalDeposited = money($wallet['total_deposited'] ?? 0);
        $effectiveMinDeposit = $cfg['min_deposit'];
        $needsAnyDeposit = $cfg['require_deposit'] || $cfg['eligible_scope'] === 'deposited';
        $depositOk = true;
        if ($effectiveMinDeposit > 0) {
            $depositOk = $totalDeposited >= $effectiveMinDeposit;
        } elseif ($needsAnyDeposit) {
            $depositOk = $totalDeposited > 0;
        }

        $userVip = (int) ($user['vip_level'] ?? 0);
        $minVip = (int) $cfg['min_vip_level'];
        $vipOk = $userVip >= $minVip;

        $cooldownHours = (int) $cfg['cooldown_hours'];
        $cooldownOk = true;
        $nextEligibleAt = '';
        if ($cooldownHours > 0 && $lastClaimAt !== '') {
            try {
                $lastDt = new DateTimeImmutable($lastClaimAt, new DateTimeZone(self::safeTimezone($cfg['timezone'])));
                $eligibleAt = $lastDt->modify('+' . $cooldownHours . ' hours');
                if ($nowDt < $eligibleAt) {
                    $cooldownOk = false;
                    $nextEligibleAt = $eligibleAt->format('Y-m-d H:i:s');
                }
            } catch (Throwable) {
                // Ignore malformed historical timestamps
            }
        }

        $reasonCode = 'ok';
        $reason = '';
        if (!$acctActive) {
            $reasonCode = $walletHold ? 'wallet_hold' : 'account_restricted';
            $reason = $walletHold
                ? 'Your wallet is currently on hold and cannot claim Daily Bonus.'
                : 'Your account is currently restricted and not eligible to claim Daily Bonus.';
        } elseif (!$cfg['enabled']) {
            $reasonCode = 'paused';
            $reason = 'Daily Bonus is currently paused by Admin.';
        } elseif (!$startedOk) {
            $reasonCode = 'not_started';
            $reason = 'Daily Bonus campaign has not started yet (Starts: ' . $cfg['starts_at'] . ').';
        } elseif (!$endedOk) {
            $reasonCode = 'ended';
            $reason = 'Daily Bonus campaign has ended (Ended: ' . $cfg['ends_at'] . ').';
        } elseif (!$windowOk) {
            $reasonCode = 'outside_window';
            $reason = 'Daily Bonus can only be claimed between ' . ($cfg['claim_window_start'] ?: '00:00') . ' and ' . ($cfg['claim_window_end'] ?: '23:59') . ' (' . $cfg['timezone'] . ').';
        } elseif ($claimedToday) {
            $reasonCode = 'already_claimed_today';
            $reason = 'You have already claimed today\'s Daily Bonus. Come back tomorrow!';
        } elseif (!$cooldownOk) {
            $reasonCode = 'cooldown_active';
            $reason = 'Cooldown active. Next Daily Bonus available at ' . $nextEligibleAt . ' (' . $cfg['timezone'] . ').';
        } elseif (!$depositOk) {
            $reasonCode = 'deposit_required';
            $reason = $effectiveMinDeposit > 0
                ? 'Minimum approved deposit of ৳ ' . fmt_money($effectiveMinDeposit) . ' is required (Your total deposit: ৳ ' . fmt_money($totalDeposited) . ').'
                : 'At least one approved deposit is required to claim Daily Bonus.';
        } elseif (!$vipOk) {
            $reasonCode = 'vip_required';
            $reason = 'Minimum VIP' . $minVip . ' is required to claim Daily Bonus (Your level: VIP' . $userVip . ').';
        } elseif ($rewardAmount <= 0) {
            $reasonCode = 'zero_amount';
            $reason = 'Daily bonus amount is currently configured to 0.';
        }

        $windowLabel = ($cfg['claim_window_start'] !== '' || $cfg['claim_window_end'] !== '')
            ? (($cfg['claim_window_start'] ?: '00:00') . ' – ' . ($cfg['claim_window_end'] ?: '23:59'))
            : 'All Day (24h)';

        $checks = [
            ['label' => 'Account Active', 'ok' => $acctActive, 'detail' => $acctActive ? 'Active' : ($walletHold ? 'Wallet On Hold' : ucfirst($acctStatus))],
            ['label' => 'Daily Bonus Status', 'ok' => $cfg['enabled'], 'detail' => $cfg['enabled'] ? 'Enabled' : 'Paused'],
            ['label' => 'Claim Window (' . $cfg['timezone'] . ')', 'ok' => $windowOk && $startedOk && $endedOk, 'detail' => $windowLabel],
            ['label' => 'Daily Limit / Cooldown', 'ok' => !$claimedToday && $cooldownOk, 'detail' => $claimedToday ? 'Already claimed today' : (!$cooldownOk ? 'Wait until ' . $nextEligibleAt : ($cooldownHours > 0 ? $cooldownHours . 'h cooldown ready' : 'Ready to claim'))],
        ];
        if ($effectiveMinDeposit > 0 || $needsAnyDeposit) {
            $checks[] = [
                'label' => $effectiveMinDeposit > 0 ? 'Min Deposit (৳ ' . fmt_money($effectiveMinDeposit) . ')' : 'Approved Deposit Required',
                'ok' => $depositOk,
                'detail' => '৳ ' . fmt_money($totalDeposited),
            ];
        }
        if ($minVip > 0) {
            $checks[] = [
                'label' => 'Min VIP Level (VIP' . $minVip . ')',
                'ok' => $vipOk,
                'detail' => 'VIP' . $userVip,
            ];
        }

        return [
            'eligible' => ($reasonCode === 'ok'),
            'reason_code' => $reasonCode,
            'reason' => $reason,
            'today' => $today,
            'now_iso' => $nowDt->format('Y-m-d H:i:s'),
            'day_number' => $dayNum,
            'reward_amount' => $rewardAmount,
            'claimed_today' => $claimedToday,
            'last_claim_date' => $lastClaimDate,
            'next_eligible_at' => $nextEligibleAt,
            'meets_deposit_req' => $depositOk,
            'meets_vip_req' => $vipOk,
            'in_claim_window' => $windowOk,
            'cooldown_ok' => $cooldownOk,
            'checks' => $checks,
            'rule_snapshot' => [
                'timezone' => $cfg['timezone'],
                'reset_hour' => $cfg['reset_hour'],
                'day_number' => $dayNum,
                'reward_amount' => $rewardAmount,
                'min_deposit' => $effectiveMinDeposit,
                'require_deposit' => $needsAnyDeposit,
                'min_vip_level' => $minVip,
                'cooldown_hours' => $cooldownHours,
                'claim_window_start' => $cfg['claim_window_start'],
                'claim_window_end' => $cfg['claim_window_end'],
                'eligible_scope' => $cfg['eligible_scope'],
            ],
        ];
    }

    public static function statusForUser(int $userId): array
    {
        $cfg = self::dailyConfig();
        $user = UserService::findById($userId);
        $wallet = WalletService::getForUser($userId);
        $claims = self::dailyClaimsForUser($userId);
        $eval = self::evaluateEligibility($user, $wallet, $cfg, $claims);

        return [
            'config' => $cfg,
            'today' => $eval['today'],
            'server_time' => $eval['now_iso'],
            'claimed_today' => $eval['claimed_today'],
            'current_day' => $eval['day_number'],
            'next_day' => $eval['day_number'],
            'reward_amount' => $eval['reward_amount'],
            'meets_deposit_req' => $eval['meets_deposit_req'],
            'meets_vip_req' => $eval['meets_vip_req'],
            'in_claim_window' => $eval['in_claim_window'],
            'cooldown_ok' => $eval['cooldown_ok'],
            'next_eligible_at' => $eval['next_eligible_at'],
            'reason_code' => $eval['reason_code'],
            'ineligible_reason' => $eval['reason'],
            'checks' => $eval['checks'],
            'can_claim' => $eval['eligible'],
            'wallet_balance' => money($wallet['available_balance'] ?? 0),
            'history' => $claims,
        ];
    }

    /**
     * Fully automatic Daily Bonus claim with atomic credit & complete monitoring log.
     * Accepts ONLY the authenticated server-side $userId (never client amount/date/uid).
     */
    public static function claimDaily(int $userId): array
    {
        $cfg = self::dailyConfig();

        $txOutcome = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $cfg): array {
            $users = $store->read('users');
            $user = null;
            foreach ($users as $u) {
                if ((int) ($u['id'] ?? 0) === $userId) {
                    $user = $u;
                    break;
                }
            }
            $wallet = WalletService::ensureWallet($store, $userId);
            $claims = $store->read('daily_bonus_claims');
            $logs = $store->read('daily_bonus_logs');
            $userClaims = [];
            foreach ($claims as $c) {
                if ((int) ($c['user_id'] ?? 0) === $userId) {
                    $userClaims[] = $c;
                }
            }

            $nowDt = self::nowInTz($cfg['timezone']);
            $eval = self::evaluateEligibility($user, $wallet, $cfg, $userClaims, $nowDt);
            $today = $eval['today'];
            $claimKey = "daily_{$userId}_{$today}";
            $accountId = (string) ($user['account_id'] ?? make_account_id($userId));

            // Double-check deterministic unique claim key
            foreach ($claims as $c) {
                if (($c['claim_key'] ?? '') === $claimKey) {
                    $eval['eligible'] = false;
                    $eval['reason_code'] = 'already_claimed_today';
                    $eval['reason'] = 'You have already claimed today\'s Daily Bonus. Come back tomorrow!';
                    break;
                }
            }

            if (!$eval['eligible']) {
                $logEntry = [
                    'id' => $store->nextId($logs),
                    'user_id' => $userId,
                    'account_id' => $accountId,
                    'claim_date' => $today,
                    'claim_key' => $claimKey,
                    'day_number' => $eval['day_number'],
                    'amount' => 0.00,
                    'balance_before' => money($wallet['available_balance'] ?? 0),
                    'balance_after' => money($wallet['available_balance'] ?? 0),
                    'tx_ref' => '',
                    'status' => 'rejected',
                    'reason_code' => $eval['reason_code'],
                    'reason' => $eval['reason'],
                    'rule_snapshot' => $eval['rule_snapshot'],
                    'created_at' => now_iso(),
                ];
                $logs[] = $logEntry;
                $store->write('daily_bonus_logs', $logs);
                return ['ok' => false, 'reason' => $eval['reason'], 'reason_code' => $eval['reason_code'], 'log' => $logEntry, 'account_id' => $accountId];
            }

            $dayNum = $eval['day_number'];
            $amount = $eval['reward_amount'];
            $balanceBefore = money($wallet['available_balance'] ?? 0);
            $txRef = "TX_{$claimKey}";

            $entry = [
                'id' => $store->nextId($claims),
                'user_id' => $userId,
                'account_id' => $accountId,
                'claim_date' => $today,
                'claim_key' => $claimKey,
                'day_number' => $dayNum,
                'amount' => $amount,
                'timezone' => $cfg['timezone'],
                'rule_snapshot' => $eval['rule_snapshot'],
                'created_at' => now_iso(),
            ];
            $claims[] = $entry;
            $store->write('daily_bonus_claims', $claims);

            $updatedWallet = WalletService::credit(
                $store,
                $userId,
                $amount,
                'daily_bonus',
                "Daily Check-in Bonus (Day {$dayNum} • {$today})",
                'daily_bonus',
                $claimKey,
                $txRef
            );
            $balanceAfter = money($updatedWallet['available_balance'] ?? ($balanceBefore + $amount));

            $logEntry = [
                'id' => $store->nextId($logs),
                'user_id' => $userId,
                'account_id' => $accountId,
                'claim_date' => $today,
                'claim_key' => $claimKey,
                'day_number' => $dayNum,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'tx_ref' => $txRef,
                'status' => 'approved',
                'reason_code' => 'ok',
                'reason' => 'Auto-credited instantly to main wallet.',
                'rule_snapshot' => $eval['rule_snapshot'],
                'created_at' => now_iso(),
            ];
            $logs[] = $logEntry;
            $store->write('daily_bonus_logs', $logs);

            NotificationService::pushInTransaction(
                $store,
                $userId,
                'bonus',
                'Daily Bonus Credited',
                "Day {$dayNum} Daily Bonus of ৳ " . fmt_money($amount) . ' has been automatically credited to your wallet. New balance: ৳ ' . fmt_money($balanceAfter) . '.'
            );

            $entry['balance_before'] = $balanceBefore;
            $entry['balance_after'] = $balanceAfter;
            $entry['tx_ref'] = $txRef;
            return ['ok' => true, 'entry' => $entry, 'account_id' => $accountId];
        });

        if (empty($txOutcome['ok'])) {
            AuditService::log('user', $userId, (string) ($txOutcome['account_id'] ?? make_account_id($userId)), 'daily_bonus_rejected', 'daily_bonus', (string) ($txOutcome['log']['claim_key'] ?? ''), [
                'reason_code' => $txOutcome['reason_code'] ?? 'rejected',
                'reason' => $txOutcome['reason'] ?? '',
            ]);
            throw new RuntimeException((string) ($txOutcome['reason'] ?? 'Not eligible for Daily Bonus.'));
        }

        $result = $txOutcome['entry'];
        AuditService::log('user', $userId, (string) $txOutcome['account_id'], 'daily_bonus_claim', 'daily_bonus', (string) $result['claim_key'], [
            'day' => $result['day_number'],
            'amount' => $result['amount'],
            'balance_before' => $result['balance_before'],
            'balance_after' => $result['balance_after'],
        ]);
        return $result;
    }

    public static function dailyClaimsForUser(int $userId): array
    {
        $rows = array_reverse(DataService::read('daily_bonus_claims'));
        return array_values(array_filter($rows, static fn(array $c): bool => (int) ($c['user_id'] ?? 0) === $userId));
    }

    public static function listAllDailyClaims(string $search = ''): array
    {
        $rows = array_reverse(DataService::read('daily_bonus_claims'));
        $q = strtolower(trim($search));
        if ($q === '') {
            return $rows;
        }
        return array_values(array_filter($rows, static fn(array $c): bool =>
            str_contains(strtolower((string) ($c['account_id'] ?? '')), $q)
            || str_contains(strtolower((string) ($c['claim_date'] ?? '')), $q)
            || str_contains(strtolower((string) ($c['user_id'] ?? '')), $q)
        ));
    }

    public static function listDailyBonusLogs(string $status = 'all', string $search = ''): array
    {
        $logs = DataService::read('daily_bonus_logs');
        // Backfill read view from historical daily_bonus_claims if logs are empty
        if (empty($logs)) {
            $claims = DataService::read('daily_bonus_claims');
            foreach ($claims as $c) {
                $logs[] = [
                    'id' => $c['id'] ?? 0,
                    'user_id' => $c['user_id'] ?? 0,
                    'account_id' => $c['account_id'] ?? '',
                    'claim_date' => $c['claim_date'] ?? '',
                    'claim_key' => $c['claim_key'] ?? '',
                    'day_number' => $c['day_number'] ?? 1,
                    'amount' => money($c['amount'] ?? 0),
                    'balance_before' => $c['balance_before'] ?? null,
                    'balance_after' => $c['balance_after'] ?? null,
                    'tx_ref' => $c['tx_ref'] ?? ('TX_' . ($c['claim_key'] ?? '')),
                    'status' => 'approved',
                    'reason_code' => 'ok',
                    'reason' => 'Auto-credited instantly to main wallet.',
                    'rule_snapshot' => $c['rule_snapshot'] ?? ['timezone' => $c['timezone'] ?? APP_TIMEZONE],
                    'created_at' => $c['created_at'] ?? '',
                ];
            }
        }
        $rows = array_reverse($logs);
        $st = strtolower(trim($status));
        if ($st !== '' && $st !== 'all') {
            $rows = array_values(array_filter($rows, static fn(array $r): bool => strtolower((string) ($r['status'] ?? '')) === $st));
        }
        $q = strtolower(trim($search));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, static fn(array $r): bool =>
                str_contains(strtolower((string) ($r['account_id'] ?? '')), $q)
                || str_contains(strtolower((string) ($r['claim_date'] ?? '')), $q)
                || str_contains(strtolower((string) ($r['user_id'] ?? '')), $q)
                || str_contains(strtolower((string) ($r['reason'] ?? '')), $q)
            ));
        }
        return $rows;
    }

    public static function dailyBonusStats(): array
    {
        $cfg = self::dailyConfig();
        $today = self::effectiveBonusDate($cfg['timezone'], $cfg['reset_hour']);
        $claims = DataService::read('daily_bonus_claims');
        $logs = DataService::read('daily_bonus_logs');
        $totalPaid = 0.0;
        $todayPaid = 0.0;
        $todayCount = 0;
        foreach ($claims as $c) {
            $amt = money($c['amount'] ?? 0);
            $totalPaid += $amt;
            if ((string) ($c['claim_date'] ?? '') === $today) {
                $todayPaid += $amt;
                $todayCount++;
            }
        }
        $rejectedCount = 0;
        foreach ($logs as $l) {
            if (($l['status'] ?? '') === 'rejected') {
                $rejectedCount++;
            }
        }
        return [
            'total_paid' => money($totalPaid),
            'success_count' => count($claims),
            'rejected_count' => $rejectedCount,
            'today_count' => $todayCount,
            'today_paid' => money($todayPaid),
            'today' => $today,
        ];
    }

    public static function totalDailyPaid(): float
    {
        return self::dailyBonusStats()['total_paid'];
    }

    // ===== PROMOTIONS & REWARD CLAIMS =====
    public static function listPromotions(bool $activeOnly = true): array
    {
        $rows = array_reverse(DataService::read('promotions'));
        if (!$activeOnly) {
            return $rows;
        }
        return array_values(array_filter($rows, static fn(array $p): bool => !empty($p['is_active'])));
    }

    public static function createPromotion(string $title, string $description, string $category, float $rewardAmount, bool $isActive, int $adminId, string $adminLabel): array
    {
        $t = substr(trim($title), 0, 140);
        $d = substr(trim($description), 0, 2000);
        if ($t === '') {
            throw new InvalidArgumentException('Promotion title is required.');
        }
        $amt = max(0.0, money($rewardAmount));
        $entry = DataService::store()->transaction(static function (StorageInterface $store) use ($t, $d, $category, $amt, $isActive): array {
            $rows = $store->read('promotions');
            $item = [
                'id' => $store->nextId($rows),
                'title' => $t,
                'description' => $d,
                'category' => substr(trim($category) ?: 'general', 0, 40),
                'reward_amount' => $amt,
                'is_active' => $isActive,
                'created_at' => now_iso(),
            ];
            $rows[] = $item;
            $store->write('promotions', $rows);
            return $item;
        });
        AuditService::log('admin', $adminId, $adminLabel, 'promotion_create', 'promotion', (string) $entry['id'], ['title' => $t]);
        return $entry;
    }

    public static function deletePromotion(int $id, int $adminId, string $adminLabel): void
    {
        DataService::store()->transaction(static function (StorageInterface $store) use ($id): void {
            $rows = array_values(array_filter($store->read('promotions'), static fn(array $p): bool => (int) ($p['id'] ?? 0) !== $id));
            $store->write('promotions', $rows);
        });
        AuditService::log('admin', $adminId, $adminLabel, 'promotion_delete', 'promotion', (string) $id);
    }

    public static function rewardClaimsForUser(int $userId): array
    {
        $rows = array_reverse(DataService::read('reward_claims'));
        return array_values(array_filter($rows, static fn(array $r): bool => (int) ($r['user_id'] ?? 0) === $userId));
    }

    public static function adminGrantReward(int $userId, float $amount, string $title, string $note, int $adminId, string $adminLabel): array
    {
        $amt = money($amount);
        if ($amt <= 0) {
            throw new InvalidArgumentException('Reward amount must be greater than zero.');
        }
        $user = UserService::findById($userId);
        if (!$user) {
            throw new RuntimeException('User not found.');
        }
        $label = substr(trim($title) ?: 'Admin Bonus Reward', 0, 120);
        $entry = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $user, $amt, $label, $note, $adminId): array {
            $rows = $store->read('reward_claims');
            $ref = make_ref('RWD');
            $item = [
                'id' => $store->nextId($rows),
                'reward_ref' => $ref,
                'user_id' => $userId,
                'account_id' => (string) ($user['account_id'] ?? make_account_id($userId)),
                'title' => $label,
                'amount' => $amt,
                'note' => substr(trim($note), 0, 255),
                'status' => 'approved',
                'granted_by_admin_id' => $adminId,
                'date' => today_key(),
                'created_at' => now_iso(),
            ];
            $rows[] = $item;
            $store->write('reward_claims', $rows);

            WalletService::credit($store, $userId, $amt, 'bonus', $label . ($note !== '' ? ' — ' . $note : ''), 'reward', $ref, "RWD_{$ref}", $adminId);
            NotificationService::pushInTransaction($store, $userId, 'bonus', 'Reward Credited', $label . ': ৳ ' . fmt_money($amt) . ' added to your wallet.');
            return $item;
        });
        AuditService::log('admin', $adminId, $adminLabel, 'reward_grant', 'reward', (string) $entry['reward_ref'], ['user_id' => $userId, 'amount' => $amt]);
        return $entry;
    }

    public static function listAllRewardClaims(): array
    {
        return array_reverse(DataService::read('reward_claims'));
    }
}
