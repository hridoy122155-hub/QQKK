<?php
declare(strict_types=1);

/**
 * Real-Money Wagering Safety Endpoint — EXPLICITLY DISABLED BY DEFAULT
 *
 * Returns HTTP 403 Forbidden (`REAL_MONEY_DISABLED`) unless server ENV licensing flag,
 * jurisdiction license, KYC/AML, and age verification ALL pass.
 * Virtual demo games must ONLY use `api/demo.php`.
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$user = AuthService::currentUser();
$uid = $user ? (int) ($user['id'] ?? 0) : 0;
$country = strtoupper(substr(trim((string) ($_GET['country'] ?? 'BD')), 0, 2)) ?: 'BD';
$gate = ComplianceService::canProcessRealMoneyWagering($uid, $country);

if (empty($gate['allowed'])) {
    json_response([
        'ok' => false,
        'code' => 'REAL_MONEY_DISABLED',
        'error' => 'Real-money wagering is disabled by default. Use isolated non-cashable Virtual Points (Free Play) games instead.',
        'compliance' => $gate,
    ], 403);
}

// Even if future licensed deployment enables ENV flags, real-money wagering adapter is not wired here.
json_response([
    'ok' => false,
    'code' => 'LICENSED_ADAPTER_REQUIRED',
    'error' => 'No licensed real-money provider wagering adapter is connected.',
    'compliance' => $gate,
], 501);
