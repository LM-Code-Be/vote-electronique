<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/ent_bootstrap.php';

user_require_role(['ADMIN', 'SUPERADMIN'], true);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT id,name,type,created_at FROM `groups` ORDER BY type,name')->fetchAll() ?: [];
        json_success($rows);
    }

    csrf_require();

    if ($method === 'POST') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);
        $name = trim((string)($data['name'] ?? ''));
        $type = trim((string)($data['type'] ?? 'DEPT'));
        if ($name === '' || $type === '') json_error('Champs requis', 422);

        $stmt = $pdo->prepare('INSERT INTO `groups`(name,type) VALUES(?,?)');
        $stmt->execute([$name, $type]);
        $id = (int)$pdo->lastInsertId();
        audit_event($pdo, 'GROUP_CREATE', 'GROUP', $id, ['name' => $name, 'type' => $type]);
        json_success(['message' => 'Créé', 'id' => $id], 201);
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_error('ID manquant', 422);
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);
        $name = trim((string)($data['name'] ?? ''));
        $type = trim((string)($data['type'] ?? 'DEPT'));
        if ($name === '' || $type === '') json_error('Champs requis', 422);

        $stmt = $pdo->prepare('UPDATE `groups` SET name=?, type=? WHERE id=?');
        $stmt->execute([$name, $type, $id]);
        audit_event($pdo, 'GROUP_UPDATE', 'GROUP', $id, ['name' => $name, 'type' => $type]);
        json_success(['message' => 'Mis à jour']);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_error('ID manquant', 422);
        $pdo->prepare('DELETE FROM `groups` WHERE id=?')->execute([$id]);
        audit_event($pdo, 'GROUP_DELETE', 'GROUP', $id, []);
        json_success(['message' => 'Supprimé']);
    }

    json_error('Méthode non autorisée', 405);
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) === 1062) {
        json_error('Groupe déjà existant', 409);
    }
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
} catch (Throwable $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
