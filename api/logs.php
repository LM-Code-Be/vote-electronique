<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    admin_require_login(true);

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT id, action_type, email, details, created_at FROM logs ORDER BY created_at DESC LIMIT 500');
        json_success($stmt->fetchAll());
    }

    json_error('Méthode non autorisée', 405);
} catch (Throwable $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}

