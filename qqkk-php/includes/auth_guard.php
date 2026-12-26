<?php
declare(strict_types=1);

/**
 * Authorization Guards (Strictly Separate User vs Admin + Granular RBAC)
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

function qqkk_has_user_cookie_only(): bool
{
    $hasUserCookie = !empty($_COOKIE[USER_SESSION_NAME]);
    $hasBearer = !empty($_SERVER['HTTP_AUTHORIZATION']) && stripos((string) $_SERVER['HTTP_AUTHORIZATION'], 'Bearer ') === 0;
    return $hasUserCookie || $hasBearer;
}

function require_user_page(): array
{
    $user = AuthService::currentUser();
    if (!$user) {
        $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
        redirect('login.php?next=' . rawurlencode($next));
    }
    return $user;
}

function require_user_api(): array
{
    $user = AuthService::currentUser();
    if (!$user) {
        json_response(['ok' => false, 'error' => 'Please sign in to continue.'], 401);
    }
    return $user;
}

function require_admin_page(?string $permission = null): array
{
    $base = function_exists('qqkk_base_path') ? qqkk_base_path() : '';
    $adminBase = ($base === '' ? '' : $base) . '/admin/';
    if (!AuthService::hasOwnerAdmin()) {
        redirect($adminBase . 'setup.php');
    }
    $admin = AuthService::currentAdmin();
    if (!$admin) {
        redirect($adminBase . 'login.php');
    }
    if ($permission !== null && !AuthService::adminHasPermission($admin, $permission)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden — QQKK Admin</title><link rel="stylesheet" href="' . e(asset_url('assets/css/admin.css')) . '"></head>';
        echo '<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;"><div class="adm-card" style="max-width:440px;text-align:center;">';
        echo '<h2 style="margin:0 0 8px;color:#fca5a5;">403 Forbidden</h2>';
        echo '<p style="margin:0 0 18px;color:var(--adm-muted);font-size:13.5px;">Your Staff Admin role does not have permission to access this module.</p>';
        echo '<a class="adm-btn adm-btn-green" href="index.php?mod=dashboard">Return to Dashboard</a></div></body></html>';
        exit;
    }
    return $admin;
}

function require_admin_api(?string $permission = null): array
{
    $admin = AuthService::currentAdmin();
    if (!$admin) {
        if (qqkk_has_user_cookie_only()) {
            json_response(['ok' => false, 'error' => 'Forbidden: User sessions or tokens cannot access Admin APIs.'], 403);
        }
        json_response(['ok' => false, 'error' => 'Admin authentication required.'], 401);
    }
    if ($permission !== null && !AuthService::adminHasPermission($admin, $permission)) {
        json_response(['ok' => false, 'error' => 'Forbidden: Missing permission (' . $permission . ').'], 403);
    }
    return $admin;
}

function require_owner_api(): array
{
    $admin = require_admin_api();
    if (($admin['role'] ?? '') !== 'owner') {
        json_response(['ok' => false, 'error' => 'Owner permission required for this action.'], 403);
    }
    return $admin;
}
