<?php
declare(strict_types=1);

/**
 * Primary Production PDO / MySQL Storage Layer (PHP 8.2+ / InnoDB)
 *
 * - Uses prepared statements exclusively (ATTR_EMULATE_PREPARES = false).
 * - Uses InnoDB transactions + SELECT ... FOR UPDATE row locking.
 * - Fails safely: NEVER leaks SQL errors, DSNs, or credentials to clients,
 *   and NEVER silently falls back to JSON when DB_ENABLED = true.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/storage_interface.php';

final class MysqlStorage
{
    private ?PDO $pdo = null;

    /**
     * Return a secret-free diagnostic code when MySQL configuration is incomplete,
     * or null when config values appear structurally ready to connect.
     */
    public static function diagnoseConfig(): ?string
    {
        $placeholders = ['YOUR_DATABASE_NAME', 'YOUR_DATABASE_USER', 'YOUR_DATABASE_PASSWORD', ''];
        if (!extension_loaded('pdo') || !extension_loaded('pdo_mysql')) {
            return 'missing_pdo_mysql_extension';
        }
        $envLoaded = defined('QQKK_ENV_LOADED') && QQKK_ENV_LOADED === true;
        if (trim(DB_HOST) === '') {
            return $envLoaded ? 'db_host_empty' : 'env_file_missing_and_db_host_empty';
        }
        if (in_array(trim(DB_NAME), $placeholders, true) || in_array(trim(DB_USER), $placeholders, true)) {
            return $envLoaded ? 'db_name_or_user_placeholder' : 'env_file_missing_placeholder_credentials';
        }
        if (trim(DB_PASS) === 'YOUR_DATABASE_PASSWORD') {
            return $envLoaded ? 'db_pass_placeholder' : 'env_file_missing_placeholder_credentials';
        }
        if (DB_PORT < 1 || DB_PORT > 65535) {
            return 'db_port_invalid';
        }
        return null;
    }

    /**
     * Validate production MySQL configuration before connecting.
     * Throws a generic RuntimeException (and logs a secret-free diagnostic) on bad config.
     */
    public static function validateConfig(): void
    {
        $code = self::diagnoseConfig();
        if ($code === null) {
            return;
        }
        $messages = [
            'missing_pdo_mysql_extension' => 'Missing required PHP extension: pdo or pdo_mysql.',
            'env_file_missing_and_db_host_empty' => 'No .env file found in public_html/.env (or config/.env) and DB_HOST is empty.',
            'db_host_empty' => 'DB_HOST is empty in .env.',
            'env_file_missing_placeholder_credentials' => 'No .env file found in public_html/.env (or config/.env). Copy .env.example to .env and configure real cPanel MySQL DB_NAME, DB_USER, and DB_PASS.',
            'db_name_or_user_placeholder' => 'DB_NAME or DB_USER still contains placeholder or empty values. Set real cPanel MySQL credentials in .env.',
            'db_pass_placeholder' => 'DB_PASS still contains placeholder value YOUR_DATABASE_PASSWORD. Set the real cPanel MySQL password in .env.',
            'db_port_invalid' => 'Invalid DB_PORT configured: ' . DB_PORT,
        ];
        error_log('[QQKK MySQL] ' . ($messages[$code] ?? ('Invalid database configuration: ' . $code)));
        throw new RuntimeException($code === 'missing_pdo_mysql_extension'
            ? 'Database driver unavailable.'
            : 'Database configuration incomplete. Configure .env with valid MySQL credentials.');
    }

    public function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }
        if (!DB_ENABLED) {
            throw new RuntimeException('MySQL is disabled (DB_ENABLED=false).');
        }
        self::validateConfig();

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        try {
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ];
            if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
                $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            }
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $this->pdo;
        } catch (Throwable $e) {
            // Log SQLSTATE/error code without exposing DB_PASS or raw DSN credentials
            $errCode = ($e instanceof PDOException) ? (string) $e->getCode() : $e::class;
            error_log('[QQKK MySQL] Connection failed (code=' . $errCode . ', host=' . DB_HOST . ', port=' . DB_PORT . ', db=' . DB_NAME . '): ' . $e->getMessage());
            throw new RuntimeException('Database service temporarily unavailable.');
        }
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, '1146') || stripos($msg, 'Base table or view not found') !== false) {
                error_log('[QQKK MySQL] Missing table error — ensure database.sql has been imported completely into "' . DB_NAME . '": ' . $msg);
            } else {
                error_log('[QQKK MySQL] Query error: ' . $msg);
            }
            throw new RuntimeException('Database operation failed.');
        }
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function insert(string $table, array $data): int
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            throw new InvalidArgumentException('Invalid table name.');
        }
        $cols = array_keys($data);
        foreach ($cols as $c) {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', (string) $c)) {
                throw new InvalidArgumentException('Invalid column name.');
            }
        }
        $placeholders = array_map(static fn(string $c): string => ':' . $c, $cols);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $table,
            implode('`, `', $cols),
            implode(', ', $placeholders)
        );
        $params = [];
        foreach ($data as $k => $v) {
            $params[':' . $k] = $v;
        }
        $this->query($sql, $params);
        return (int) $this->pdo()->lastInsertId();
    }

    public function transaction(callable $fn): mixed
    {
        $pdo = $this->pdo();
        $started = !$pdo->inTransaction();
        if ($started) {
            $pdo->beginTransaction();
        }
        try {
            $result = $fn($this);
            if ($started && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lock a user's real wallet row inside a MySQL transaction (SELECT ... FOR UPDATE).
     */
    public function lockWalletForUser(int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM wallets WHERE user_id = :uid FOR UPDATE',
            [':uid' => $userId]
        );
    }

    public function healthCheck(): array
    {
        if (!DB_ENABLED) {
            return ['enabled' => false, 'connected' => false, 'mode' => 'json_fallback'];
        }
        try {
            $this->fetchOne('SELECT 1 AS ok');
            $tblRow = $this->fetchOne(
                "SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND engine = 'InnoDB'"
            );
            $hasStore = $this->fetchOne(
                "SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'qqkk_storage_collections'"
            );
            return [
                'enabled' => true,
                'connected' => true,
                'mode' => 'mysql',
                'innodb_tables' => (int) ($tblRow['cnt'] ?? 0),
                'collection_store_ready' => ((int) ($hasStore['cnt'] ?? 0)) > 0,
            ];
        } catch (Throwable $e) {
            error_log('[QQKK MySQL] Health check failed: ' . $e->getMessage());
            return [
                'enabled' => true,
                'connected' => false,
                'mode' => 'mysql',
                'error' => 'Database connection failed.',
            ];
        }
    }
}

/**
 * Primary MySQL-backed StorageInterface Repository
 *
 * Persists all application collections inside the InnoDB table
 * `qqkk_storage_collections` using PDO prepared statements, ACID transactions,
 * and `SELECT ... FOR UPDATE` row locking.
 *
 * Guarantees:
 * - Zero JSON file reads or writes when DB_ENABLED = true.
 * - Multi-collection atomic rollback on exception.
 * - Never silently falls back to JSON on MySQL error.
 */
final class MysqlCollectionStore implements StorageInterface
{
    private MysqlStorage $mysql;
    private int $txDepth = 0;

    public function __construct(MysqlStorage $mysql)
    {
        $this->mysql = $mysql;
    }

    private function safeName(string $collection): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $collection) ?? '';
        if ($name === '' || strlen($name) > 64) {
            throw new InvalidArgumentException('Invalid collection name.');
        }
        return $name;
    }

    public function read(string $collection, array $default = []): array
    {
        $name = $this->safeName($collection);
        $pdo = $this->mysql->pdo();
        $sql = 'SELECT payload_json FROM qqkk_storage_collections WHERE collection_name = :name';
        if ($pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $row = $this->mysql->fetchOne($sql, [':name' => $name]);
        if (!$row || !isset($row['payload_json']) || !is_string($row['payload_json'])) {
            return $default;
        }
        $raw = $row['payload_json'];
        if (trim($raw) === '') {
            return $default;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $default;
    }

    public function write(string $collection, array $data): void
    {
        $name = $this->safeName($collection);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Failed to encode payload for collection storage.');
        }
        $this->mysql->query(
            'INSERT INTO qqkk_storage_collections (collection_name, payload_json, version, updated_at)
             VALUES (:name, :payload, 1, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
               payload_json = VALUES(payload_json),
               version = version + 1,
               updated_at = UTC_TIMESTAMP()',
            [
                ':name' => $name,
                ':payload' => $json,
            ]
        );
    }

    /**
     * Execute a multi-collection mutation inside an atomic MySQL InnoDB transaction.
     * Supports safe re-entrant nested calls via depth tracking.
     */
    public function transaction(callable $fn): mixed
    {
        $pdo = $this->mysql->pdo();
        $startedHere = false;
        if ($this->txDepth === 0 && !$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }
        $this->txDepth++;
        try {
            $result = $fn($this);
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            $this->txDepth--;
        }
    }

    public function nextId(array $rows): int
    {
        $max = 0;
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id']) && is_numeric($row['id'])) {
                $id = (int) $row['id'];
                if ($id > $max) {
                    $max = $id;
                }
            }
        }
        return $max + 1;
    }

    public function findBy(string $collection, string $field, mixed $value): ?array
    {
        foreach ($this->read($collection) as $row) {
            if (is_array($row) && array_key_exists($field, $row) && $row[$field] === $value) {
                return $row;
            }
        }
        return null;
    }

    public function filterBy(string $collection, callable $predicate): array
    {
        $out = [];
        foreach ($this->read($collection) as $row) {
            if (is_array($row) && $predicate($row)) {
                $out[] = $row;
            }
        }
        return $out;
    }
}
