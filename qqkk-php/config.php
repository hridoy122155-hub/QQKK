<?php
declare(strict_types=1);

/**
 * QQKK Platform — Core Configuration (PHP 8.2+)
 *
 * Storage Mode:
 * - DB_ENABLED = true   -> PDO/MySQL InnoDB storage adapter (PRODUCTION DEFAULT; import database.sql first)
 * - DB_ENABLED = false  -> JSON file storage adapter (explicit development/fallback mode only)
 *
 * Never commit real production credentials or secrets to version control.
 */

if (!defined('QQKK_APP')) {
    define('QQKK_APP', true);
}

// Lightweight .env loader (reads key=value pairs from .env or fallback config/.env)
$__qqkkEnvLoaded = false;
(static function () use (&$__qqkkEnvLoaded): void {
    $candidates = [__DIR__ . '/.env', __DIR__ . '/config/.env'];
    $envPath = null;
    foreach ($candidates as $cand) {
        if (is_file($cand) && is_readable($cand)) {
            $envPath = $cand;
            break;
        }
    }
    if ($envPath === null) {
        return;
    }
    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    $__qqkkEnvLoaded = true;
    foreach ($lines as $idx => $line) {
        if ($idx === 0 && str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = trim(substr($trimmed, 7));
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if ($key === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
            continue;
        }
        $existingEnv = $_ENV[$key] ?? null;
        if ($existingEnv !== null && $existingEnv !== '') {
            continue;
        }
        $first = $val !== '' ? $val[0] : '';
        if (($first === '"' || $first === "'") && strlen($val) >= 2) {
            $close = strrpos($val, $first);
            if ($close !== false && $close > 0) {
                $val = substr($val, 1, $close - 1);
                if ($first === '"') {
                    $val = str_replace(['\\"', '\\\\'], ['"', '\\'], $val);
                }
            }
        } else {
            $commentPos = strpos($val, ' #');
            if ($commentPos !== false) {
                $val = rtrim(substr($val, 0, $commentPos));
            }
        }
        $_ENV[$key] = $val;
        @putenv($key . '=' . $val);
    }
})();
define('QQKK_ENV_LOADED', $__qqkkEnvLoaded);
unset($__qqkkEnvLoaded);

function qqkk_env(string $key, string $default = ''): string
{
    $v = $_ENV[$key] ?? null;
    if ($v === null || $v === '') {
        $g = getenv($key);
        $v = ($g === false || $g === '') ? null : $g;
    }
    return $v === null ? $default : (string) $v;
}

// ===== ENVIRONMENT & ERROR HANDLING =====
define('APP_NAME', qqkk_env('APP_NAME', 'qqkk0.sbs'));
define('APP_ENV', qqkk_env('APP_ENV', 'production')); // production | development
define('APP_DEBUG', filter_var(qqkk_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('APP_URL', rtrim(qqkk_env('APP_URL', 'https://qqkk0.sbs'), '/'));
define('APP_TIMEZONE', qqkk_env('APP_TIMEZONE', 'Asia/Dhaka'));

date_default_timezone_set(APP_TIMEZONE);

$__qqkkLogDir = __DIR__ . '/storage/logs';
if (!is_dir($__qqkkLogDir)) {
    @mkdir($__qqkkLogDir, 0755, true);
}

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    if (is_dir($__qqkkLogDir) && is_writable($__qqkkLogDir)) {
        ini_set('error_log', $__qqkkLogDir . '/php_errors.log');
    }
    error_reporting(E_ALL & ~E_DEPRECATED);
}
unset($__qqkkLogDir);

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
define('DB_NAME', qqkk_env('DB_NAME', 'YOUR_DATABASE_NAME'));
define('DB_USER', qqkk_env('DB_USER', 'YOUR_DATABASE_USER'));
define('DB_PASS', qqkk_env('DB_PASS', 'YOUR_DATABASE_PASSWORD'));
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

// SMS OTP is intentionally disabled (mobile number + password registration/login only)
define('SMS_OTP_ENABLED', false);
define('SMS_PROVIDER', '');
define('SMS_API_KEY', '');

define('GAME_AGGREGATOR_ENABLED', filter_var(qqkk_env('GAME_AGGREGATOR_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('GAME_AGGREGATOR_URL', qqkk_env('GAME_AGGREGATOR_URL', ''));
define('GAME_AGGREGATOR_KEY', qqkk_env('GAME_AGGREGATOR_KEY', ''));

define('CLOUD_STORAGE_ENABLED', filter_var(qqkk_env('CLOUD_STORAGE_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('CLOUD_STORAGE_BUCKET', qqkk_env('CLOUD_STORAGE_BUCKET', ''));

// ===== OAUTH SOCIAL SIGN-IN (DISABLED UNTIL REAL CREDENTIALS PROVIDED) =====
define('GOOGLE_OAUTH_ENABLED', filter_var(qqkk_env('GOOGLE_OAUTH_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('GOOGLE_CLIENT_ID', qqkk_env('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', qqkk_env('GOOGLE_CLIENT_SECRET', ''));
define('GOOGLE_REDIRECT_URI', qqkk_env('GOOGLE_REDIRECT_URI', APP_URL !== '' ? APP_URL . '/api/oauth.php?provider=google&action=callback' : ''));

define('FACEBOOK_OAUTH_ENABLED', filter_var(qqkk_env('FACEBOOK_OAUTH_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('FACEBOOK_APP_ID', qqkk_env('FACEBOOK_APP_ID', ''));
define('FACEBOOK_APP_SECRET', qqkk_env('FACEBOOK_APP_SECRET', ''));
define('FACEBOOK_REDIRECT_URI', qqkk_env('FACEBOOK_REDIRECT_URI', APP_URL !== '' ? APP_URL . '/api/oauth.php?provider=facebook&action=callback' : ''));

/**
 * Return public OAuth readiness status without exposing secrets.
 */
function qqkk_oauth_status(string $provider): array
{
    $p = strtolower(trim($provider));
    $missing = [];
    if ($p === 'google') {
        $enabled = GOOGLE_OAUTH_ENABLED;
        if (GOOGLE_CLIENT_ID === '') $missing[] = 'GOOGLE_CLIENT_ID';
        if (GOOGLE_CLIENT_SECRET === '') $missing[] = 'GOOGLE_CLIENT_SECRET';
        $redirect = GOOGLE_REDIRECT_URI;
        if ($redirect === '') $missing[] = 'GOOGLE_REDIRECT_URI (or APP_URL)';
        if (!function_exists('curl_init')) $missing[] = 'PHP curl extension';
        return [
            'provider' => 'google',
            'enabled' => $enabled,
            'configured' => $enabled && count($missing) === 0,
            'redirect_uri' => $redirect,
            'missing' => $missing,
        ];
    }
    if ($p === 'facebook') {
        $enabled = FACEBOOK_OAUTH_ENABLED;
        if (FACEBOOK_APP_ID === '') $missing[] = 'FACEBOOK_APP_ID';
        if (FACEBOOK_APP_SECRET === '') $missing[] = 'FACEBOOK_APP_SECRET';
        $redirect = FACEBOOK_REDIRECT_URI;
        if ($redirect === '') $missing[] = 'FACEBOOK_REDIRECT_URI (or APP_URL)';
        if (!function_exists('curl_init')) $missing[] = 'PHP curl extension';
        return [
            'provider' => 'facebook',
            'enabled' => $enabled,
            'configured' => $enabled && count($missing) === 0,
            'redirect_uri' => $redirect,
            'missing' => $missing,
        ];
    }
    return [
        'provider' => $p,
        'enabled' => false,
        'configured' => false,
        'redirect_uri' => '',
        'missing' => ['Unsupported provider'],
    ];
}
