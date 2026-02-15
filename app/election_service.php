<?php
declare(strict_types=1);

require_once __DIR__ . '/user_auth.php';
require_once __DIR__ . '/logger.php';
require_once __DIR__ . '/audit.php';

function election_get(PDO $pdo, int $electionId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM elections WHERE id=? LIMIT 1');
    $stmt->execute([$electionId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function election_is_open(array $election): bool
{
    if (($election['status'] ?? '') !== 'PUBLISHED') return false;
    try {
        $tz = new DateTimeZone((string)($election['timezone'] ?? 'UTC'));
    } catch (Throwable $e) {
        $tz = new DateTimeZone('UTC');
    }
    $now = new DateTimeImmutable('now', $tz);
    $start = new DateTimeImmutable((string)$election['start_at'], $tz);
    $end = new DateTimeImmutable((string)$election['end_at'], $tz);
    return $now >= $start && $now <= $end;
}

function election_is_user_eligible(PDO $pdo, int $electionId, int $userId): bool
{
    // must be active
    $stmt = $pdo->prepare('SELECT status, user_type FROM users WHERE id=? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $status = (string)($user['status'] ?? '');
    if ($status !== 'ACTIVE') return false;

    $userType = strtoupper((string)($user['user_type'] ?? 'INTERNAL'));
    if (!in_array($userType, ['INTERNAL', 'EXTERNAL'], true)) {
        $userType = 'INTERNAL';
    }

    $stmt = $pdo->prepare('SELECT audience_mode FROM elections WHERE id=? LIMIT 1');
    $stmt->execute([$electionId]);
    $audienceMode = strtoupper((string)($stmt->fetchColumn() ?: 'INTERNAL'));
    if (!in_array($audienceMode, ['INTERNAL', 'HYBRID', 'EXTERNAL'], true)) {
        $audienceMode = 'INTERNAL';
    }
    if ($audienceMode === 'INTERNAL' && $userType !== 'INTERNAL') return false;
    if ($audienceMode === 'EXTERNAL' && $userType !== 'EXTERNAL') return false;

    // must have VOTER role
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM user_roles ur
        JOIN roles r ON r.id = ur.role_id
        WHERE ur.user_id=? AND r.code='VOTER'
    ");
    $stmt->execute([$userId]);
    if ((int)$stmt->fetchColumn() <= 0) return false;

    // voter_roll snapshot overrides if exists for this election
    $stmt = $pdo->prepare('SELECT eligible FROM voter_roll WHERE election_id=? AND user_id=? LIMIT 1');
    $stmt->execute([$electionId, $userId]);
    $row = $stmt->fetch();
    if ($row) return !empty($row['eligible']);

    // if election has groups, user must be in at least one
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM election_groups WHERE election_id=?');
    $stmt->execute([$electionId]);
    $hasGroups = (int)$stmt->fetchColumn() > 0;
    if (!$hasGroups) return true;

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM election_groups eg
        JOIN user_groups ug ON ug.group_id = eg.group_id
        WHERE eg.election_id=? AND ug.user_id=?
    ");
    $stmt->execute([$electionId, $userId]);
    return (int)$stmt->fetchColumn() > 0;
}

function election_candidates(PDO $pdo, int $electionId, bool $onlyValidated = true): array
{
    // Uses existing candidates table extended with election_id.
    $where = 'WHERE (election_id IS NULL OR election_id=?)';
    $params = [$electionId];
    if ($onlyValidated) {
        $where .= ' AND is_validated=1 AND is_active=1';
    }

    $order = 'ORDER BY display_order ASC, full_name ASC';
    $stmt = $pdo->prepare("SELECT * FROM candidates $where $order");
    $stmt->execute($params);
    return $stmt->fetchAll() ?: [];
}

function election_user_has_participated(PDO $pdo, int $electionId, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM participations WHERE election_id=? AND user_id=? LIMIT 1');
    $stmt->execute([$electionId, $userId]);
    return (bool)$stmt->fetchColumn();
}

function election_cast_ballot(PDO $pdo, array $election, int $userId, array $payload): array
{
    if (env_get_bool('MAINTENANCE', false)) {
        throw new RuntimeException('Maintenance en cours');
    }

    $electionId = (int)$election['id'];
    $type = (string)$election['type'];
    $isAnonymous = !empty($election['is_anonymous']);
    $allowChange = !empty($election['allow_vote_change']);

    if ($isAnonymous && $allowChange) {
        // Can't safely change anonymous ballots (no link).
        $allowChange = false;
    }

    if (!election_is_open($election)) {
        throw new RuntimeException('Vote fermé');
    }
    if (!election_is_user_eligible($pdo, $electionId, $userId)) {
        throw new RuntimeException('Non éligible');
    }

    $already = election_user_has_participated($pdo, $electionId, $userId);
    if ($already && !$allowChange) {
        throw new RuntimeException('Déjà voté');
    }

    $choices = $payload['choices'] ?? null;
    $yesno = $payload['yesno'] ?? null;
    $ranking = $payload['ranking'] ?? null;

    $items = [];

    if ($type === 'YESNO') {
        $v = strtoupper((string)$yesno);
        if (!in_array($v, ['YES', 'NO'], true)) {
            throw new RuntimeException('Choix invalide');
        }
        $items[] = ['candidate_id' => null, 'value_yesno' => $v, 'rank_pos' => null];
    } elseif ($type === 'RANKED') {
        if (!is_array($ranking) || count($ranking) < 1) {
            throw new RuntimeException('Classement requis');
        }
        $rank = 1;
        foreach ($ranking as $cid) {
            $cid = (int)$cid;
            if ($cid <= 0) continue;
            $items[] = ['candidate_id' => $cid, 'value_yesno' => null, 'rank_pos' => $rank++];
        }
        if (!$items) throw new RuntimeException('Classement invalide');
    } elseif ($type === 'MULTI') {
        if (!is_array($choices) || count($choices) < 1) {
            throw new RuntimeException('Sélection requise');
        }
        $max = (int)($election['max_choices'] ?? 0);
        $selected = array_values(array_unique(array_map('intval', $choices)));
        $selected = array_values(array_filter($selected, fn($x) => $x > 0));
        if ($max > 0 && count($selected) > $max) {
            throw new RuntimeException('Trop de choix');
        }
        foreach ($selected as $cid) {
            $items[] = ['candidate_id' => $cid, 'value_yesno' => null, 'rank_pos' => null];
        }
    } else { // SINGLE
        $cid = (int)($payload['choice'] ?? 0);
        if ($cid <= 0) throw new RuntimeException('Sélection requise');
        $items[] = ['candidate_id' => $cid, 'value_yesno' => null, 'rank_pos' => null];
    }

    // Validate candidates belong to election and are active/validated
    $validIds = [];
    if (in_array($type, ['SINGLE', 'MULTI', 'RANKED'], true)) {
        $cands = election_candidates($pdo, $electionId, true);
        foreach ($cands as $c) $validIds[(int)$c['id']] = true;
        foreach ($items as $it) {
            if ($it['candidate_id'] !== null && empty($validIds[(int)$it['candidate_id']])) {
                throw new RuntimeException('Candidat invalide');
            }
        }
    }

    $pdo->beginTransaction();
    try {
        if ($already && $allowChange) {
            // nominative only
            $pdo->prepare('DELETE FROM ballot_items WHERE ballot_id IN (SELECT id FROM ballots WHERE election_id=? AND user_id=?)')
                ->execute([$electionId, $userId]);
            $pdo->prepare('DELETE FROM ballots WHERE election_id=? AND user_id=?')->execute([$electionId, $userId]);
            $pdo->prepare('DELETE FROM participations WHERE election_id=? AND user_id=?')->execute([$electionId, $userId]);
        }

        $pdo->prepare('INSERT INTO participations(election_id,user_id) VALUES(?,?)')->execute([$electionId, $userId]);

        $receipt = bin2hex(random_bytes(32));
        $receiptHash = hash('sha256', $receipt);

        $ballotUserId = $isAnonymous ? null : $userId;
        $stmt = $pdo->prepare('INSERT INTO ballots(election_id,user_id,receipt_hash) VALUES(?,?,?)');
        $stmt->execute([$electionId, $ballotUserId, $receiptHash]);
        $ballotId = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO ballot_items(ballot_id,candidate_id,value_yesno,rank_pos) VALUES(?,?,?,?)');
        foreach ($items as $it) {
            $ins->execute([$ballotId, $it['candidate_id'], $it['value_yesno'], $it['rank_pos']]);
        }

        $pdo->commit();
        log_action($pdo, 'vote_cast', null, "election_id=$electionId anonymous=" . ($isAnonymous ? '1' : '0'));
        audit_event($pdo, 'VOTE_CAST', 'ELECTION', $electionId, ['anonymous' => $isAnonymous ? 1 : 0]);

        return [
            'receipt' => $receipt,
            'receipt_hash' => $receiptHash,
            'anonymous' => $isAnonymous,
            'allow_change' => $allowChange,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
