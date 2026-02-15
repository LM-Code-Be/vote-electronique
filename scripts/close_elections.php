<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/audit.php';

function out(string $msg): void { fwrite(STDOUT, $msg . PHP_EOL); }

/** @var PDO $pdo */
$pdo = require __DIR__ . '/../app/db.php';

try {
    $rows = $pdo->query("SELECT id, title, end_at, timezone, status FROM elections WHERE status='PUBLISHED'")->fetchAll() ?: [];
} catch (Throwable $e) {
    out('Erreur: schéma enterprise absent. Lance: php scripts/migrate.php up');
    exit(1);
}

$closed = 0;
$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));

foreach ($rows as $e) {
    $eid = (int)$e['id'];
    $tzName = (string)($e['timezone'] ?? 'UTC');
    try {
        $tz = new DateTimeZone($tzName);
    } catch (Throwable $ex) {
        $tz = new DateTimeZone('UTC');
    }

    // end_at is stored as local DATETIME for election timezone
    $nowLocal = $nowUtc->setTimezone($tz);
    try {
        $end = new DateTimeImmutable((string)$e['end_at'], $tz);
    } catch (Throwable $ex) {
        continue;
    }

    if ($nowLocal <= $end) continue;

    $pdo->prepare("UPDATE elections SET status='CLOSED', closed_at=NOW(), updated_at=NOW() WHERE id=? AND status='PUBLISHED'")
        ->execute([$eid]);
    $changed = (int)$pdo->query('SELECT ROW_COUNT()')->fetchColumn();
    if ($changed > 0) {
        $closed++;
        audit_event($pdo, 'ELECTION_AUTO_CLOSE', 'ELECTION', $eid, ['title' => (string)$e['title']]);
        out("Clôturé: #$eid " . (string)$e['title']);
    }
}

out("OK: elections closed=$closed");
exit(0);

