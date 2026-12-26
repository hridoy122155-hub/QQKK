<?php
declare(strict_types=1);

/**
 * JSON File Storage Adapter (EXPLICIT Development / Fallback Mode Only)
 *
 * Active ONLY when DB_ENABLED=false is explicitly set in .env.
 * Production deployments MUST use MysqlCollectionStore (DB_ENABLED=true)
 * with MySQL InnoDB ACID transactions and SELECT ... FOR UPDATE row locking.
 *
 * Uses exclusive file locking (flock LOCK_EX) around a global lock file for
 * multi-collection mutations plus atomic temp-file + rename writes.
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/storage_interface.php';

final class JsonStorage implements StorageInterface
{
    private string $dataDir;
    private string $lockFile;
    private $lockHandle = null;
    private int $lockDepth = 0;

    public function __construct(string $dataDir)
    {
        $this->dataDir = rtrim($dataDir, '/');
        $this->lockFile = $this->dataDir . '/.qqkk_tx.lock';
        if (!is_dir($this->dataDir)) {
            @mkdir($this->dataDir, 0750, true);
        }
    }

    private function safeName(string $collection): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $collection) ?? '';
        if ($name === '') {
            throw new InvalidArgumentException('Invalid collection name.');
        }
        return $name;
    }

    public function pathFor(string $collection): string
    {
        return $this->dataDir . '/' . $this->safeName($collection) . '.json';
    }

    public function read(string $collection, array $default = []): array
    {
        $file = $this->pathFor($collection);
        if (!is_file($file)) {
            return $default;
        }
        $fp = @fopen($file, 'rb');
        if (!$fp) {
            return $default;
        }
        try {
            if ($this->lockDepth === 0) {
                flock($fp, LOCK_SH);
            }
            $raw = stream_get_contents($fp);
            if ($raw === false || trim($raw) === '') {
                return $default;
            }
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : $default;
        } finally {
            if ($this->lockDepth === 0) {
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }
    }

    public function write(string $collection, array $data): void
    {
        $file = $this->pathFor($collection);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Failed to encode JSON for ' . $collection);
        }
        $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $bytes = @file_put_contents($tmp, $json . "\n", LOCK_EX);
        if ($bytes === false) {
            @unlink($tmp);
            throw new RuntimeException('Failed to write storage file for ' . $collection);
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('Atomic rename failed for ' . $collection);
        }
    }

    /**
     * Execute a multi-collection mutation inside an exclusive lock.
     * Prevents race conditions across wallet/deposit/withdrawal/bonus operations
     * on a single PHP host.
     */
    public function transaction(callable $fn): mixed
    {
        $acquiredHere = false;
        if ($this->lockDepth === 0) {
            $fp = @fopen($this->lockFile, 'c+');
            if (!$fp) {
                throw new RuntimeException('Unable to acquire storage lock.');
            }
            if (!flock($fp, LOCK_EX)) {
                fclose($fp);
                throw new RuntimeException('Unable to lock storage for exclusive write.');
            }
            $this->lockHandle = $fp;
            $acquiredHere = true;
        }
        $this->lockDepth++;
        try {
            return $fn($this);
        } finally {
            $this->lockDepth--;
            if ($acquiredHere && is_resource($this->lockHandle)) {
                fflush($this->lockHandle);
                flock($this->lockHandle, LOCK_UN);
                fclose($this->lockHandle);
                $this->lockHandle = null;
            }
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
