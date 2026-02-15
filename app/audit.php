<?php
declare(strict_types=1);

require_once __DIR__ . '/user_auth.php';

function audit_event(PDO $pdo, string $action, ?string $entityType = null, ?int $entityId = null, array $meta = []): void
{
    $actor = user_current_id();
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $ua = is_string($ua) ? substr($ua, 0, 255) : null;

    try {
        $json = $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $stmt = $pdo->prepare('INSERT INTO audit_logs(actor_user_id,action,entity_type,entity_id,metadata_json,ip,user_agent) VALUES(?,?,?,?,?,?,?)');
        $stmt->execute([$actor, $action, $entityType, $entityId, $json, $ip, $ua]);
    } catch (Throwable $e) {
        // best-effort
    }
}

