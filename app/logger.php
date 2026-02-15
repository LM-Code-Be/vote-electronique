<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function request_ip(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    if (!is_string($ip) || $ip === '') {
        return null;
    }
    return substr($ip, 0, 45);
}

function request_user_agent(): ?string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    if (!is_string($ua) || $ua === '') {
        return null;
    }
    return substr($ua, 0, 255);
}

function log_action(PDO $pdo, string $actionType, ?string $email = null, ?string $details = null): void
{
    $adminUserId = admin_current_user_id();
    $ip = request_ip();
    $ua = request_user_agent();

    try {
        $stmt = $pdo->prepare('INSERT INTO logs(action_type,email,admin_user_id,ip,user_agent,details) VALUES(?,?,?,?,?,?)');
        $stmt->execute([$actionType, $email, $adminUserId, $ip, $ua, $details]);
        return;
    } catch (Throwable $e) {
        // Fall back to legacy schema
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO logs(action_type,email,details) VALUES(?,?,?)');
        $stmt->execute([$actionType, $email, $details]);
    } catch (Throwable $e) {
        // Best-effort logging: never break the main flow.
    }
}

