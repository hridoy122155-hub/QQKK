<?php
declare(strict_types=1);

/**
 * Unified Data Service Abstraction Layer
 *
 * Production Primary Backend:
 * - DB_ENABLED = true  -> MysqlCollectionStore (InnoDB + PDO + SELECT ... FOR UPDATE)
 *                         NEVER silently falls back to JSON on error.
 *
 * Explicit Development / Fallback Mode:
 * - DB_ENABLED = false -> JsonStorage (flock() locked JSON files in storage/data/)
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/storage_interface.php';
require_once __DIR__ . '/json_storage.php';
require_once __DIR__ . '/mysql_storage.php';

final class DataService
{
    private static ?JsonStorage $json = null;
    private static ?MysqlStorage $mysql = null;
    private static ?MysqlCollectionStore $mysqlStore = null;

    public static function mode(): string
    {
        return DB_ENABLED ? 'mysql' : 'json_fallback';
    }

    /**
     * Primary storage repository.
     * - Returns MysqlCollectionStore when DB_ENABLED = true (ZERO JSON access).
     * - Returns JsonStorage ONLY when DB_ENABLED = false is explicitly configured.
     */
    public static function store(): StorageInterface
    {
        if (DB_ENABLED) {
            if (self::$mysqlStore === null) {
                self::$mysqlStore = new MysqlCollectionStore(self::mysql());
            }
            return self::$mysqlStore;
        }
        if (self::$json === null) {
            self::$json = new JsonStorage(DATA_PATH);
        }
        return self::$json;
    }

    /**
     * Backward-compatible alias that delegates to the active primary store
     * (MysqlCollectionStore when DB_ENABLED = true, JsonStorage ONLY when DB_ENABLED = false).
     */
    public static function json(): StorageInterface
    {
        return self::store();
    }

    public static function mysql(): MysqlStorage
    {
        if (self::$mysql === null) {
            self::$mysql = new MysqlStorage();
        }
        return self::$mysql;
    }

    public static function read(string $collection, array $default = []): array
    {
        return self::store()->read($collection, $default);
    }

    public static function write(string $collection, array $data): void
    {
        self::store()->write($collection, $data);
    }

    public static function transaction(callable $fn): mixed
    {
        return self::store()->transaction($fn);
    }

    /**
     * Claim an idempotency key inside an already-locked storage transaction.
     * Call AFTER business validation succeeds so failed typos do not burn the key.
     */
    public static function claimIdempotencyKeyInTransaction(StorageInterface $store, string $key, string $scope, int $ttlSeconds = 86400): bool
    {
        $clean = preg_replace('/[^a-zA-Z0-9_.:-]/', '', $key) ?? '';
        if ($clean === '' || strlen($clean) < 8) {
            return true;
        }
        $now = time();
        $rows = array_values(array_filter(
            $store->read('idempotency_keys'),
            static fn(array $r): bool => (int) ($r['expires_at_ts'] ?? 0) > $now
        ));
        foreach ($rows as $row) {
            if (($row['key'] ?? '') === $clean && ($row['scope'] ?? '') === $scope) {
                return false;
            }
        }
        $rows[] = [
            'key' => $clean,
            'scope' => $scope,
            'created_at' => gmdate('c', $now),
            'expires_at_ts' => $now + $ttlSeconds,
        ];
        $store->write('idempotency_keys', $rows);
        return true;
    }

    /**
     * Check and reserve an idempotency key so duplicate POST requests cannot
     * credit wallets or create duplicate orders twice.
     */
    public static function claimIdempotencyKey(string $key, string $scope, int $ttlSeconds = 86400): bool
    {
        return (bool) self::store()->transaction(
            static fn(StorageInterface $store): bool => self::claimIdempotencyKeyInTransaction($store, $key, $scope, $ttlSeconds)
        );
    }

    public static function status(): array
    {
        if (DB_ENABLED) {
            return self::mysql()->healthCheck();
        }
        return [
            'mode' => 'json_fallback',
            'enabled' => true,
            'connected' => is_dir(DATA_PATH) && is_writable(DATA_PATH),
            'note' => 'Explicit fallback mode (DB_ENABLED=false). Set DB_ENABLED=true in .env with valid MySQL credentials for production InnoDB storage.',
        ];
    }
}
