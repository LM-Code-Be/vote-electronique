<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/logger.php';

function user_current_id(): ?int
{
    $id = $_SESSION['user_id'] ?? null;
    if ($id === null) return null;
    $id = (int)$id;
    return $id > 0 ? $id : null;
}

function user_current_username(): ?string
{
    $u = $_SESSION['user_username'] ?? null;
    if (!is_string($u) || $u === '') return null;
    return $u;
}

function user_is_logged_in(): bool
{
    return user_current_id() !== null;
}

function user_roles(): array
{
    $roles = $_SESSION['user_roles'] ?? [];
    if (!is_array($roles)) return [];
    return array_values(array_unique(array_map('strval', $roles)));
}

function user_has_role(string $code): bool
{
    return in_array(strtoupper($code), array_map('strtoupper', user_roles()), true);
}

function user_require_login(bool $asJson = false): void
{
    if (user_is_logged_in()) return;
    if ($asJson) json_error('Non authentifié', 401);
    header('Location: ' . app_url('/enterprise/login.php'));
    exit;
}

function user_require_role(array $codes, bool $asJson = false): void
{
    user_require_login($asJson);
    foreach ($codes as $code) {
        if (user_has_role($code)) return;
    }
    if ($asJson) json_error('Accès refusé', 403);
    http_response_code(403);
    echo 'Accès refusé';
    exit;
}

function user_session_idle_minutes(): int
{
    return (int)(env_get('SESSION_IDLE_MINUTES', '30') ?? 30);
}

function user_session_absolute_hours(): int
{
    return (int)(env_get('SESSION_ABSOLUTE_HOURS', '12') ?? 12);
}

function user_rate_limit_window_seconds(): int
{
    return (int)(env_get('LOGIN_RATE_WINDOW_SECONDS', '900') ?? 900); // 15min
}

function user_rate_limit_max_failures(): int
{
    return (int)(env_get('LOGIN_RATE_MAX_FAILURES', '10') ?? 10);
}

function user_login_allowed(PDO $pdo, string $usernameOrEmail, ?string $ip): bool
{
    $window = user_rate_limit_window_seconds();
    $max = user_rate_limit_max_failures();
    $since = (new DateTimeImmutable('now'))->modify("-{$window} seconds")->format('Y-m-d H:i:s');

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM login_attempts
        WHERE success=0
          AND created_at >= ?
          AND (
            (ip IS NOT NULL AND ip = ?)
            OR (username_or_email IS NOT NULL AND username_or_email = ?)
          )
    ");
    $stmt->execute([$since, $ip, mb_strtolower($usernameOrEmail)]);
    return ((int)$stmt->fetchColumn()) < $max;
}

function user_load_by_login(PDO $pdo, string $usernameOrEmail): ?array
{
    $u = trim($usernameOrEmail);
    if ($u === '') return null;

    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE username = ?
           OR email = ?
        LIMIT 1
    ");
    $stmt->execute([$u, mb_strtolower($u)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function user_load_roles(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("
        SELECT r.code
        FROM user_roles ur
        JOIN roles r ON r.id = ur.role_id
        WHERE ur.user_id = ?
        ORDER BY r.code
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    return array_values(array_unique(array_map('strval', $rows)));
}

function user_login(PDO $pdo, array $user, array $roles): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_roles'] = $roles;
    $_SESSION['user_username'] = (string)($user['username'] ?? '');
    $_SESSION['user_login_at'] = time();
    $_SESSION['user_last_activity'] = time();

    // Track session in DB for global logout / timeout.
    $sid = session_id();
    $now = new DateTimeImmutable('now');
    $expires = $now->modify('+' . user_session_absolute_hours() . ' hours')->format('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_sessions(user_id, session_id, expires_at, ip, user_agent)
            VALUES(?,?,?,?,?)
        ");
        $stmt->execute([(int)$user['id'], $sid, $expires, $ip, is_string($ua) ? substr($ua, 0, 255) : null]);
    } catch (Throwable $e) {
        // best-effort
    }

    try {
        $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([(int)$user['id']]);
    } catch (Throwable $e) {
        // ignore
    }
}

function user_logout(PDO $pdo): void
{
    $sid = session_id();
    try {
        $pdo->prepare('UPDATE user_sessions SET revoked_at=NOW() WHERE session_id=? AND revoked_at IS NULL')->execute([$sid]);
    } catch (Throwable $e) {
        // ignore
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function user_logout_all(PDO $pdo, int $userId): void
{
    $pdo->prepare('UPDATE user_sessions SET revoked_at=NOW() WHERE user_id=? AND revoked_at IS NULL')->execute([$userId]);
}

function user_enforce_session(PDO $pdo, bool $asJson = false): void
{
    if (!user_is_logged_in()) return;

    $userId = user_current_id();
    if ($userId === null) return;

    $sid = session_id();
    $row = null;
    try {
        $stmt = $pdo->prepare('SELECT revoked_at, expires_at, last_seen_at FROM user_sessions WHERE session_id=? LIMIT 1');
        $stmt->execute([$sid]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        $row = null;
    }

    $now = new DateTimeImmutable('now');
    $idleLimit = $now->modify('-' . user_session_idle_minutes() . ' minutes');

    if ($row) {
        if (!empty($row['revoked_at'])) {
            if ($asJson) json_error('Session révoquée', 401);
            header('Location: ' . app_url('/enterprise/login.php'));
            exit;
        }

        if (!empty($row['expires_at']) && $now > new DateTimeImmutable((string)$row['expires_at'])) {
            user_logout($pdo);
            if ($asJson) json_error('Session expirée', 401);
            header('Location: ' . app_url('/enterprise/login.php'));
            exit;
        }

        if (!empty($row['last_seen_at']) && new DateTimeImmutable((string)$row['last_seen_at']) < $idleLimit) {
            user_logout($pdo);
            if ($asJson) json_error('Inactivité', 401);
            header('Location: ' . app_url('/enterprise/login.php'));
            exit;
        }

        // Update last_seen_at (best-effort)
        try {
            $pdo->prepare('UPDATE user_sessions SET last_seen_at=NOW() WHERE session_id=?')->execute([$sid]);
        } catch (Throwable $e) {
            // ignore
        }
    }

    $_SESSION['user_last_activity'] = time();
}
