<?php
declare(strict_types=1);

/**
 * Referral Program Service
 *
 * - Blocks self-referrals strictly.
 * - Tracks real registrations, qualifying deposits, and admin-verified rewards.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class ReferralService
{
    public static function config(): array
    {
        $cfg = SettingsService::all()['referral'] ?? [];
        return [
            'enabled' => !empty($cfg['enabled']),
            'invite_reward_amount' => max(0.0, money($cfg['invite_reward_amount'] ?? 0)),
            'min_valid_deposit' => max(0.0, money($cfg['min_valid_deposit'] ?? 100)),
            'deposit_rebate_pct' => max(0.0, money($cfg['deposit_rebate_pct'] ?? 0)),
            'betting_rebate_pct' => max(0.0, money($cfg['betting_rebate_pct'] ?? 0)),
            'rules' => (string) ($cfg['rules'] ?? ''),
        ];
    }

    public static function markQualifyingDepositInTransaction(StorageInterface $store, int $inviteeUserId, float $depositAmount): void
    {
        $cfg = self::config();
        $refs = $store->read('referrals');
        $changed = false;
        foreach ($refs as $i => $r) {
            if ((int) ($r['invitee_id'] ?? 0) === $inviteeUserId) {
                $firstAmt = money($r['first_deposit_amount'] ?? 0);
                if ($firstAmt <= 0) {
                    $refs[$i]['first_deposit_amount'] = money($depositAmount);
                    if ($depositAmount >= $cfg['min_valid_deposit']) {
                        $refs[$i]['status'] = 'qualified';
                    }
                    $changed = true;
                }
                break;
            }
        }
        if ($changed) {
            $store->write('referrals', $refs);
        }
    }

    public static function summaryForUser(int $userId, string $dateRange = 'all'): array
    {
        $today = today_key();
        $yesterday = date('Y-m-d', strtotime($today . ' -1 day'));
        $month = substr($today, 0, 7);

        $allInvited = array_values(array_filter(
            DataService::read('referrals'),
            static fn(array $r): bool => (int) ($r['referrer_id'] ?? 0) === $userId
        ));
        $filteredInvited = array_values(array_filter(
            $allInvited,
            static fn(array $r): bool => valid_date_match((string) ($r['registered_date'] ?? $r['created_at'] ?? ''), $dateRange)
        ));

        $todayCnt = 0;
        $yesterdayCnt = 0;
        $monthCnt = 0;
        $validCnt = 0;
        foreach ($allInvited as $r) {
            $d = substr((string) ($r['registered_date'] ?? ''), 0, 10);
            if ($d === $today) {
                $todayCnt++;
            }
            if ($d === $yesterday) {
                $yesterdayCnt++;
            }
            if (substr($d, 0, 7) === $month) {
                $monthCnt++;
            }
            if (($r['status'] ?? '') === 'qualified' || ($r['status'] ?? '') === 'rewarded') {
                $validCnt++;
            }
        }

        $rewards = array_reverse(array_values(array_filter(
            DataService::read('referral_rewards'),
            static fn(array $rw): bool => (int) ($rw['referrer_id'] ?? 0) === $userId && valid_date_match((string) ($rw['date'] ?? $rw['created_at'] ?? ''), $dateRange)
        )));

        $totalEarned = 0.0;
        $todayEarned = 0.0;
        $byType = ['invite' => 0.0, 'deposit_rebate' => 0.0, 'betting_rebate' => 0.0];
        foreach (DataService::read('referral_rewards') as $rw) {
            if ((int) ($rw['referrer_id'] ?? 0) !== $userId || ($rw['status'] ?? '') !== 'credited') {
                continue;
            }
            $amt = money($rw['amount'] ?? 0);
            $totalEarned += $amt;
            if (substr((string) ($rw['date'] ?? ''), 0, 10) === $today) {
                $todayEarned += $amt;
            }
            $t = (string) ($rw['reward_type'] ?? 'invite');
            if (isset($byType[$t])) {
                $byType[$t] += $amt;
            }
        }

        return [
            'config' => self::config(),
            'registers' => count($allInvited),
            'valid_referrals' => $validCnt,
            'today_registers' => $todayCnt,
            'yesterday_registers' => $yesterdayCnt,
            'month_registers' => $monthCnt,
            'total_earned' => money($totalEarned),
            'today_earned' => money($todayEarned),
            'by_type' => $byType,
            'invited_list' => array_reverse($filteredInvited),
            'reward_records' => $rewards,
        ];
    }

    public static function listAllReferrals(): array
    {
        return array_reverse(DataService::read('referrals'));
    }

    public static function listAllRewards(): array
    {
        return array_reverse(DataService::read('referral_rewards'));
    }

    public static function adminCreateReward(int $referrerId, string $rewardType, float $amount, string $note, int $adminId, string $adminLabel): array
    {
        $amt = money($amount);
        if ($amt <= 0) {
            throw new InvalidArgumentException('Reward amount must be greater than zero.');
        }
        $type = in_array($rewardType, ['invite', 'deposit_rebate', 'betting_rebate'], true) ? $rewardType : 'invite';
        $user = UserService::findById($referrerId);
        if (!$user) {
            throw new RuntimeException('Referrer user not found.');
        }

        $entry = DataService::store()->transaction(static function (StorageInterface $store) use ($referrerId, $user, $type, $amt, $note, $adminId): array {
            $rows = $store->read('referral_rewards');
            $ref = make_ref('REFR');
            $item = [
                'id' => $store->nextId($rows),
                'reward_ref' => $ref,
                'referrer_id' => $referrerId,
                'account_id' => (string) ($user['account_id'] ?? make_account_id($referrerId)),
                'reward_type' => $type,
                'amount' => $amt,
                'note' => substr(trim($note), 0, 255),
                'status' => 'credited',
                'date' => today_key(),
                'created_at' => now_iso(),
            ];
            $rows[] = $item;
            $store->write('referral_rewards', $rows);

            WalletService::credit(
                $store,
                $referrerId,
                $amt,
                'referral_reward',
                'Referral reward (' . str_replace('_', ' ', $type) . ')',
                'referral_reward',
                $ref,
                "REFR_{$ref}",
                $adminId
            );
            NotificationService::pushInTransaction(
                $store,
                $referrerId,
                'referral',
                'Referral Reward Credited',
                '৳ ' . fmt_money($amt) . ' referral reward has been added to your wallet.'
            );
            return $item;
        });

        AuditService::log('admin', $adminId, $adminLabel, 'referral_reward_credit', 'referral_reward', (string) $entry['reward_ref'], [
            'referrer_id' => $referrerId,
            'type' => $type,
            'amount' => $amt,
        ]);
        return $entry;
    }
}
