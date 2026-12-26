<?php
declare(strict_types=1);

/**
 * Security Layer — Isolated Sessions, CSRF, Rate Limiting & Password Hashing
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

function qqkk_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    $xfp = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($xfp !== '') {
        $first = trim(explode(',', $xfp)[0]);
        if ($first === 'https') {
            return true;
        }
    }
    $cfv = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');
    if ($cfv !== '' && str_contains(strtolower($cfv), '"https"')) {
        return true;
    }
    return false;
}

function qqkk_ensure_writable_session_path(): void
{
    $cur = trim((string) ini_get('session.save_path'));
    // Strip optional "N;" prefix used by PHP save_path depth notation
    if (str_contains($cur, ';')) {
        $parts = explode(';', $cur);
        $cur = (string) end($parts);
    }
    if ($cur !== '' && @is_dir($cur) && @is_writable($cur)) {
        return;
    }
    $fallback = defined('STORAGE_PATH') ? STORAGE_PATH . '/sessions' : dirname(__DIR__) . '/storage/sessions';
    if (!@is_dir($fallback)) {
        @mkdir($fallback, 0700, true);
    }
    if (@is_dir($fallback) && @is_writable($fallback)) {
        @ini_set('session.save_path', $fallback);
        return;
    }
    error_log('[QQKK Session] Neither PHP session.save_path nor storage/sessions/ is writable. Check folder permissions (0700/0755).');
}

function qqkk_enforce_session_expiry(string $prefix, int $idleSeconds, int $absoluteSeconds): void
{
    $now = time();
    $createdKey = '_qqkk_' . $prefix . '_created_at';
    $activeKey = '_qqkk_' . $prefix . '_last_activity';
    $created = (int) ($_SESSION[$createdKey] ?? 0);
    $last = (int) ($_SESSION[$activeKey] ?? 0);

    if (($created > 0 && ($now - $created) > $absoluteSeconds) || ($last > 0 && ($now - $last) > $idleSeconds)) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', $now - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION[$createdKey] = $now;
        $_SESSION[$activeKey] = $now;
        return;
    }

    if ($created === 0) {
        $_SESSION[$createdKey] = $now;
    }
    $_SESSION[$activeKey] = $now;
}

function start_user_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === USER_SESSION_NAME) {
            return;
        }
        session_write_close();
    }
    qqkk_ensure_writable_session_path();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME_USER);
    session_name(USER_SESSION_NAME);
    $cookiePath = function_exists('qqkk_base_path') ? (qqkk_base_path() ?: '/') : '/';
    if ($cookiePath !== '/' && !str_ends_with($cookiePath, '/')) {
        $cookiePath .= '/';
    }
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME_USER,
        'path' => $cookiePath,
        'secure' => qqkk_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    qqkk_enforce_session_expiry('user', SESSION_LIFETIME_USER, SESSION_LIFETIME_USER * 4);
}

function start_admin_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === ADMIN_SESSION_NAME) {
            return;
        }
        session_write_close();
    }
    qqkk_ensure_writable_session_path();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME_ADMIN);
    session_name(ADMIN_SESSION_NAME);
    $base = function_exists('qqkk_base_path') ? qqkk_base_path() : '';
    $adminCookiePath = ($base === '' ? '' : $base) . '/admin/';
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME_ADMIN,
        'path' => $adminCookiePath,
        'secure' => qqkk_is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    qqkk_enforce_session_expiry('admin', SESSION_LIFETIME_ADMIN, SESSION_LIFETIME_ADMIN * 3);
}

function csrf_token(string $bucket = 'user'): string
{
    $key = '_csrf_' . $bucket;
    if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function csrf_field(string $bucket = 'user'): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token($bucket)) . '">';
}

function csrf_verify(?string $provided, string $bucket = 'user'): bool
{
    $key = '_csrf_' . $bucket;
    $expected = $_SESSION[$key] ?? '';
    if (!is_string($expected) || $expected === '' || !is_string($provided) || $provided === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

function require_csrf_post(string $bucket = 'user', bool $isJson = false): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        http_response_code(405);
        exit('Method Not Allowed');
    }
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $body = read_json_input();
    $token = $headerToken ?: ($body['csrf_token'] ?? ($_POST['csrf_token'] ?? null));
    if (!csrf_verify(is_string($token) ? $token : null, $bucket)) {
        $sessKey = '_csrf_' . $bucket;
        $reason = (empty($_SESSION[$sessKey]) || !is_string($_SESSION[$sessKey]))
            ? 'missing_session_token'
            : ((!is_string($token) || $token === '') ? 'missing_request_token' : 'token_mismatch');
        error_log('[QQKK CSRF] Rejected POST (' . $bucket . ', reason=' . $reason . ', has_cookie=' . (!empty($_COOKIE[session_name()]) ? '1' : '0') . ').');
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Invalid or expired security token. Please reload the page.'], 403);
        }
        http_response_code(403);
        exit('Invalid CSRF token. Please refresh and try again.');
    }
}

function hash_password_secure(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

function verify_password_secure(string $plain, string $hash): bool
{
    if ($hash === '' || $plain === '') {
        return false;
    }
    return password_verify($plain, $hash);
}

/**
 * Simple file-backed rate limiter keyed by scope + IP/username hash.
 */
function rate_limit_check(string $scope, string $identifier, int $maxAttempts, int $windowSec): array
{
    $bucketKey = hash('sha256', $scope . '|' . strtolower($identifier) . '|' . client_ip());
    return DataService::store()->transaction(static function (StorageInterface $store) use ($bucketKey, $maxAttempts, $windowSec): array {
        $now = time();
        $all = $store->read('rate_limits');
        $cleaned = [];
        foreach ($all as $k => $entry) {
            if (is_array($entry) && (int) ($entry['reset_at'] ?? 0) > $now) {
                $cleaned[$k] = $entry;
            }
        }
        $cur = $cleaned[$bucketKey] ?? ['count' => 0, 'reset_at' => $now + $windowSec];
        $allowed = (int) $cur['count'] < $maxAttempts;
        $store->write('rate_limits', $cleaned);
        return [
            'allowed' => $allowed,
            'remaining' => max(0, $maxAttempts - (int) $cur['count']),
            'retry_after' => max(0, (int) $cur['reset_at'] - $now),
        ];
    });
}

function rate_limit_hit(string $scope, string $identifier, int $windowSec): void
{
    $bucketKey = hash('sha256', $scope . '|' . strtolower($identifier) . '|' . client_ip());
    DataService::store()->transaction(static function (StorageInterface $store) use ($bucketKey, $windowSec): void {
        $now = time();
        $all = $store->read('rate_limits');
        $cur = $all[$bucketKey] ?? ['count' => 0, 'reset_at' => $now + $windowSec];
        if ((int) ($cur['reset_at'] ?? 0) <= $now) {
            $cur = ['count' => 0, 'reset_at' => $now + $windowSec];
        }
        $cur['count'] = (int) $cur['count'] + 1;
        $all[$bucketKey] = $cur;
        $store->write('rate_limits', $all);
    });
}

function rate_limit_clear(string $scope, string $identifier): void
{
    $bucketKey = hash('sha256', $scope . '|' . strtolower($identifier) . '|' . client_ip());
    DataService::store()->transaction(static function (StorageInterface $store) use ($bucketKey): void {
        $all = $store->read('rate_limits');
        unset($all[$bucketKey]);
        $store->write('rate_limits', $all);
    });
}
