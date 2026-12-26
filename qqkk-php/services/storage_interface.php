<?php
declare(strict_types=1);

/**
 * Storage Repository Contract
 *
 * Implemented by:
 * - MysqlCollectionStore (PRIMARY production backend — DB_ENABLED=true, InnoDB + PDO + FOR UPDATE)
 * - JsonStorage          (EXPLICIT development/fallback mode only — DB_ENABLED=false)
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

interface StorageInterface
{
    public function read(string $collection, array $default = []): array;

    public function write(string $collection, array $data): void;

    /**
     * Execute a multi-collection mutation atomically.
     * On MySQL: PDO InnoDB transaction + SELECT ... FOR UPDATE row locking.
     * On JSON fallback: exclusive flock() lock file.
     */
    public function transaction(callable $fn): mixed;

    public function nextId(array $rows): int;

    public function findBy(string $collection, string $field, mixed $value): ?array;

    public function filterBy(string $collection, callable $predicate): array;
}
