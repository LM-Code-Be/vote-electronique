<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/ent_bootstrap.php';

user_require_role(['ADMIN', 'SUPERADMIN'], true);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function require_election(PDO $pdo, int $id): array
{
    $st = $pdo->prepare('SELECT id,type,status FROM elections WHERE id=?');
    $st->execute([$id]);
    $e = $st->fetch();
    if (!$e) {
        json_error('Élection introuvable', 404);
    }
    return $e;
}

try {
    if ($method === 'GET') {
        $electionId = (int)($_GET['election_id'] ?? 0);
        if ($electionId <= 0) json_error('election_id manquant', 422);
        require_election($pdo, $electionId);

        $stmt = $pdo->prepare("
            SELECT id, full_name, biography, photo_path, category, display_order, is_validated, is_active, created_at
            FROM candidates
            WHERE election_id = ?
            ORDER BY display_order ASC, full_name ASC
        ");
        $stmt->execute([$electionId]);
        json_success($stmt->fetchAll() ?: []);
    }

    csrf_require();

    // Import CSV
    if ($method === 'POST' && !empty($_FILES['file']['tmp_name'])) {
        $electionId = (int)($_GET['election_id'] ?? 0);
        if ($electionId <= 0) json_error('election_id manquant', 422);
        require_election($pdo, $electionId);

        $handle = fopen((string)$_FILES['file']['tmp_name'], 'rb');
        if ($handle === false) json_error('Impossible de lire le fichier', 500);

        $header = null;
        $imported = 0;
        $skipped = 0;

        $pdo->beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if (!$row) continue;
                if ($header === null) {
                    $lower = array_map(fn($v) => strtolower(trim((string)$v)), $row);
                    if (in_array('full_name', $lower, true) || in_array('name', $lower, true)) {
                        $header = $lower;
                        continue;
                    }
                    $header = ['full_name', 'category', 'biography', 'display_order', 'is_validated', 'is_active'];
                }

                $map = [];
                foreach ($header as $i => $key) $map[$key] = isset($row[$i]) ? trim((string)$row[$i]) : '';
                $name = $map['full_name'] ?: ($map['name'] ?? '');
                $name = trim((string)$name);
                if ($name === '') { $skipped++; continue; }

                $cat = trim((string)($map['category'] ?? ''));
                $bio = (string)($map['biography'] ?? '');
                $order = (int)($map['display_order'] ?? 0);
                $val = (string)($map['is_validated'] ?? '1');
                $act = (string)($map['is_active'] ?? '1');
                $isValidated = in_array(strtolower($val), ['1','true','yes','oui','y'], true) ? 1 : 0;
                $isActive = in_array(strtolower($act), ['1','true','yes','oui','y'], true) ? 1 : 0;

                $stmt = $pdo->prepare("
                    INSERT INTO candidates(election_id, full_name, biography, category, display_order, is_validated, is_active)
                    VALUES(?,?,?,?,?,?,?)
                ");
                $stmt->execute([$electionId, $name, $bio, $cat !== '' ? $cat : null, $order, $isValidated, $isActive]);
                $imported++;
            }
            fclose($handle);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        audit_event($pdo, 'CANDIDATES_IMPORT', 'ELECTION', $electionId, compact('imported','skipped'));
        json_success(['imported' => $imported, 'skipped' => $skipped]);
    }

    $action = (string)($_GET['action'] ?? '');
    if ($method === 'POST' && $action === 'randomize') {
        $electionId = (int)($_GET['election_id'] ?? 0);
        if ($electionId <= 0) json_error('election_id manquant', 422);
        require_election($pdo, $electionId);

        $rows = $pdo->prepare('SELECT id FROM candidates WHERE election_id=?');
        $rows->execute([$electionId]);
        $ids = $rows->fetchAll(PDO::FETCH_COLUMN) ?: [];
        shuffle($ids);
        $upd = $pdo->prepare('UPDATE candidates SET display_order=? WHERE id=?');
        $i = 1;
        foreach ($ids as $cid) {
            $upd->execute([$i++, (int)$cid]);
        }
        audit_event($pdo, 'CANDIDATES_RANDOMIZE', 'ELECTION', $electionId, []);
        json_success(['message' => 'OK']);
    }

    if ($method === 'POST') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);

        $electionId = (int)($data['election_id'] ?? 0);
        if ($electionId <= 0) json_error('election_id manquant', 422);
        require_election($pdo, $electionId);

        $name = trim((string)($data['full_name'] ?? ''));
        if ($name === '') json_error('Nom requis', 422);

        $stmt = $pdo->prepare("
            INSERT INTO candidates(election_id, full_name, biography, photo_path, category, display_order, is_validated, is_active)
            VALUES(?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $electionId,
            $name,
            (string)($data['biography'] ?? ''),
            ($data['photo_path'] ?? null) ?: null,
            ($data['category'] ?? null) ?: null,
            (int)($data['display_order'] ?? 0),
            !empty($data['is_validated']) ? 1 : 0,
            !empty($data['is_active']) ? 1 : 0,
        ]);
        $id = (int)$pdo->lastInsertId();
        audit_event($pdo, 'CANDIDATE_CREATE', 'CANDIDATE', $id, ['election_id' => $electionId]);
        json_success(['message' => 'Créé', 'id' => $id], 201);
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_error('ID manquant', 422);

        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) json_error('JSON invalide', 422);

        $name = trim((string)($data['full_name'] ?? ''));
        if ($name === '') json_error('Nom requis', 422);

        $stmt = $pdo->prepare("
            UPDATE candidates
            SET full_name=?, biography=?, photo_path=?, category=?, display_order=?, is_validated=?, is_active=?
            WHERE id=?
        ");
        $stmt->execute([
            $name,
            (string)($data['biography'] ?? ''),
            ($data['photo_path'] ?? null) ?: null,
            ($data['category'] ?? null) ?: null,
            (int)($data['display_order'] ?? 0),
            !empty($data['is_validated']) ? 1 : 0,
            !empty($data['is_active']) ? 1 : 0,
            $id,
        ]);
        audit_event($pdo, 'CANDIDATE_UPDATE', 'CANDIDATE', $id, []);
        json_success(['message' => 'Mis à jour']);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_error('ID manquant', 422);
        $pdo->prepare('DELETE FROM candidates WHERE id=?')->execute([$id]);
        audit_event($pdo, 'CANDIDATE_DELETE', 'CANDIDATE', $id, []);
        json_success(['message' => 'Supprimé']);
    }

    json_error('Méthode non autorisée', 405);
} catch (PDOException $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}

