<?php
declare(strict_types=1);

/**
 * Withdrawal Service — Atomic Hold, Password Verification & Refund-Once Logic
 *
 * - Requires user withdrawal password (bcrypt/argon2 hash).
 * - Checks account status, wallet hold, withdraw_blocked, and daily limits.
 * - Reserves funds atomically into held_balance on request creation.
 * - Admin APPROVE -> consumes held_balance once.
 * - Admin REJECT / User CANCEL -> releases held_balance back ONCE.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class WithdrawalService
{
    public static function createRequest(
        int $userId,
        string $methodCode,
        string $destinationNumber,
        float $amount,
        string $withdrawPassword,
        string $idempotencyKey = ''
    ): array {
        $user = UserService::findById($userId);
        if (!$user) {
            throw new RuntimeException('Account not found.');
        }
        if (($user['account_status'] ?? 'active') !== 'active') {
            throw new RuntimeException('Your account is restricted from withdrawing. Contact Customer Service.');
        }
        if (!empty($user['withdraw_blocked'])) {
            throw new RuntimeException('Withdrawals are currently restricted on your account.');
        }
        if (empty($user['withdraw_password_hash'])) {
            throw new RuntimeException('Please set your Withdrawal Password first in Security Settings.');
        }
        $rl = rate_limit_check('withdraw_pwd', (string) $userId, RATE_LIMIT_LOGIN_MAX, RATE_LIMIT_LOGIN_WINDOW);
        if (!$rl['allowed']) {
            throw new RuntimeException('Too many failed withdrawal password attempts. Try again in ' . $rl['retry_after'] . ' seconds.');
        }
        if (!verify_password_secure($withdrawPassword, (string) $user['withdraw_password_hash'])) {
            rate_limit_hit('withdraw_pwd', (string) $userId, RATE_LIMIT_LOGIN_WINDOW);
            throw new RuntimeException('Incorrect withdrawal password.');
        }
        rate_limit_clear('withdraw_pwd', (string) $userId);

        $method = SettingsService::getPaymentMethod($methodCode);
        if (!$method || empty($method['is_enabled']) || ($method['type'] ?? 'both') === 'deposit') {
            throw new InvalidArgumentException('Selected withdrawal method is unavailable.');
        }

        $dest = preg_replace('/\D/', '', $destinationNumber) ?? '';
        if (strlen($dest) < 10 || strlen($dest) > 14) {
            throw new InvalidArgumentException('Destination wallet number must be 10 to 14 digits.');
        }

        $settings = SettingsService::all();
        $amt = money($amount);
        $minAmt = max(1.0, (float) ($settings['min_withdraw'] ?? MIN_WITHDRAW_AMOUNT));
        $maxAmt = max($minAmt, (float) ($settings['max_withdraw'] ?? MAX_WITHDRAW_AMOUNT));
        if ($amt < $minAmt || $amt > $maxAmt) {
            throw new InvalidArgumentException('Withdrawal amount must be between ৳ ' . fmt_money($minAmt) . ' and ৳ ' . fmt_money($maxAmt) . '.');
        }

        $dailyLimit = max(1, (int) ($settings['daily_withdraw_limit'] ?? 99));

        $wd = DataService::store()->transaction(static function (StorageInterface $store) use (
            $userId, $user, $method, $dest, $amt, $dailyLimit, $idempotencyKey
        ): array {
            $today = today_key();
            $rows = $store->read('withdrawals');
            $todayCount = 0;
            foreach ($rows as $r) {
                if ((int) ($r['user_id'] ?? 0) === $userId && ($r['date'] ?? '') === $today && ($r['status'] ?? '') !== 'cancelled') {
                    $todayCount++;
                }
            }
            if ($todayCount >= $dailyLimit) {
                throw new RuntimeException("Daily withdrawal limit ({$dailyLimit}) reached.");
            }
            if ($idempotencyKey !== '' && !DataService::claimIdempotencyKeyInTransaction($store, $idempotencyKey, 'withdraw_create_' . $userId)) {
                throw new RuntimeException('Duplicate withdrawal request detected. Please check your history.');
            }

            $ref = make_ref('WD');
            WalletService::reserveHold($store, $userId, $amt, 'withdrawal', $ref, "Withdrawal request ({$method['code']} to {$dest})");

            $entry = [
                'id' => $store->nextId($rows),
                'withdrawal_ref' => $ref,
                'user_id' => $userId,
                'account_id' => (string) ($user['account_id'] ?? make_account_id($userId)),
                'method_code' => strtoupper((string) $method['code']),
                'destination_number' => $dest,
                'amount' => $amt,
                'status' => 'pending',
                'admin_note' => '',
                'gateway_mode' => 'manual',
                'reviewed_by_admin_id' => null,
                'reviewed_at' => null,
                'date' => $today,
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $rows[] = $entry;
            $store->write('withdrawals', $rows);
            return $entry;
        });

        AuditService::log('user', $userId, (string) ($user['account_id'] ?? make_account_id($userId)), 'withdrawal_submit', 'withdrawal', (string) $wd['withdrawal_ref'], [
            'method' => $wd['method_code'],
            'amount' => $amt,
        ]);
        return $wd;
    }

    public static function approve(int $withdrawalId, string $adminNote, int $adminId, string $adminLabel): array
    {
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($withdrawalId, $adminNote, $adminId): array {
            $rows = $store->read('withdrawals');
            $idx = null;
            foreach ($rows as $i => $w) {
                if ((int) ($w['id'] ?? 0) === $withdrawalId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new RuntimeException('Withdrawal record not found.');
            }
            if (($rows[$idx]['status'] ?? '') !== 'pending') {
                throw new RuntimeException('This withdrawal has already been ' . ($rows[$idx]['status'] ?? 'processed') . '.');
            }
            $uid = (int) $rows[$idx]['user_id'];
            $ref = (string) $rows[$idx]['withdrawal_ref'];

            WalletService::consumeHold($store, $uid, 'withdrawal', $ref, $adminId);

            $rows[$idx]['status'] = 'approved';
            $rows[$idx]['admin_note'] = substr(trim($adminNote), 0, 255);
            $rows[$idx]['reviewed_by_admin_id'] = $adminId;
            $rows[$idx]['reviewed_at'] = now_iso();
            $rows[$idx]['updated_at'] = now_iso();
            $store->write('withdrawals', $rows);

            NotificationService::pushInTransaction(
                $store,
                $uid,
                'withdrawal',
                'Withdrawal Approved',
                'Your ' . $rows[$idx]['method_code'] . ' withdrawal of ৳ ' . fmt_money($rows[$idx]['amount']) . ' (Ref: ' . $ref . ') has been approved.'
            );
            return $rows[$idx];
        });

        AuditService::log('admin', $adminId, $adminLabel, 'withdrawal_approve', 'withdrawal', (string) $updated['withdrawal_ref'], [
            'user_id' => $updated['user_id'],
            'amount' => $updated['amount'],
            'note' => $adminNote,
        ]);
        return $updated;
    }

    public static function reject(int $withdrawalId, string $adminNote, int $adminId, string $adminLabel): array
    {
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($withdrawalId, $adminNote, $adminId): array {
            $rows = $store->read('withdrawals');
            $idx = null;
            foreach ($rows as $i => $w) {
                if ((int) ($w['id'] ?? 0) === $withdrawalId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new RuntimeException('Withdrawal record not found.');
            }
            if (($rows[$idx]['status'] ?? '') !== 'pending') {
                throw new RuntimeException('This withdrawal has already been ' . ($rows[$idx]['status'] ?? 'processed') . '.');
            }
            $uid = (int) $rows[$idx]['user_id'];
            $ref = (string) $rows[$idx]['withdrawal_ref'];
            $note = substr(trim($adminNote), 0, 255);

            WalletService::releaseHold($store, $uid, 'withdrawal', $ref, 'Withdrawal rejected' . ($note !== '' ? ': ' . $note : ''), $adminId);

            $rows[$idx]['status'] = 'rejected';
            $rows[$idx]['admin_note'] = $note;
            $rows[$idx]['reviewed_by_admin_id'] = $adminId;
            $rows[$idx]['reviewed_at'] = now_iso();
            $rows[$idx]['updated_at'] = now_iso();
            $store->write('withdrawals', $rows);

            NotificationService::pushInTransaction(
                $store,
                $uid,
                'withdrawal',
                'Withdrawal Rejected & Refunded',
                'Your ' . $rows[$idx]['method_code'] . ' withdrawal of ৳ ' . fmt_money($rows[$idx]['amount']) . ' was rejected and funds were returned to your wallet.'
                . ($note !== '' ? ' Reason: ' . $note : '')
            );
            return $rows[$idx];
        });

        AuditService::log('admin', $adminId, $adminLabel, 'withdrawal_reject', 'withdrawal', (string) $updated['withdrawal_ref'], [
            'user_id' => $updated['user_id'],
            'amount' => $updated['amount'],
            'note' => $adminNote,
        ]);
        return $updated;
    }

    public static function cancelByUser(int $userId, int $withdrawalId): array
    {
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($userId, $withdrawalId): array {
            $rows = $store->read('withdrawals');
            $idx = null;
            foreach ($rows as $i => $w) {
                if ((int) ($w['id'] ?? 0) === $withdrawalId && (int) ($w['user_id'] ?? 0) === $userId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new RuntimeException('Withdrawal request not found.');
            }
            if (($rows[$idx]['status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending withdrawals can be cancelled.');
            }
            $ref = (string) $rows[$idx]['withdrawal_ref'];
            WalletService::releaseHold($store, $userId, 'withdrawal', $ref, 'Cancelled by user');

            $rows[$idx]['status'] = 'cancelled';
            $rows[$idx]['updated_at'] = now_iso();
            $store->write('withdrawals', $rows);
            return $rows[$idx];
        });
        AuditService::log('user', $userId, make_account_id($userId), 'withdrawal_cancel', 'withdrawal', (string) $updated['withdrawal_ref']);
        return $updated;
    }

    public static function forUser(int $userId): array
    {
        $rows = array_reverse(DataService::read('withdrawals'));
        return array_values(array_filter($rows, static fn(array $w): bool => (int) ($w['user_id'] ?? 0) === $userId));
    }

    public static function listAll(string $status = 'all', string $search = ''): array
    {
        $rows = array_reverse(DataService::read('withdrawals'));
        $q = strtolower(trim($search));
        return array_values(array_filter($rows, static function (array $w) use ($status, $q): bool {
            if ($status !== '' && $status !== 'all' && ($w['status'] ?? '') !== $status) {
                return false;
            }
            if ($q !== '') {
                $hay = strtolower((string) ($w['withdrawal_ref'] ?? '') . ' ' . ($w['account_id'] ?? '') . ' ' . ($w['destination_number'] ?? '') . ' ' . ($w['method_code'] ?? ''));
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            return true;
        }));
    }
}
