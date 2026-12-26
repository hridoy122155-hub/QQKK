<?php
declare(strict_types=1);

/**
 * Immutable Transaction Ledger Service
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class TransactionService
{
    /**
     * Append an immutable ledger record inside an active storage transaction.
     */
    public static function record(
        StorageInterface $store,
        int $userId,
        string $txType,
        string $direction,
        float $amount,
        float $balanceBefore,
        float $balanceAfter,
        string $status,
        string $description,
        string $referenceType = '',
        string $referenceId = '',
        string $idempotencyKey = '',
        ?int $adminId = null
    ): array {
        $rows = $store->read('transactions');
        if ($idempotencyKey !== '') {
            foreach ($rows as $existing) {
                if (($existing['idempotency_key'] ?? '') === $idempotencyKey) {
                    return $existing;
                }
            }
        }
        $entry = [
            'id' => $store->nextId($rows),
            'tx_ref' => make_ref('TX'),
            'user_id' => $userId,
            'tx_type' => $txType,
            'direction' => $direction === 'debit' ? 'debit' : 'credit',
            'amount' => money($amount),
            'balance_before' => money($balanceBefore),
            'balance_after' => money($balanceAfter),
            'status' => $status,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => substr($description, 0, 255),
            'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
            'created_by_admin_id' => $adminId,
            'date' => today_key(),
            'created_at' => now_iso(),
        ];
        $rows[] = $entry;
        $store->write('transactions', $rows);
        return $entry;
    }

    public static function forUser(int $userId, string $type = 'all', string $dateRange = 'all', string $search = ''): array
    {
        $rows = array_reverse(DataService::read('transactions'));
        $q = strtolower(trim($search));
        return array_values(array_filter($rows, static function (array $r) use ($userId, $type, $dateRange, $q): bool {
            if ((int) ($r['user_id'] ?? 0) !== $userId) {
                return false;
            }
            if ($type !== '' && $type !== 'all' && ($r['tx_type'] ?? '') !== $type) {
                return false;
            }
            if (!valid_date_match((string) ($r['date'] ?? $r['created_at'] ?? ''), $dateRange)) {
                return false;
            }
            if ($q !== '') {
                $hay = strtolower((string) ($r['tx_ref'] ?? '') . ' ' . (string) ($r['description'] ?? ''));
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            return true;
        }));
    }

    public static function listAll(string $type = 'all', string $search = ''): array
    {
        $rows = array_reverse(DataService::read('transactions'));
        $q = strtolower(trim($search));
        return array_values(array_filter($rows, static function (array $r) use ($type, $q): bool {
            if ($type !== '' && $type !== 'all' && ($r['tx_type'] ?? '') !== $type) {
                return false;
            }
            if ($q !== '') {
                $hay = strtolower((string) ($r['tx_ref'] ?? '') . ' ' . (string) ($r['description'] ?? '') . ' ' . (string) ($r['user_id'] ?? ''));
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            return true;
        }));
    }
}
