<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

static $pdo;
if ($pdo instanceof PDO) {
    return $pdo;
}

$dbHost = env_get('DB_HOST', 'localhost');
$dbName = env_get('DB_NAME', 'vote_electronique');
$dbUser = env_get('DB_USER', 'root');
$dbPass = env_get('DB_PASS', '');
$dbChar = env_get('DB_CHAR', 'utf8mb4');
$dbCollation = strcasecmp($dbChar, 'utf8mb4') === 0 ? 'utf8mb4_unicode_ci' : null;
$dbInitSql = $dbCollation ? "SET NAMES {$dbChar} COLLATE {$dbCollation}" : "SET NAMES {$dbChar}";

$dsn = "mysql:host=$dbHost;dbname=$dbName;charset=$dbChar";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => $dbInitSql,
    ]);
} catch (PDOException $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    throw new RuntimeException(
        $debug ? ('Connexion DB impossible : ' . $e->getMessage()) : 'Connexion DB impossible'
    );
}

return $pdo;
