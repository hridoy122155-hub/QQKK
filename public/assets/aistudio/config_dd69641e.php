<?php
declare(strict_types=1);

/**
 * QQKK Platform — Core Configuration (PHP 8.2+)
 *
 * Storage Mode:
 * - DB_ENABLED = false  -> JSON file storage adapter (initial mode, zero MySQL setup needed)
 * - DB_ENABLED = true   -> PDO/MySQL storage adapter (import database.sql first)
 *
 * Never commit real production credentials or secrets to version control.
 */

if (!defined('QQKK_APP')) {
    define('QQKK_APP', true);
}

// Lightweight .env loader (reads key=value pairs if .env exists in project root)
(static function (): void {
    $envPath = __DIR__ . '/.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }
    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if ($key === '' || array_key_exists($key, $_ENV)) {
            continue;
        }
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        $_ENV[$key] = $val;
        @putenv($key . '=' . $val);
    }
})();

function qqkk_env(string $key, string $default = ''): string
{
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === null) ? $default : (string) $v;
}

// ===== ENVIRONMENT & ERROR HANDLING =====
define('APP_NAME', qqkk_env('APP_NAME', 'qqkk0.sbs'));
define('APP_ENV', qqkk_env('APP_ENV', 'production')); // production | development
define('APP_DEBUG', filter_var(qqkk_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('APP_URL', rtrim(qqkk_env('APP_URL', ''), '/'));
define('APP_TIMEZONE', qqkk_env('APP_TIMEZONE', 'Asia/Dhaka'));

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/storage/logs/php_errors.log');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// ===== PATHS =====
define('BASE_PATH', __DIR__);
define('STORAGE_PATH', __DIR__ . '/storage');
define('DATA_PATH', __DIR__ . '/storage/data');
define('LOG_PATH', __DIR__ . '/storage/logs');

// ===== STORAGE / PRIMARY MYSQL CONFIGURATION =====
// Production default: DB_ENABLED=true (MySQL InnoDB via PDO + SELECT ... FOR UPDATE).
// NEVER falls back to JSON silently when DB_ENABLED=true fails to connect.
// Set DB_ENABLED=false explicitly in .env ONLY for local/non-MySQL development.
define('DB_ENABLED', filter_var(qqkk_env('DB_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN));
define('DB_HOST', qqkk_env('DB_HOST', 'localhost'));
define('DB_PORT', (int) qqkk_env('DB_PORT', '3306'));
define('DB_NAME', qqkk_env('DB_NAME', 'qqkksbs_qqkk'));
define('DB_USER', qqkk_env('DB_USER', 'qqkksbs_qqkk'));
define('DB_PASS', qqkk_env('DB_PASS', 'qqkksbs_qqkk'));
define('DB_CHARSET', 'utf8mb4');

// ===== SESSION ISOLATION (USER vs ADMIN) =====
define('USER_SESSION_NAME', 'QQKK_USER_SESS');
define('ADMIN_SESSION_NAME', 'QQKK_ADMIN_SESS');
define('SESSION_LIFETIME_USER', 60 * 60 * 24 * 7); // 7 days
define('SESSION_LIFETIME_ADMIN', 60 * 60 * 4);     // 4 hours

// ===== RATE LIMITING & SECURITY =====
define('RATE_LIMIT_LOGIN_MAX', 5);
define('RATE_LIMIT_LOGIN_WINDOW', 300); // 5 minutes
define('RATE_LIMIT_ADMIN_MAX', 5);
define('RATE_LIMIT_ADMIN_WINDOW', 600); // 10 minutes
define('MIN_DEPOSIT_AMOUNT', 100.00);
define('MAX_DEPOSIT_AMOUNT', 25000.00);
define('MIN_WITHDRAW_AMOUNT', 100.00);
define('MAX_WITHDRAW_AMOUNT', 25000.00);

// ===== EXTERNAL INTEGRATIONS (DISABLED UNTIL REAL CREDENTIALS PROVIDED) =====
define('BKASH_API_ENABLED', filter_var(qqkk_env('BKASH_API_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('BKASH_APP_KEY', qqkk_env('BKASH_APP_KEY', ''));
define('BKASH_APP_SECRET', qqkk_env('BKASH_APP_SECRET', ''));

define('NAGAD_API_ENABLED', filter_var(qqkk_env('NAGAD_API_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('NAGAD_MERCHANT_ID', qqkk_env('NAGAD_MERCHANT_ID', ''));

define('ROCKET_API_ENABLED', filter_var(qqkk_env('ROCKET_API_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));

define('SMS_OTP_ENABLED', filter_var(qqkk_env('SMS_OTP_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('SMS_PROVIDER', qqkk_env('SMS_PROVIDER', ''));
define('SMS_API_KEY', qqkk_env('SMS_API_KEY', ''));

define('GAME_AGGREGATOR_ENABLED', filter_var(qqkk_env('GAME_AGGREGATOR_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('GAME_AGGREGATOR_URL', qqkk_env('GAME_AGGREGATOR_URL', ''));
define('GAME_AGGREGATOR_KEY', qqkk_env('GAME_AGGREGATOR_KEY', ''));

define('CLOUD_STORAGE_ENABLED', filter_var(qqkk_env('CLOUD_STORAGE_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('CLOUD_STORAGE_BUCKET', qqkk_env('CLOUD_STORAGE_BUCKET', ''));
