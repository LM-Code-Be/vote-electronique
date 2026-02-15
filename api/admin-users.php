<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/bootstrap.php';

require_once __DIR__ . '/../app/csrf.php';

// Only superadmin can manage admin accounts.
admin_require_superadmin(true);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $sql = "
            SELECT
                id,
                username,
                role,
                is_active,
                created_at,
                last_login_at
            FROM admin_users
            ORDER BY role DESC, username ASC
        ";
        json_success($pdo->query($sql)->fetchAll());
    }

    if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
        csrf_require();
    }

    if ($method === 'POST') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) {
            json_error('JSON invalide', 422);
        }

        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $role = trim((string)($data['role'] ?? 'admin'));
        $isActive = !empty($data['is_active']) ? 1 : 0;

        if ($username === '' || strlen($username) > 50) {
            json_error('Username invalide', 422);
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            json_error('Username invalide (3-50, a-z0-9._-)', 422);
        }
        if (strlen($password) < 8) {
            json_error('Mot de passe trop court (min 8)', 422);
        }
        if (!in_array($role, ['admin', 'superadmin'], true)) {
            json_error('Rôle invalide', 422);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($hash === false) {
            json_error('Erreur de hash', 500);
        }

        $stmt = $pdo->prepare('INSERT INTO admin_users(username,password_hash,role,is_active) VALUES(?,?,?,?)');
        $stmt->execute([$username, $hash, $role, $isActive]);

        log_action($pdo, 'admin_user_create', null, $username);
        json_success(['message' => 'Admin créé'], 201);
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_error('ID manquant', 422);
        }

        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) {
            json_error('JSON invalide', 422);
        }

        $username = trim((string)($data['username'] ?? ''));
        $role = trim((string)($data['role'] ?? 'admin'));
        $isActive = array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : null;
        $password = isset($data['password']) ? (string)$data['password'] : null;

        if ($username === '' || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            json_error('Username invalide (3-50, a-z0-9._-)', 422);
        }
        if (!in_array($role, ['admin', 'superadmin'], true)) {
            json_error('Rôle invalide', 422);
        }
        if ($password !== null && $password !== '' && strlen($password) < 8) {
            json_error('Mot de passe trop court (min 8)', 422);
        }

        $currentId = admin_current_user_id();
        if ($currentId !== null && $id === $currentId) {
            if ($isActive === 0) {
                json_error('Impossible de désactiver ton propre compte', 409);
            }
            if ($role !== 'superadmin') {
                json_error('Impossible de rétrograder ton propre compte', 409);
            }
        }

        $fields = ['username' => $username, 'role' => $role];
        if ($isActive !== null) {
            $fields['is_active'] = $isActive;
        }
        if ($password !== null && $password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if ($hash === false) {
                json_error('Erreur de hash', 500);
            }
            $fields['password_hash'] = $hash;
        }

        $set = [];
        $params = [];
        foreach ($fields as $k => $v) {
            $set[] = "$k=?";
            $params[] = $v;
        }
        $params[] = $id;

        $stmt = $pdo->prepare('UPDATE admin_users SET ' . implode(',', $set) . ' WHERE id=?');
        $stmt->execute($params);

        log_action($pdo, 'admin_user_update', null, (string)$id);
        json_success(['message' => 'Admin mis à jour']);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_error('ID manquant', 422);
        }

        $currentId = admin_current_user_id();
        if ($currentId !== null && $id === $currentId) {
            json_error('Impossible de supprimer ton propre compte', 409);
        }

        $stmt = $pdo->prepare('DELETE FROM admin_users WHERE id=?');
        $stmt->execute([$id]);

        log_action($pdo, 'admin_user_delete', null, (string)$id);
        json_success(['message' => 'Admin supprimé']);
    }

    json_error('Méthode non autorisée', 405);
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) === 1062) {
        json_error('Username déjà existant', 409);
    }
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
} catch (Throwable $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
