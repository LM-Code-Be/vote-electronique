<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/ent_bootstrap.php';

user_require_role(['ADMIN', 'SUPERADMIN'], true);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function normalize_dt(?string $v): ?string
{
    if ($v === null) return null;
    $v = trim($v);
    if ($v === '') return null;
    return str_replace('T', ' ', $v);
}

try {
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT id,title,level,is_active,starts_at,ends_at,created_at FROM notifications ORDER BY created_at DESC')->fetchAll() ?: [];
        json_success($rows);
    }

    csrf_require();

    if ($method === 'POST') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);
        $title = trim((string)($data['title'] ?? ''));
        $body = (string)($data['body'] ?? '');
        $level = strtoupper(trim((string)($data['level'] ?? 'INFO')));
        $isActive = !empty($data['is_active']) ? 1 : 0;
        $starts = normalize_dt($data['starts_at'] ?? null);
        $ends = normalize_dt($data['ends_at'] ?? null);
        if ($title === '') json_error('Titre requis', 422);
        if (!in_array($level, ['INFO','SUCCESS','WARNING','ERROR'], true)) $level = 'INFO';

        $stmt = $pdo->prepare('INSERT INTO notifications(title,body,level,is_active,starts_at,ends_at,created_by) VALUES(?,?,?,?,?,?,?)');
        $stmt->execute([$title, $body, $level, $isActive, $starts, $ends, user_current_id()]);
        $id = (int)$pdo->lastInsertId();
        audit_event($pdo, 'NOTIF_CREATE', 'NOTIFICATION', $id, ['title' => $title]);
        json_success(['message' => 'Créée', 'id' => $id], 201);
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_error('ID manquant', 422);
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);
        $title = trim((string)($data['title'] ?? ''));
        $body = (string)($data['body'] ?? '');
        $level = strtoupper(trim((string)($data['level'] ?? 'INFO')));
        $isActive = !empty($data['is_active']) ? 1 : 0;
        $starts = normalize_dt($data['starts_at'] ?? null);
        $ends = normalize_dt($data['ends_at'] ?? null);
        if ($title === '') json_error('Titre requis', 422);
        if (!in_array($level, ['INFO','SUCCESS','WARNING','ERROR'], true)) $level = 'INFO';

        $stmt = $pdo->prepare('UPDATE notifications SET title=?, body=?, level=?, is_active=?, starts_at=?, ends_at=? WHERE id=?');
        $stmt->execute([$title, $body, $level, $isActive, $starts, $ends, $id]);
        audit_event($pdo, 'NOTIF_UPDATE', 'NOTIFICATION', $id, ['title' => $title]);
        json_success(['message' => 'Mis à jour']);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_error('ID manquant', 422);
        $pdo->prepare('DELETE FROM notifications WHERE id=?')->execute([$id]);
        audit_event($pdo, 'NOTIF_DELETE', 'NOTIFICATION', $id, []);
        json_success(['message' => 'Supprimée']);
    }

    json_error('Méthode non autorisée', 405);
} catch (Throwable $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}

