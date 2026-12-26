<?php
declare(strict_types=1);

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('admin');
}
AuthService::logoutAdmin();
redirect('login.php');
