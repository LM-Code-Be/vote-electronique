<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/ent_bootstrap.php';

user_require_role(['ADMIN', 'SUPERADMIN'], true);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function normalize_dt_local(?string $v): ?string
{
    if ($v === null) return null;
    $v = trim($v);
    if ($v === '') return null;
    return str_replace('T', ' ', $v);
}

try {
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT * FROM elections ORDER BY created_at DESC')->fetchAll() ?: [];
        $grp = $pdo->query('SELECT election_id, group_id FROM election_groups')->fetchAll() ?: [];
        $by = [];
        foreach ($grp as $g) {
            $eid = (int)$g['election_id'];
            $by[$eid] ??= [];
            $by[$eid][] = (int)$g['group_id'];
        }
        foreach ($rows as &$r) {
            $r['group_ids'] = $by[(int)$r['id']] ?? [];
        }
        unset($r);
        json_success($rows);
    }

    csrf_require();

    $action = (string)($_GET['action'] ?? '');
    if ($method === 'POST' && $action === '') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);

        $title = trim((string)($data['title'] ?? ''));
        $description = (string)($data['description'] ?? '');
        $organizer = trim((string)($data['organizer'] ?? ''));
        $type = strtoupper(trim((string)($data['type'] ?? 'SINGLE')));
        $timezone = trim((string)($data['timezone'] ?? 'Europe/Paris'));
        $audienceMode = strtoupper(trim((string)($data['audience_mode'] ?? 'INTERNAL')));
        $resultsVisibility = strtoupper(trim((string)($data['results_visibility'] ?? 'AFTER_CLOSE')));
        $start = normalize_dt_local($data['start_at'] ?? null) ?? '';
        $end = normalize_dt_local($data['end_at'] ?? null) ?? '';
        $isAnon = !empty($data['is_anonymous']) ? 1 : 0;
        $isMandatory = !empty($data['is_mandatory']) ? 1 : 0;
        $allowChange = !empty($data['allow_vote_change']) ? 1 : 0;
        $maxChoices = $data['max_choices'] ?? null;
        $maxChoices = ($maxChoices === '' || $maxChoices === null) ? null : max(1, (int)$maxChoices);
        $displayOrderMode = !empty($data['display_order_mode']) ? (string)$data['display_order_mode'] : 'MANUAL';
        $groupIds = $data['group_ids'] ?? [];

        if ($title === '' || $start === '' || $end === '') json_error('Champs requis', 422);
        if (!in_array($type, ['SINGLE','MULTI','YESNO','RANKED'], true)) json_error('Type invalide', 422);
        if (!in_array($audienceMode, ['INTERNAL', 'HYBRID', 'EXTERNAL'], true)) json_error('Mode audience invalide', 422);
        if (!in_array($resultsVisibility, ['AFTER_CLOSE'], true)) $resultsVisibility = 'AFTER_CLOSE';
        if (!in_array($displayOrderMode, ['MANUAL','RANDOM'], true)) $displayOrderMode = 'MANUAL';
        if ($isAnon && $allowChange) $allowChange = 0;
        if ($type !== 'MULTI') $maxChoices = null;
        if (strtotime($start) === false || strtotime($end) === false || strtotime($start) >= strtotime($end)) {
            json_error('Dates invalides', 422);
        }

        $createdBy = user_current_id();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO elections(title,description,organizer,type,is_anonymous,is_mandatory,max_choices,allow_vote_change,start_at,end_at,timezone,audience_mode,results_visibility,status,display_order_mode,created_by)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?, 'DRAFT', ?, ?)
            ");
            $stmt->execute([
                $title,
                $description,
                $organizer !== '' ? $organizer : null,
                $type,
                $isAnon,
                $isMandatory,
                $maxChoices,
                $allowChange,
                $start,
                $end,
                $timezone,
                $audienceMode,
                $resultsVisibility,
                $displayOrderMode,
                $createdBy,
            ]);
            $eid = (int)$pdo->lastInsertId();

            if (is_array($groupIds) && $groupIds) {
                $ins = $pdo->prepare('INSERT IGNORE INTO election_groups(election_id,group_id) VALUES(?,?)');
                foreach ($groupIds as $gid) {
                    $gid = (int)$gid;
                    if ($gid > 0) $ins->execute([$eid, $gid]);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        audit_event($pdo, 'ELECTION_CREATE', 'ELECTION', $eid, ['title' => $title]);
        json_success(['message' => 'Créée', 'id' => $eid], 201);
    }

    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) json_error('ID manquant', 422);

    if ($method === 'POST' && $action !== '') {
        if ($action === 'publish') {
            $pdo->prepare("UPDATE elections SET status='PUBLISHED', published_at=NOW(), updated_at=NOW() WHERE id=?")->execute([$id]);
            audit_event($pdo, 'ELECTION_PUBLISH', 'ELECTION', $id, []);
            json_success(['message' => 'Publiée']);
        }
        if ($action === 'unpublish') {
            $pdo->prepare("UPDATE elections SET status='DRAFT', updated_at=NOW() WHERE id=?")->execute([$id]);
            audit_event($pdo, 'ELECTION_UNPUBLISH', 'ELECTION', $id, []);
            json_success(['message' => 'Dépubliée']);
        }
        if ($action === 'close') {
            $pdo->prepare("UPDATE elections SET status='CLOSED', closed_at=NOW(), updated_at=NOW() WHERE id=?")->execute([$id]);
            audit_event($pdo, 'ELECTION_CLOSE', 'ELECTION', $id, []);
            json_success(['message' => 'Clôturée']);
        }
        if ($action === 'archive') {
            $pdo->prepare("UPDATE elections SET status='ARCHIVED', archived_at=NOW(), updated_at=NOW() WHERE id=?")->execute([$id]);
            audit_event($pdo, 'ELECTION_ARCHIVE', 'ELECTION', $id, []);
            json_success(['message' => 'Archivée']);
        }
        if ($action === 'duplicate') {
            // Duplicate election row (as draft) + groups
            $row = $pdo->prepare('SELECT * FROM elections WHERE id=?');
            $row->execute([$id]);
            $e = $row->fetch();
            if (!$e) json_error('Introuvable', 404);

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO elections(title,description,organizer,type,is_anonymous,is_mandatory,max_choices,allow_vote_change,start_at,end_at,timezone,audience_mode,results_visibility,status,display_order_mode,created_by)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?, 'DRAFT', ?, ?)
                ");
                $stmt->execute([
                    ((string)$e['title']) . ' (copie)',
                    (string)($e['description'] ?? ''),
                    $e['organizer'],
                    $e['type'],
                    (int)$e['is_anonymous'],
                    (int)$e['is_mandatory'],
                    $e['max_choices'],
                    (int)$e['allow_vote_change'],
                    (string)$e['start_at'],
                    (string)$e['end_at'],
                    (string)$e['timezone'],
                    (string)($e['audience_mode'] ?? 'INTERNAL'),
                    (string)($e['results_visibility'] ?? 'AFTER_CLOSE'),
                    (string)$e['display_order_mode'],
                    user_current_id(),
                ]);
                $newId = (int)$pdo->lastInsertId();
                $g = $pdo->prepare('INSERT IGNORE INTO election_groups(election_id,group_id) SELECT ?, group_id FROM election_groups WHERE election_id=?');
                $g->execute([$newId, $id]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            audit_event($pdo, 'ELECTION_DUPLICATE', 'ELECTION', $newId, ['from' => $id]);
            json_success(['message' => 'Dupliquée', 'id' => $newId], 201);
        }

        json_error('Action inconnue', 422);
    }

    if ($method === 'PUT') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);

        $st = $pdo->prepare('SELECT * FROM elections WHERE id=? LIMIT 1');
        $st->execute([$id]);
        $current = $st->fetch();
        if (!$current) json_error('Élection introuvable', 404);
        $currentStatus = (string)($current['status'] ?? 'DRAFT');
        $st = $pdo->prepare('SELECT group_id FROM election_groups WHERE election_id=? ORDER BY group_id');
        $st->execute([$id]);
        $currentGroups = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $title = trim((string)($data['title'] ?? ''));
        $description = (string)($data['description'] ?? '');
        $organizer = trim((string)($data['organizer'] ?? ''));
        $type = strtoupper(trim((string)($data['type'] ?? 'SINGLE')));
        $timezone = trim((string)($data['timezone'] ?? 'Europe/Paris'));
        $audienceMode = strtoupper(trim((string)($data['audience_mode'] ?? 'INTERNAL')));
        $resultsVisibility = strtoupper(trim((string)($data['results_visibility'] ?? 'AFTER_CLOSE')));
        $start = normalize_dt_local($data['start_at'] ?? null) ?? '';
        $end = normalize_dt_local($data['end_at'] ?? null) ?? '';
        $isAnon = !empty($data['is_anonymous']) ? 1 : 0;
        $isMandatory = !empty($data['is_mandatory']) ? 1 : 0;
        $allowChange = !empty($data['allow_vote_change']) ? 1 : 0;
        $maxChoices = $data['max_choices'] ?? null;
        $maxChoices = ($maxChoices === '' || $maxChoices === null) ? null : max(1, (int)$maxChoices);
        $displayOrderMode = !empty($data['display_order_mode']) ? (string)$data['display_order_mode'] : 'MANUAL';
        $groupIds = $data['group_ids'] ?? [];

        // Lock sensitive parameters after publication
        $curMaxChoices = $current['max_choices'] === null ? null : (int)$current['max_choices'];
        $groupIdsNorm = array_values(array_unique(array_map('intval', is_array($groupIds) ? $groupIds : [])));
        sort($groupIdsNorm);
        $cg = $currentGroups;
        sort($cg);

        if ($currentStatus !== 'DRAFT') {
            $lockedDiff =
                $type !== (string)$current['type'] ||
                $timezone !== (string)$current['timezone'] ||
                $start !== (string)$current['start_at'] ||
                $isAnon !== (int)$current['is_anonymous'] ||
                $isMandatory !== (int)$current['is_mandatory'] ||
                ($curMaxChoices !== ($maxChoices === null ? null : (int)$maxChoices)) ||
                $allowChange !== (int)$current['allow_vote_change'] ||
                $displayOrderMode !== (string)$current['display_order_mode'] ||
                $audienceMode !== (string)($current['audience_mode'] ?? 'INTERNAL') ||
                $resultsVisibility !== (string)($current['results_visibility'] ?? 'AFTER_CLOSE') ||
                $cg !== $groupIdsNorm;

            if ($lockedDiff) {
                json_error('Paramètres verrouillés après publication. Duplique le scrutin si tu dois modifier ses règles.', 409);
            }

            if ($currentStatus !== 'PUBLISHED' && $end !== (string)$current['end_at']) {
                json_error('Ce scrutin n’est plus modifiable (clôturé/archivé).', 409);
            }
        }

        if ($title === '' || $start === '' || $end === '') json_error('Champs requis', 422);
        if (!in_array($type, ['SINGLE','MULTI','YESNO','RANKED'], true)) json_error('Type invalide', 422);
        if (!in_array($audienceMode, ['INTERNAL', 'HYBRID', 'EXTERNAL'], true)) json_error('Mode audience invalide', 422);
        if (!in_array($resultsVisibility, ['AFTER_CLOSE'], true)) $resultsVisibility = 'AFTER_CLOSE';
        if (!in_array($displayOrderMode, ['MANUAL','RANDOM'], true)) $displayOrderMode = 'MANUAL';
        if ($isAnon && $allowChange) $allowChange = 0;
        if ($type !== 'MULTI') $maxChoices = null;
        if (strtotime($start) === false || strtotime($end) === false || strtotime($start) >= strtotime($end)) {
            json_error('Dates invalides', 422);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                UPDATE elections
                SET title=?, description=?, organizer=?, type=?, is_anonymous=?, is_mandatory=?, max_choices=?, allow_vote_change=?, start_at=?, end_at=?, timezone=?, audience_mode=?, results_visibility=?, display_order_mode=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([
                $title,
                $description,
                $organizer !== '' ? $organizer : null,
                $type,
                $isAnon,
                $isMandatory,
                $maxChoices,
                $allowChange,
                $start,
                $end,
                $timezone,
                $audienceMode,
                $resultsVisibility,
                $displayOrderMode,
                $id,
            ]);

            $pdo->prepare('DELETE FROM election_groups WHERE election_id=?')->execute([$id]);
            if (is_array($groupIds) && $groupIds) {
                $ins = $pdo->prepare('INSERT IGNORE INTO election_groups(election_id,group_id) VALUES(?,?)');
                foreach ($groupIds as $gid) {
                    $gid = (int)$gid;
                    if ($gid > 0) $ins->execute([$id, $gid]);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        audit_event($pdo, 'ELECTION_UPDATE', 'ELECTION', $id, ['title' => $title]);
        json_success(['message' => 'Mis à jour']);
    }

    if ($method === 'DELETE') {
        // soft-delete: archive
        $pdo->prepare("UPDATE elections SET status='ARCHIVED', archived_at=NOW(), updated_at=NOW() WHERE id=?")->execute([$id]);
        audit_event($pdo, 'ELECTION_DELETE', 'ELECTION', $id, []);
        json_success(['message' => 'Archivée']);
    }

    json_error('Méthode non autorisée', 405);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
