<?php
declare(strict_types=1);

/**
 * Application Bootstrap
 *
 * Loads configuration, helpers, security utilities, and all backend services.
 * Pass $mode = 'admin' from /admin/* scripts to isolate session cookies strictly.
 */

if (!defined('QQKK_APP')) {
    define('QQKK_APP', true);
}

require_once dirname(__DIR__) . '/config.php';

if (PHP_SAPI !== 'cli') {
    $qqkkRenderSafe500 = static function (string $title = 'Temporary Server Error', string $message = 'Something went wrong while loading this page. Please try again shortly.'): void {
        if (!headers_sent()) {
            http_response_code(500);
        }
        $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $wantsJson = str_contains($reqUri, '/api/') || str_contains($reqUri, 'api.php')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
        if ($wantsJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
            }
            echo json_encode(['ok' => false, 'code' => 'SERVER_ERROR', 'error' => $message]);
            return;
        }
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>'
           . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . ' — QQKK</title></head>'
           . '<body style="margin:0;background:#041910;color:#e5e7eb;font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">'
           . '<div style="max-width:440px;background:#0b2a1d;border:1px solid rgba(250,204,21,0.28);border-radius:14px;padding:28px;text-align:center;">'
           . '<h1 style="margin:0 0 10px;font-size:20px;color:#facc15;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>'
           . '<p style="margin:0;font-size:14px;line-height:1.6;opacity:0.9;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
           . '</div></body></html>';
    };

    if (!APP_DEBUG) {
        $qqkkLogCtx = static function (): string {
            $mode = defined('QQKK_SESSION_MODE') ? (string) QQKK_SESSION_MODE : 'user';
            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            $path = (string) (parse_url($uri, PHP_URL_PATH) ?? '');
            if (str_contains($path, '/api/') || str_ends_with($path, 'api.php')) {
                return $mode . ':api';
            }
            return $mode;
        };

        set_exception_handler(static function (Throwable $e) use ($qqkkRenderSafe500, $qqkkLogCtx): void {
            error_log('[QQKK Uncaught][' . $qqkkLogCtx() . '] ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $qqkkRenderSafe500();
            exit;
        });

        register_shutdown_function(static function () use ($qqkkRenderSafe500, $qqkkLogCtx): void {
            $err = error_get_last();
            if ($err === null) {
                return;
            }
            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
            if (in_array((int) ($err['type'] ?? 0), $fatalTypes, true)) {
                error_log('[QQKK Fatal][' . $qqkkLogCtx() . '] ' . ($err['message'] ?? 'Unknown') . ' in ' . ($err['file'] ?? '?') . ':' . ($err['line'] ?? 0));
                $qqkkRenderSafe500();
            }
        });
        unset($qqkkLogCtx);
    }
    unset($qqkkRenderSafe500);
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth_guard.php';

// Core Data & Audit Services
require_once BASE_PATH . '/services/storage_interface.php';
require_once BASE_PATH . '/services/data_service.php';
require_once BASE_PATH . '/services/audit_service.php';
require_once BASE_PATH . '/services/settings_service.php';
require_once BASE_PATH . '/services/notification_service.php';
require_once BASE_PATH . '/services/transaction_service.php';
require_once BASE_PATH . '/services/wallet_service.php';
require_once BASE_PATH . '/services/user_service.php';
require_once BASE_PATH . '/services/auth_service.php';
require_once BASE_PATH . '/services/deposit_service.php';
require_once BASE_PATH . '/services/withdrawal_service.php';
require_once BASE_PATH . '/services/bonus_service.php';
require_once BASE_PATH . '/services/referral_service.php';
require_once BASE_PATH . '/services/vip_service.php';
require_once BASE_PATH . '/services/game_service.php';
require_once BASE_PATH . '/services/upload_service.php';
require_once BASE_PATH . '/services/banner_service.php';
require_once BASE_PATH . '/services/jackpot_service.php';
require_once BASE_PATH . '/services/demo_service.php';
require_once BASE_PATH . '/services/provider_service.php';
require_once BASE_PATH . '/services/compliance_service.php';
require_once BASE_PATH . '/services/payment_gateway_service.php';

// Fail-closed MySQL health check on web requests (NEVER silently falls back to JSON)
if (DB_ENABLED && PHP_SAPI !== 'cli') {
    try {
        DataService::mysql()->pdo();
    } catch (Throwable $dbErr) {
        $diag = class_exists('MysqlStorage') ? (MysqlStorage::diagnoseConfig() ?? 'connection_or_schema_error') : 'unknown';
        error_log('[QQKK Bootstrap] MySQL unavailable (' . $diag . '): ' . $dbErr->getMessage());
        $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $wantsJson = str_contains($reqUri, '/api/') || str_contains($reqUri, 'api.php')
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
        http_response_code(503);
        if ($wantsJson) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => false, 'code' => 'DB_UNAVAILABLE', 'error' => 'Service temporarily unavailable. Please try again later.']);
        } else {
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Temporarily Unavailable — QQKK</title></head>'
               . '<body style="margin:0;background:#041910;color:#e5e7eb;font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">'
               . '<div style="max-width:440px;background:#0b2a1d;border:1px solid rgba(250,204,21,0.28);border-radius:14px;padding:28px;text-align:center;">'
               . '<h1 style="margin:0 0 10px;font-size:20px;color:#facc15;">Service Temporarily Unavailable</h1>'
               . '<p style="margin:0;font-size:14px;line-height:1.6;opacity:0.9;">We are unable to reach the primary database right now. Please try again shortly.</p>'
               . '</div></body></html>';
        }
        exit;
    }
}

if (!defined('QQKK_SESSION_MODE')) {
    define('QQKK_SESSION_MODE', 'user');
}

if (QQKK_SESSION_MODE === 'admin') {
    start_admin_session();
} else {
    start_user_session();
}

// Capture ?r= referral code cleanly on user visits
if (QQKK_SESSION_MODE === 'user' && isset($_GET['r']) && is_string($_GET['r'])) {
    $ref = preg_replace('/[^a-zA-Z0-9]/', '', strtolower(trim($_GET['r']))) ?? '';
    if ($ref !== '' && strlen($ref) <= 32) {
        $_SESSION['qqkk_pending_ref'] = $ref;
    }
}
