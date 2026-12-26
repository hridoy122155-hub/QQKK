<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

json_response([
    'ok' => true,
    'service' => 'QQKK Platform API (PHP 8.2)',
    'storage_mode' => DataService::mode(),
    'endpoints' => ['auth.php', 'user.php', 'wallet.php', 'bonus.php', 'support.php', 'games.php', 'demo.php', 'jackpot.php', 'oauth.php', 'real-bet.php'],
]);
