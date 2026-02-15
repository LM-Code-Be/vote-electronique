<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function admin_is_logged_in(): bool
{
    return !empty($_SESSION['admin_user_id']) || !empty($_SESSION['admin_env_logged_in']);
}

function admin_current_user_id(): ?int
{
    $id = $_SESSION['admin_user_id'] ?? null;
    if ($id === null) {
        return null;
    }
    $id = (int)$id;
    return $id > 0 ? $id : null;
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

// Emergency / legacy login (via .env)
function admin_password_configured(): bool
{
    return (env_get('ADMIN_PASSWORD_HASH') !== null) || (env_get('ADMIN_PASSWORD') !== null);
}

function admin_verify_password(string $password): bool
{
    $hash = env_get('ADMIN_PASSWORD_HASH');
    if ($hash !== null && $hash !== '') {
        return password_verify($password, $hash);
    }

    $plain = env_get('ADMIN_PASSWORD');
    if ($plain === null) {
        return false;
    }

    return hash_equals($plain, $password);
}

function admin_login_env(): void
{
    session_regenerate_id(true);
    $_SESSION['admin_env_logged_in'] = true;
    $_SESSION['admin_logged_in_at'] = time();
    $_SESSION['admin_role'] = 'superadmin';
}

// DB-backed admin users
function admin_login_user(array $user): void
{
    $id = (int)($user['id'] ?? 0);
    if ($id <= 0) {
        throw new InvalidArgumentException('Utilisateur admin invalide');
    }

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = $id;
    $_SESSION['admin_username'] = (string)($user['username'] ?? '');
    $_SESSION['admin_role'] = (string)($user['role'] ?? 'admin');
    $_SESSION['admin_logged_in_at'] = time();
}

function admin_find_user(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare('SELECT id, username, password_hash, role, is_active FROM admin_users WHERE username=? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function admin_authenticate(PDO $pdo, string $username, string $password): ?array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return null;
    }

    $user = admin_find_user($pdo, $username);
    if (!$user) {
        return null;
    }
    if (empty($user['is_active'])) {
        return null;
    }
    if (!password_verify($password, (string)$user['password_hash'])) {
        return null;
    }

    return $user;
}

function admin_require_login(bool $asJson = false): void
{
    if (admin_is_logged_in()) {
        return;
    }

    if ($asJson) {
        require_once __DIR__ . '/response.php';
        json_error('Non authentifié', 401);
    }

    header('Location: ' . app_url('/admin/login.php'));
    exit;
}

function admin_current_role(): string
{
    $role = $_SESSION['admin_role'] ?? 'admin';
    return is_string($role) && $role !== '' ? $role : 'admin';
}

function admin_is_superadmin(): bool
{
    return admin_current_role() === 'superadmin';
}

function admin_require_superadmin(bool $asJson = false): void
{
    admin_require_login($asJson);
    if (admin_is_superadmin()) {
        return;
    }

    if ($asJson) {
        require_once __DIR__ . '/response.php';
        json_error('Accès refusé', 403);
    }
    http_response_code(403);
    echo 'Accès refusé';
    exit;
}
