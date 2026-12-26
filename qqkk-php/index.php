<?php
declare(strict_types=1);

/**
 * QQKK User Panel Front Controller / Router
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'user');
require_once __DIR__ . '/includes/bootstrap.php';

$page = strtolower(preg_replace('/[^a-z0-9-]/', '', (string) ($_GET['page'] ?? 'home')) ?? 'home');

$routes = [
    'home' => ['file' => 'home.php', 'auth' => false],
    'search' => ['file' => 'search.php', 'auth' => false],
    'announcements' => ['file' => 'announcements.php', 'auth' => false],
    'help' => ['file' => 'help.php', 'auth' => false],
    'support' => ['file' => 'support.php', 'auth' => true],
    'rewards' => ['file' => 'rewards.php', 'auth' => false],
    'jackpot' => ['file' => 'jackpot.php', 'auth' => false],
    'member-center' => ['file' => 'member-center.php', 'auth' => true],
    'profile' => ['file' => 'profile.php', 'auth' => true],
    'wallet' => ['file' => 'wallet.php', 'auth' => true],
    'deposit' => ['file' => 'deposit.php', 'auth' => true],
    'withdrawal' => ['file' => 'withdrawal.php', 'auth' => true],
    'transactions' => ['file' => 'transactions.php', 'auth' => true],
    'receipt' => ['file' => 'receipt.php', 'auth' => true],
    'daily-bonus' => ['file' => 'daily-bonus.php', 'auth' => true],
    'vip' => ['file' => 'vip.php', 'auth' => true],
    'referral' => ['file' => 'referral.php', 'auth' => true],
    'mailbox' => ['file' => 'mailbox.php', 'auth' => true],
    'notifications' => ['file' => 'notifications.php', 'auth' => true],
    'betting-records' => ['file' => 'betting-records.php', 'auth' => true],
    'security' => ['file' => 'security.php', 'auth' => true],
    'demo-game' => ['file' => 'demo-game.php', 'auth' => false],
];

if (!isset($routes[$page])) {
    $page = 'home';
}

$route = $routes[$page];
$activePage = $page;
$currentUser = $route['auth'] ? require_user_page() : AuthService::currentUser();

require BASE_PATH . '/pages/' . $route['file'];
