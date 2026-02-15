<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../app/csrf.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            $sql = "
                SELECT
                    c.id,
                    c.full_name,
                    c.biography,
                    c.photo_path,
                    c.created_at,
                    COUNT(v.id) AS vote_count
                FROM candidates c
                LEFT JOIN votes v ON v.candidate_id = c.id
                GROUP BY c.id
                ORDER BY c.full_name
            ";
            json_success($pdo->query($sql)->fetchAll());

        case 'POST':
            admin_require_login(true);
            csrf_require();
            $data = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($data)) {
                json_error('JSON invalide', 422);
            }
            $fullName = trim((string)($data['full_name'] ?? ''));
            if ($fullName === '') {
                json_error('Nom requis', 422);
            }

            $stmt = $pdo->prepare('INSERT INTO candidates(full_name, biography, photo_path) VALUES(?,?,?)');
            $stmt->execute([
                $fullName,
                (string)($data['biography'] ?? ''),
                $data['photo_path'] !== '' ? ($data['photo_path'] ?? null) : null,
            ]);

            log_action($pdo, 'candidate_create', null, $fullName);
            json_success(['message' => 'Candidat ajouté', 'id' => (int)$pdo->lastInsertId()], 201);

        case 'PUT':
            admin_require_login(true);
            csrf_require();
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                json_error('ID manquant', 422);
            }
            $data = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($data)) {
                json_error('JSON invalide', 422);
            }

            $fullName = trim((string)($data['full_name'] ?? ''));
            if ($fullName === '') {
                json_error('Nom requis', 422);
            }

            $stmt = $pdo->prepare('UPDATE candidates SET full_name=?, biography=?, photo_path=? WHERE id=?');
            $stmt->execute([
                $fullName,
                (string)($data['biography'] ?? ''),
                $data['photo_path'] !== '' ? ($data['photo_path'] ?? null) : null,
                $id,
            ]);

            log_action($pdo, 'candidate_update', null, (string)$id);
            json_success(['message' => 'Candidat mis à jour']);

        case 'DELETE':
            admin_require_login(true);
            csrf_require();
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                json_error('ID manquant', 422);
            }

            $stmt = $pdo->prepare('DELETE FROM candidates WHERE id=?');
            $stmt->execute([$id]);

            log_action($pdo, 'candidate_delete', null, (string)$id);
            json_success(['message' => 'Candidat supprimé']);

        default:
            json_error('Méthode non autorisée', 405);
    }
} catch (Throwable $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
