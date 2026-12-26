<?php
declare(strict_types=1);

/**
 * Deposit Service — Manual Verification Workflow & Atomic Credit
 *
 * - Never auto-credits deposits from browser requests.
 * - Enforces global unique TrxID across all deposits.
 * - Requires Admin to configure receiving number for the method.
 * - Credits wallet + ledger + updates referral qualifying deposit inside ONE lock.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class DepositService
{
    public static function createRequest(
        int $userId,
        string $methodCode,
        float $amount,
        string $trxId,
        string $senderNumber = '',
        string $idempotencyKey = ''
    ): array {
        $user = UserService::findById($userId);
        if (!$user || ($user['account_status'] ?? 'active') === 'suspended') {
            throw new RuntimeException('Your account cannot submit deposits right now.');
        }

        $method = SettingsService::getPaymentMethod($methodCode);
        if (!$method || empty($method['is_enabled']) || ($method['type'] ?? 'both') === 'withdrawal') {
            throw new InvalidArgumentException('Selected payment method is unavailable.');
        }
        $receiving = trim((string) ($method['receiving_number'] ?? ''));
        if ($receiving === '') {
            throw new RuntimeException('Admin has not configured a receiving number for ' . ($method['name'] ?? $methodCode) . ' yet. Please contact Customer Service.');
        }

        $amt = money($amount);
        $minAmt = max(1.0, (float) ($method['min_amount'] ?? MIN_DEPOSIT_AMOUNT));
        $maxAmt = max($minAmt, (float) ($method['max_amount'] ?? MAX_DEPOSIT_AMOUNT));
        if ($amt < $minAmt || $amt > $maxAmt) {
            throw new InvalidArgumentException('Deposit amount must be between ৳ ' . fmt_money($minAmt) . ' and ৳ ' . fmt_money($maxAmt) . '.');
        }

        $cleanTrx = strtoupper(preg_replace('/\s+/', '', trim($trxId)) ?? '');
        if (!preg_match('/^[A-Z0-9_-]{6,32}$/', $cleanTrx)) {
            throw new InvalidArgumentException('Please enter a valid TrxID (6-32 letters/numbers).');
        }

        $cleanSender = preg_replace('/\D/', '', $senderNumber) ?? '';

        $bonusPct = max(0.0, min(100.0, (float) ($method['bonus_percent'] ?? 0)));
        $deposit = DataService::store()->transaction(static function (StorageInterface $store) use (
            $userId, $user, $method, $receiving, $amt, $cleanTrx, $cleanSender, $bonusPct, $idempotencyKey
        ): array {
            $rows = $store->read('deposits');
            foreach ($rows as $existing) {
                if (strtoupper((string) ($existing['trx_id'] ?? '')) === $cleanTrx) {
                    throw new RuntimeException('This TrxID has already been submitted. Duplicate TrxIDs are rejected.');
                }
            }
            if ($idempotencyKey !== '' && !DataService::claimIdempotencyKeyInTransaction($store, $idempotencyKey, 'deposit_create_' . $userId)) {
                throw new RuntimeException('Duplicate deposit request detected. Please refresh your history.');
            }
            $bonusAmt = $bonusPct > 0 ? money($amt * $bonusPct / 100.0) : 0.0;
            $entry = [
                'id' => $store->nextId($rows),
                'deposit_ref' => make_ref('DEP'),
                'user_id' => $userId,
                'account_id' => (string) ($user['account_id'] ?? make_account_id($userId)),
                'method_code' => strtoupper((string) $method['code']),
                'receiving_number' => $receiving,
                'sender_number' => $cleanSender,
                'amount' => $amt,
                'bonus_amount' => $bonusAmt,
                'trx_id' => $cleanTrx,
                'status' => 'pending',
                'admin_note' => '',
                'gateway_mode' => 'manual',
                'reviewed_by_admin_id' => null,
                'reviewed_at' => null,
                'date' => today_key(),
                'created_at' => now_iso(),
                'updated_at' => now_iso(),
            ];
            $rows[] = $entry;
            $store->write('deposits', $rows);
            return $entry;
        });

        AuditService::log('user', $userId, (string) ($user['account_id'] ?? make_account_id($userId)), 'deposit_submit', 'deposit', (string) $deposit['deposit_ref'], [
            'method' => $deposit['method_code'],
            'amount' => $amt,
            'trx_id' => $cleanTrx,
        ]);
        return $deposit;
    }

    public static function approve(int $depositId, string $adminNote, int $adminId, string $adminLabel): array
    {
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($depositId, $adminNote, $adminId): array {
            $rows = $store->read('deposits');
            $idx = null;
            foreach ($rows as $i => $d) {
                if ((int) ($d['id'] ?? 0) === $depositId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new RuntimeException('Deposit record not found.');
            }
            $dep = $rows[$idx];
            if (($dep['status'] ?? '') !== 'pending') {
                throw new RuntimeException('This deposit has already been ' . ($dep['status'] ?? 'processed') . '.');
            }
            $uid = (int) $dep['user_id'];
            $amt = money($dep['amount']);
            $bonus = money($dep['bonus_amount'] ?? 0);
            $ref = (string) $dep['deposit_ref'];

            $rows[$idx]['status'] = 'approved';
            $rows[$idx]['admin_note'] = substr(trim($adminNote), 0, 255);
            $rows[$idx]['reviewed_by_admin_id'] = $adminId;
            $rows[$idx]['reviewed_at'] = now_iso();
            $rows[$idx]['updated_at'] = now_iso();
            $store->write('deposits', $rows);

            WalletService::credit(
                $store,
                $uid,
                $amt,
                'deposit',
                "Deposit approved ({$dep['method_code']} • TrxID {$dep['trx_id']})",
                'deposit',
                $ref,
                "DEP_APPROVE_{$depositId}",
                $adminId
            );

            if ($bonus > 0) {
                WalletService::credit(
                    $store,
                    $uid,
                    $bonus,
                    'bonus',
                    "Deposit method bonus ({$dep['method_code']})",
                    'deposit_bonus',
                    $ref,
                    "DEP_BONUS_{$depositId}",
                    $adminId
                );
            }

            // Update qualifying referral record if invitee just made their first approved deposit
            ReferralService::markQualifyingDepositInTransaction($store, $uid, $amt);

            NotificationService::pushInTransaction(
                $store,
                $uid,
                'deposit',
                'Deposit Approved',
                'Your ' . $dep['method_code'] . ' deposit of ৳ ' . fmt_money($amt) . ' (Ref: ' . $ref . ') has been credited.'
            );
            return $rows[$idx];
        });

        AuditService::log('admin', $adminId, $adminLabel, 'deposit_approve', 'deposit', (string) $updated['deposit_ref'], [
            'user_id' => $updated['user_id'],
            'amount' => $updated['amount'],
            'note' => $adminNote,
        ]);
        return $updated;
    }

    public static function reject(int $depositId, string $adminNote, int $adminId, string $adminLabel): array
    {
        $updated = DataService::store()->transaction(static function (StorageInterface $store) use ($depositId, $adminNote, $adminId): array {
            $rows = $store->read('deposits');
            $idx = null;
            foreach ($rows as $i => $d) {
                if ((int) ($d['id'] ?? 0) === $depositId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new RuntimeException('Deposit record not found.');
            }
            if (($rows[$idx]['status'] ?? '') !== 'pending') {
                throw new RuntimeException('This deposit has already been ' . ($rows[$idx]['status'] ?? 'processed') . '.');
            }
            $rows[$idx]['status'] = 'rejected';
            $rows[$idx]['admin_note'] = substr(trim($adminNote), 0, 255);
            $rows[$idx]['reviewed_by_admin_id'] = $adminId;
            $rows[$idx]['reviewed_at'] = now_iso();
            $rows[$idx]['updated_at'] = now_iso();
            $store->write('deposits', $rows);

            NotificationService::pushInTransaction(
                $store,
                (int) $rows[$idx]['user_id'],
                'deposit',
                'Deposit Rejected',
                'Your ' . $rows[$idx]['method_code'] . ' deposit of ৳ ' . fmt_money($rows[$idx]['amount']) . ' was rejected.'
                . ($rows[$idx]['admin_note'] !== '' ? ' Reason: ' . $rows[$idx]['admin_note'] : '')
            );
            return $rows[$idx];
        });

        AuditService::log('admin', $adminId, $adminLabel, 'deposit_reject', 'deposit', (string) $updated['deposit_ref'], [
            'user_id' => $updated['user_id'],
            'amount' => $updated['amount'],
            'note' => $adminNote,
        ]);
        return $updated;
    }

    public static function forUser(int $userId): array
    {
        $rows = array_reverse(DataService::read('deposits'));
        return array_values(array_filter($rows, static fn(array $d): bool => (int) ($d['user_id'] ?? 0) === $userId));
    }

    public static function listAll(string $status = 'all', string $search = ''): array
    {
        $rows = array_reverse(DataService::read('deposits'));
        $q = strtolower(trim($search));
        return array_values(array_filter($rows, static function (array $d) use ($status, $q): bool {
            if ($status !== '' && $status !== 'all' && ($d['status'] ?? '') !== $status) {
                return false;
            }
            if ($q !== '') {
                $hay = strtolower((string) ($d['deposit_ref'] ?? '') . ' ' . ($d['trx_id'] ?? '') . ' ' . ($d['account_id'] ?? '') . ' ' . ($d['method_code'] ?? ''));
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            return true;
        }));
    }
}
