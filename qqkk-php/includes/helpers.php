<?php
declare(strict_types=1);

/**
 * Shared Utility & Presentation Helpers
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

function e(mixed $val): string
{
    return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string|null $val): float
{
    return round((float) ($val ?? 0), 2);
}

function fmt_money(float|int|string|null $val): string
{
    return number_format(money($val), 2, '.', ',');
}

function now_iso(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('Y-m-d H:i:s');
}

function today_key(?string $tz = null): string
{
    $zone = $tz ?: APP_TIMEZONE;
    try {
        return (new DateTimeImmutable('now', new DateTimeZone($zone)))->format('Y-m-d');
    } catch (Throwable) {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    }
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function qqkk_normalize_asset_path(string $url): string
{
    $v = trim(str_replace(["\\", "\0"], ['/', ''], $url));
    if ($v === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $v) === 1) {
        return $v;
    }
    if (str_starts_with($v, './')) {
        $v = substr($v, 2);
    }
    return ltrim($v, '/');
}

function qqkk_base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($script !== '' && PHP_SAPI !== 'cli') {
        $dir = rtrim(dirname($script), '/');
        foreach (['/admin', '/api', '/pages', '/includes', '/services', '/tools'] as $sub) {
            if ($dir === $sub) {
                return '';
            }
            if (str_ends_with($dir, $sub)) {
                $dir = substr($dir, 0, -strlen($sub));
                break;
            }
        }
        return ($dir === '' || $dir === '.' || $dir === '/') ? '' : '/' . trim($dir, '/');
    }
    if (defined('APP_URL') && APP_URL !== '') {
        $parsed = parse_url(APP_URL, PHP_URL_PATH);
        if (is_string($parsed) && $parsed !== '' && $parsed !== '/') {
            return '/' . trim($parsed, '/');
        }
    }
    return '';
}

function is_safe_url(string $url): bool
{
    $v = trim($url);
    if ($v === '') {
        return true;
    }
    if (preg_match('#^https?://[^\s]+$#i', $v) === 1) {
        return true;
    }
    $norm = qqkk_normalize_asset_path($v);
    return str_starts_with($norm, 'assets/') && !str_contains($norm, '..') && !str_contains($v, "\0");
}

function asset_url(string $url): string
{
    $v = trim($url);
    if ($v === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $v) === 1) {
        return $v;
    }
    $norm = qqkk_normalize_asset_path($v);
    if ($norm === '' || str_contains($norm, '..')) {
        return '';
    }
    $base = qqkk_base_path();
    return ($base === '' ? '/' : $base . '/') . $norm;
}

function canonical_url(string $path = ''): string
{
    $base = rtrim(active_base_url(), '/');
    $clean = ltrim(str_replace(["\r", "\n"], '', trim($path)), '/');
    return $clean === '' ? ($base . '/') : ($base . '/' . $clean);
}

function admin_asset_url(string $url): string
{
    return asset_url($url);
}

function make_ref(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function make_account_id(int $userId): string
{
    return 'QQ' . str_pad((string) $userId, 6, '0', STR_PAD_LEFT);
}

function make_invite_code(int $userId): string
{
    return strtolower(substr(hash('sha256', 'qqkk-ref-' . $userId . '-' . random_int(1000, 99999)), 0, 8));
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_input(): array
{
    $ct = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($ct, 'application/json')) {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function redirect(string $path): never
{
    $safe = str_replace(["\r", "\n"], '', $path);
    header('Location: ' . $safe);
    exit;
}

function paginate(array $items, int $page = 1, int $perPage = 20): array
{
    $total = count($items);
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = max(1, min($pages, $page));
    $offset = ($page - 1) * $perPage;
    return [
        'items' => array_slice($items, $offset, $perPage),
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'pages' => $pages,
    ];
}

function valid_date_match(string $dateStr, string $range): bool
{
    if ($range === '' || $range === 'all') {
        return true;
    }
    $d = substr(str_replace('/', '-', $dateStr), 0, 10);
    if ($d === '') {
        return false;
    }
    $today = today_key();
    if ($range === 'today') {
        return $d === $today;
    }
    if ($range === '7d') {
        $cut = date('Y-m-d', strtotime($today . ' -6 days'));
        return $d >= $cut && $d <= $today;
    }
    if ($range === 'month') {
        return substr($d, 0, 7) === substr($today, 0, 7);
    }
    return true;
}

function flash_set(string $key, string $msg): void
{
    $_SESSION['flash_' . $key] = $msg;
}

function flash_get(string $key): ?string
{
    $k = 'flash_' . $key;
    if (!isset($_SESSION[$k])) {
        return null;
    }
    $msg = (string) $_SESSION[$k];
    unset($_SESSION[$k]);
    return $msg;
}

function active_base_url(): string
{
    if (APP_URL !== '') {
        return APP_URL;
    }
    $https = function_exists('qqkk_is_https')
        ? qqkk_is_https()
        : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443'));
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return $scheme . '://' . $host . qqkk_base_path();
}
