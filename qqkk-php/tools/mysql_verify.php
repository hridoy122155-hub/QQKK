<?php
declare(strict_types=1);

/**
 * CLI-Only MySQL Production Verification Suite (PHP 8.2+ / InnoDB)
 *
 * Usage (cPanel Terminal / SSH):
 *   php tools/mysql_verify.php
 *
 * Never accessible over HTTP (CLI guard + .htaccess Require all denied).
 * Cleans up all synthetic __qqkk_verify_* rows automatically.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pass = 0;
$fail = 0;
$check = static function (string $name, bool $ok, string $detail = '') use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "[PASS] {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "[FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
};

// 1. PHP version & extensions
$check('PHP >= 8.2', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION);
foreach (['pdo', 'pdo_mysql', 'json', 'mbstring', 'openssl', 'session', 'fileinfo', 'gd', 'curl'] as $ext) {
    $check("Extension {$ext}", extension_loaded($ext));
}

// 2. Active storage mode & configuration checks
$check('.env file loaded', defined('QQKK_ENV_LOADED') && QQKK_ENV_LOADED === true, 'Place real credentials in public_html/.env (0600)');
$check('DB_ENABLED is true', DB_ENABLED === true, 'mode=' . DataService::mode());
$check('DB_NAME configured', !in_array(trim(DB_NAME), ['', 'YOUR_DATABASE_NAME'], true));
$check('DB_USER configured', !in_array(trim(DB_USER), ['', 'YOUR_DATABASE_USER'], true));
$check('DB_PASS not placeholder', trim(DB_PASS) !== 'YOUR_DATABASE_PASSWORD');
$diag = MysqlStorage::diagnoseConfig();
$check('MysqlStorage::diagnoseConfig() OK', $diag === null, $diag ?? 'ready');
$check('DataService::store() is MysqlCollectionStore', DataService::store() instanceof MysqlCollectionStore);

foreach ([
    'Header logo file' => BASE_PATH . '/assets/images/header_logo_qqkk_1797700245661.jpg',
    'Auth logo file' => BASE_PATH . '/assets/images/auth_logo_qqkk_1797700247057.jpg',
    'Splash image file' => BASE_PATH . '/assets/images/splash_qqkk_1797700246180.jpg',
] as $label => $path) {
    $check($label, is_file($path) && filesize($path) > 0, basename($path));
}

foreach ([
    'storage/logs writable' => STORAGE_PATH . '/logs',
    'assets/uploads writable' => BASE_PATH . '/assets/uploads',
] as $label => $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $check($label, is_dir($dir) && is_writable($dir), $dir);
}

$sessDir = STORAGE_PATH . '/sessions';
if (!is_dir($sessDir)) {
    @mkdir($sessDir, 0700, true);
}
$check('storage/sessions writable (fallback)', is_dir($sessDir) && is_writable($sessDir));

if (!DB_ENABLED) {
    fwrite(STDERR, "Set DB_ENABLED=true and configure MySQL credentials in .env before running mysql_verify.php\n");
    exit(1);
}

// 3. Real PDO connection & 46 InnoDB tables
$mysql = DataService::mysql();
try {
    $pdo = $mysql->pdo();
    $srvVer = (string) ($pdo->getAttribute(PDO::ATTR_SERVER_VERSION) ?? '');
    $check('Real PDO MySQL connection', true, $srvVer !== '' ? 'server=' . $srvVer : '');
    $verOk = true;
    if ($srvVer !== '') {
        $isMaria = stripos($srvVer, 'mariadb') !== false;
        if (preg_match('/(\d+\.\d+\.\d+)/', $srvVer, $vm) === 1) {
            $verOk = $isMaria
                ? version_compare($vm[1], '10.2.7', '>=')
                : version_compare($vm[1], '5.7.8', '>=');
        }
    }
    $check('DB supports JSON/CHECK schema (MySQL 5.7.8+ / MariaDB 10.2.7+)', $verOk, $srvVer);
} catch (Throwable $e) {
    $check('Real PDO MySQL connection', false, $e->getMessage());
    exit(1);
}

$tables = $mysql->fetchAll(
    'SELECT table_name, engine FROM information_schema.tables WHERE table_schema = DATABASE()'
);
$byName = [];
$nonInno = [];
foreach ($tables as $t) {
    $tn = strtolower((string) ($t['table_name'] ?? $t['TABLE_NAME'] ?? ''));
    $eng = (string) ($t['engine'] ?? $t['ENGINE'] ?? '');
    $byName[$tn] = $eng;
    if (strcasecmp($eng, 'InnoDB') !== 0) {
        $nonInno[] = "{$tn}({$eng})";
    }
}
$check('InnoDB tables count >= 46', count($byName) >= 46, 'found=' . count($byName));
$check('All tables use InnoDB', count($nonInno) === 0, implode(', ', $nonInno));
$check('qqkk_storage_collections table exists', isset($byName['qqkk_storage_collections']));

// 4. Transactional CRUD + SELECT ... FOR UPDATE + Rollback test
$store = DataService::store();
$testCol = '__qqkk_verify_crud';
try {
    // Write & read
    $store->transaction(static function (StorageInterface $s) use ($testCol): void {
        $s->write($testCol, [['id' => 1, 'balance' => 0.00, 'note' => 'init']]);
    });
    $rows = $store->read($testCol);
    $check('MySQL write/read round-trip', count($rows) === 1 && (float) ($rows[0]['balance'] ?? -1) === 0.00);

    // Rollback atomicity test
    $rolledBack = false;
    try {
        $store->transaction(static function (StorageInterface $s) use ($testCol): void {
            $cur = $s->read($testCol); // Executes SELECT ... FOR UPDATE inside transaction
            $cur[0]['balance'] = 999.99;
            $s->write($testCol, $cur);
            throw new RuntimeException('intentional rollback');
        });
    } catch (RuntimeException) {
        $rolledBack = true;
    }
    $afterRollback = $store->read($testCol);
    $check(
        'InnoDB transaction rollback atomicity',
        $rolledBack && (float) ($afterRollback[0]['balance'] ?? -1) === 0.00
    );

    // Zero-balance demo default check
    $check('DemoService::DEFAULT_BALANCE === 0.00', DemoService::DEFAULT_BALANCE === 0.00);

    // Games catalog presence check
    $games = GameService::listGames('all', '', false);
    $check('Games loaded from active MySQL store', count($games) === 38, 'count=' . count($games));
} finally {
    // Clean up synthetic test collection
    $mysql->query('DELETE FROM qqkk_storage_collections WHERE collection_name = :n', [':n' => $testCol]);
}

echo PHP_EOL . "Summary: PASS={$pass}, FAIL={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
