<?php
declare(strict_types=1);

function app_is_maintenance(): bool
{
    try {
        return env_get_bool('MAINTENANCE', false);
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_active(PDO $pdo, int $limit = 3): array
{
    try {
        $stmt = $pdo->prepare("
            SELECT title, body, level
            FROM notifications
            WHERE is_active=1
              AND (starts_at IS NULL OR starts_at <= NOW())
              AND (ends_at IS NULL OR ends_at >= NOW())
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

