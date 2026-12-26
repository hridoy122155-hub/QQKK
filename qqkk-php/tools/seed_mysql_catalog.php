<?php
declare(strict_types=1);

/**
 * CLI-Only MySQL Catalog Seeder (38 Games & 13 Providers ONLY)
 *
 * Idempotently seeds `games` and `game_providers` from storage/data/*.json into
 * MySQL `qqkk_storage_collections`. NEVER seeds fake users, demo balances,
 * deposits, withdrawals, or mock financial transactions.
 *
 * Usage (cPanel Terminal / SSH):
 *   php tools/seed_mysql_catalog.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!DB_ENABLED) {
    fwrite(STDERR, "DB_ENABLED is false. Configure MySQL in .env with DB_ENABLED=true first.\n");
    exit(1);
}

$providersFile = DATA_PATH . '/game_providers.json';
$gamesFile = DATA_PATH . '/games.json';
if (!is_file($providersFile) || !is_file($gamesFile)) {
    fwrite(STDERR, "Catalog JSON seed files missing in storage/data/.\n");
    exit(1);
}

$providers = json_decode((string) file_get_contents($providersFile), true);
$games = json_decode((string) file_get_contents($gamesFile), true);
if (!is_array($providers) || !is_array($games)) {
    fwrite(STDERR, "Failed to parse catalog JSON files.\n");
    exit(1);
}

DataService::store()->transaction(static function (StorageInterface $store) use ($providers, $games): void {
    $existingProviders = $store->read('game_providers');
    if (count($existingProviders) === 0) {
        $store->write('game_providers', $providers);
    }
    $existingGames = $store->read('games');
    if (count($existingGames) === 0) {
        $store->write('games', $games);
    }
});

$finalProviders = count(DataService::store()->read('game_providers'));
$finalGames = count(DataService::store()->read('games'));
echo "MySQL catalog ready: providers={$finalProviders}, games={$finalGames}" . PHP_EOL;
