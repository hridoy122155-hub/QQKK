<?php
declare(strict_types=1);

/**
 * Wallet Service — Atomic Balance, Holds, Credits & Debits
 *
 * All mutations run inside DataService::store()->transaction() (LOCK_EX).
 * Never trusts amounts, balances, or statuses submitted by the browser.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class WalletService
{
    public static function ensureWallet(StorageInterface $store, int $userId): array
    {
        $wallets = $store->read('wallets');
        foreach ($wallets as $w) {
            if ((int) ($w['user_id'] ?? 0) === $userId) {
                return $w;
            }
        }
        $wallet = [
            'id' => $store->nextId($wallets),
            'user_id' => $userId,
            'currency' => 'BDT',
            'available_balance' => 0.00,
            'held_balance' => 0.00,
            'total_deposited' => 0.00,
            'total_withdrawn' => 0.00,
            'total_bonus' => 0.00,
            'total_bet' => 0.00,
            'is_on_hold' => false,
            'hold_reason' => '',
            'version' => 0,
            'created_at' => now_iso(),
            'updated_at' => now_iso(),
        ];
        $wallets[] = $wallet;
        $store->write('wallets', $wallets);
        return $wallet;
    }

    public static function getForUser(int $userId): array
    {
        foreach (DataService::read('wallets') as $w) {
            if ((int) ($w['user_id'] ?? 0) === $userId) {
                return $w;
            }
        }
        return DataService::store()->transaction(static fn(StorageInterface $s): array => self::ensureWallet($s, $userId));
    }

    public static function credit(
        StorageInterface $store,
        int $userId,
        float $amount,
        string $txType,
        string $description,
        string $refType = '',
        string $refId = '',
        string $idempotencyKey = '',
        ?int $adminId = null
    ): array {
        $amt = money($amount);
        if ($amt <= 0) {
            throw new InvalidArgumentException('Credit amount must be greater than zero.');
        }
        $wallets = $store->read('wallets');
        $idx = null;
        foreach ($wallets as $i => $w) {
            if ((int) ($w['user_id'] ?? 0) === $userId) {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) {
            self::ensureWallet($store, $userId);
            $wallets = $store->read('wallets');
            $idx = count($wallets) - 1;
        }
        $before = money($wallets[$idx]['available_balance'] ?? 0);
        $after = money($before + $amt);
        $wallets[$idx]['available_balance'] = $after;
        if ($txType === 'deposit') {
            $wallets[$idx]['total_deposited'] = money(($wallets[$idx]['total_deposited'] ?? 0) + $amt);
        } elseif (in_array($txType, ['bonus', 'daily_bonus', 'referral_reward', 'vip_salary', 'jackpot_reward'], true)) {
            $wallets[$idx]['total_bonus'] = money(($wallets[$idx]['total_bonus'] ?? 0) + $amt);
        }
        $wallets[$idx]['version'] = (int) ($wallets[$idx]['version'] ?? 0) + 1;
        $wallets[$idx]['updated_at'] = now_iso();
        $store->write('wallets', $wallets);

        TransactionService::record(
            $store,
            $userId,
            $txType,
            'credit',
            $amt,
            $before,
            $after,
            'approved',
            $description,
            $refType,
            $refId,
            $idempotencyKey,
            $adminId
        );
        return $wallets[$idx];
    }

    /**
     * Reserve funds from available_balance into held_balance (used by withdrawals).
     */
    public static function reserveHold(
        StorageInterface $store,
        int $userId,
        float $amount,
        string $refType,
        string $refId,
        string $note = ''
    ): array {
        $amt = money($amount);
        if ($amt <= 0) {
            throw new InvalidArgumentException('Hold amount must be greater than zero.');
        }
        $wallets = $store->read('wallets');
        $idx = null;
        foreach ($wallets as $i => $w) {
            if ((int) ($w['user_id'] ?? 0) === $userId) {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) {
            throw new RuntimeException('Wallet not found.');
        }
        if (!empty($wallets[$idx]['is_on_hold'])) {
            throw new RuntimeException('Your wallet is currently on hold. Please contact Customer Service.');
        }
        $before = money($wallets[$idx]['available_balance'] ?? 0);
        if ($amt > $before) {
            throw new RuntimeException('Insufficient available balance (Available: ৳ ' . fmt_money($before) . ').');
        }
        $after = money($before - $amt);
        $wallets[$idx]['available_balance'] = $after;
        $wallets[$idx]['held_balance'] = money(($wallets[$idx]['held_balance'] ?? 0) + $amt);
        $wallets[$idx]['version'] = (int) ($wallets[$idx]['version'] ?? 0) + 1;
        $wallets[$idx]['updated_at'] = now_iso();
        $store->write('wallets', $wallets);

        $holds = $store->read('wallet_holds');
        $hold = [
            'id' => $store->nextId($holds),
            'user_id' => $userId,
            'wallet_id' => (int) $wallets[$idx]['id'],
            'reference_type' => $refType,
            'reference_id' => $refId,
            'amount' => $amt,
            'status' => 'active',
            'note' => $note,
            'created_at' => now_iso(),
            'resolved_at' => null,
        ];
        $holds[] = $hold;
        $store->write('wallet_holds', $holds);

        TransactionService::record(
            $store,
            $userId,
            'withdrawal_hold',
            'debit',
            $amt,
            $before,
            $after,
            'pending',
            $note !== '' ? $note : "Funds reserved for {$refType} {$refId}",
            $refType,
            $refId,
            "HOLD_{$refType}_{$refId}"
        );
        return $hold;
    }

    /**
     * Permanently consume reserved funds once a withdrawal is APPROVED.
     */
    public static function consumeHold(StorageInterface $store, int $userId, string $refType, string $refId, ?int $adminId = null): void
    {
        $holds = $store->read('wallet_holds');
        $hIdx = null;
        foreach ($holds as $i => $h) {
            if (($h['reference_type'] ?? '') === $refType && ($h['reference_id'] ?? '') === $refId && (int) ($h['user_id'] ?? 0) === $userId) {
                $hIdx = $i;
                break;
            }
        }
        if ($hIdx === null) {
            throw new RuntimeException('Hold record not found.');
        }
        if (($holds[$hIdx]['status'] ?? '') !== 'active') {
            throw new RuntimeException('This wallet hold has already been processed.');
        }
        $amt = money($holds[$hIdx]['amount']);
        $holds[$hIdx]['status'] = 'consumed';
        $holds[$hIdx]['resolved_at'] = now_iso();
        $store->write('wallet_holds', $holds);

        $wallets = $store->read('wallets');
        foreach ($wallets as $i => $w) {
            if ((int) ($w['user_id'] ?? 0) === $userId) {
                $held = money($w['held_balance'] ?? 0);
                if ($held < $amt) {
                    throw new RuntimeException('Held balance mismatch detected.');
                }
                $avail = money($w['available_balance'] ?? 0);
                $wallets[$i]['held_balance'] = money($held - $amt);
                $wallets[$i]['total_withdrawn'] = money(($w['total_withdrawn'] ?? 0) + $amt);
                $wallets[$i]['version'] = (int) ($w['version'] ?? 0) + 1;
                $wallets[$i]['updated_at'] = now_iso();
                $store->write('wallets', $wallets);
                TransactionService::record(
                    $store,
                    $userId,
                    'withdrawal',
                    'debit',
                    $amt,
                    $avail,
                    $avail,
                    'approved',
                    "Withdrawal approved ({$refId})",
                    $refType,
                    $refId,
                    "CONSUME_{$refType}_{$refId}",
                    $adminId
                );
                return;
            }
        }
        throw new RuntimeException('Wallet not found.');
    }

    /**
     * Release reserved funds back to available_balance exactly ONCE when REJECTED/CANCELLED.
     */
    public static function releaseHold(StorageInterface $store, int $userId, string $refType, string $refId, string $reason, ?int $adminId = null): void
    {
        $holds = $store->read('wallet_holds');
        $hIdx = null;
        foreach ($holds as $i => $h) {
            if (($h['reference_type'] ?? '') === $refType && ($h['reference_id'] ?? '') === $refId && (int) ($h['user_id'] ?? 0) === $userId) {
                $hIdx = $i;
                break;
            }
        }
        if ($hIdx === null) {
            throw new RuntimeException('Hold record not found.');
        }
        if (($holds[$hIdx]['status'] ?? '') !== 'active') {
            throw new RuntimeException('This wallet hold has already been processed.');
        }
        $amt = money($holds[$hIdx]['amount']);
        $holds[$hIdx]['status'] = 'released';
        $holds[$hIdx]['resolved_at'] = now_iso();
        $store->write('wallet_holds', $holds);

        $wallets = $store->read('wallets');
        foreach ($wallets as $i => $w) {
            if ((int) ($w['user_id'] ?? 0) === $userId) {
                $before = money($w['available_balance'] ?? 0);
                $after = money($before + $amt);
                $wallets[$i]['available_balance'] = $after;
                $wallets[$i]['held_balance'] = max(0.0, money(($w['held_balance'] ?? 0) - $amt));
                $wallets[$i]['version'] = (int) ($w['version'] ?? 0) + 1;
                $wallets[$i]['updated_at'] = now_iso();
                $store->write('wallets', $wallets);
                TransactionService::record(
                    $store,
                    $userId,
                    'withdrawal_release',
                    'credit',
                    $amt,
                    $before,
                    $after,
                    'rejected',
                    $reason !== '' ? $reason : "Withdrawal hold released ({$refId})",
                    $refType,
                    $refId,
                    "RELEASE_{$refType}_{$refId}",
                    $adminId
                );
                return;
            }
        }
        throw new RuntimeException('Wallet not found.');
    }

    public static function adminAdjustBalance(int $userId, float $newAvailable, string $reason, int $adminId, string $adminLabel): array
    {
        $target = money($newAvailable);
        if ($target < 0 || $target > 100000000) {
            throw new InvalidArgumentException('Balance must be between 0 and 100,000,000.');
        }
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $target, $reason, $adminId): array {
            $wallets = $store->read('wallets');
            $idx = null;
            foreach ($wallets as $i => $w) {
                if ((int) ($w['user_id'] ?? 0) === $userId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                self::ensureWallet($store, $userId);
                $wallets = $store->read('wallets');
                $idx = count($wallets) - 1;
            }
            $before = money($wallets[$idx]['available_balance'] ?? 0);
            $diff = money($target - $before);
            $wallets[$idx]['available_balance'] = $target;
            $wallets[$idx]['version'] = (int) ($wallets[$idx]['version'] ?? 0) + 1;
            $wallets[$idx]['updated_at'] = now_iso();
            $store->write('wallets', $wallets);

            if ($diff != 0.0) {
                TransactionService::record(
                    $store,
                    $userId,
                    'adjustment',
                    $diff >= 0 ? 'credit' : 'debit',
                    abs($diff),
                    $before,
                    $target,
                    'approved',
                    'Admin balance adjustment' . ($reason !== '' ? ': ' . $reason : ''),
                    'admin_adjustment',
                    'ADM-' . time(),
                    '',
                    $adminId
                );
            }
            return $wallets[$idx];
        });
        AuditService::log('admin', $adminId, $adminLabel, 'wallet_balance_adjust', 'wallet', (string) $userId, [
            'new_balance' => $target,
            'reason' => $reason,
        ]);
        return $updated;
    }

    public static function adminSetWalletHold(int $userId, bool $isHold, string $reason, int $adminId, string $adminLabel): array
    {
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $isHold, $reason): array {
            $wallets = $store->read('wallets');
            $idx = null;
            foreach ($wallets as $i => $w) {
                if ((int) ($w['user_id'] ?? 0) === $userId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                self::ensureWallet($store, $userId);
                $wallets = $store->read('wallets');
                $idx = count($wallets) - 1;
            }
            $wallets[$idx]['is_on_hold'] = $isHold;
            $wallets[$idx]['hold_reason'] = $isHold ? substr($reason, 0, 200) : '';
            $wallets[$idx]['updated_at'] = now_iso();
            $store->write('wallets', $wallets);
            return $wallets[$idx];
        });
        AuditService::log('admin', $adminId, $adminLabel, 'wallet_hold_toggle', 'wallet', (string) $userId, [
            'is_on_hold' => $isHold,
            'reason' => $reason,
        ]);
        return $updated;
    }
}
