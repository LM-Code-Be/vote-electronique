<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/user_auth.php';

if (user_is_logged_in()) {
    if (user_has_role('ADMIN') || user_has_role('SUPERADMIN') || user_has_role('SCRUTATEUR')) {
        header('Location: ' . app_url('/enterprise/admin/dashboard.php'));
        exit;
    }
    header('Location: ' . app_url('/enterprise/elections.php'));
    exit;
}

header('Location: ' . app_url('/enterprise/login.php'));
exit;
