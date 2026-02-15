<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

/** @var PDO $pdo */
$pdo = require __DIR__ . '/../app/db.php';

require_once __DIR__ . '/../app/user_auth.php';
require_once __DIR__ . '/../app/csrf.php';

user_enforce_session($pdo, false);

