<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

if (isAdminLoggedIn()) {
    header('Location: ' . url('admin-panel/dashboard.php'));
    exit;
}

header('Location: ' . url('admin-panel/login.php'));
exit;
