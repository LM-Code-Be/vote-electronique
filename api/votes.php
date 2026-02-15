<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../app/csrf.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'POST') {
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) {
            json_error('JSON invalide', 422);
        }

        $voterId = (int)($data['voter_id'] ?? 0);
        $candidateId = (int)($data['candidate_id'] ?? 0);
        if ($voterId <= 0 || $candidateId <= 0) {
            json_error('Paramètres invalides', 422);
        }

        $settings = $pdo->query('SELECT * FROM settings LIMIT 1')->fetch();
        $allowChange = !empty($settings['allow_vote_change']);
        if ($settings) {
            try {
                $now = new DateTimeImmutable('now');
                $start = !empty($settings['vote_start']) ? new DateTimeImmutable((string)$settings['vote_start']) : null;
                $end = !empty($settings['vote_end']) ? new DateTimeImmutable((string)$settings['vote_end']) : null;
                if (($start && $now < $start) || ($end && $now > $end)) {
                    json_error('Vote fermé', 403);
                }
            } catch (Throwable $e) {
                // If settings dates are malformed, don't block voting with a 500.
            }

            if (!empty($settings['max_votes'])) {
                $maxVotes = (int)$settings['max_votes'];
                if ($maxVotes > 0) {
                    $totalVotes = (int)$pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
                    if ($totalVotes >= $maxVotes) {
                        json_error('Quota de votes atteint', 403);
                    }
                }
            }
        }

        $stmt = $pdo->prepare('SELECT id, email, has_voted FROM voters WHERE id=?');
        $stmt->execute([$voterId]);
        $voter = $stmt->fetch();
        if (!$voter) {
            json_error('Électeur inconnu', 404);
        }

        $stmt = $pdo->prepare('SELECT id FROM candidates WHERE id=?');
        $stmt->execute([$candidateId]);
        if (!$stmt->fetchColumn()) {
            json_error('Candidat inconnu', 404);
        }

        if (!empty($voter['has_voted'])) {
            if (!$allowChange) {
                json_error('Électeur a déjà voté', 409);
            }
        }

        $pdo->beginTransaction();

        if (!empty($voter['has_voted'])) {
            $pdo->prepare('DELETE FROM votes WHERE voter_id=?')->execute([$voterId]);
            $pdo->prepare('UPDATE voters SET has_voted=0 WHERE id=?')->execute([$voterId]);
        }

        $pdo->prepare('INSERT INTO votes(voter_id,candidate_id) VALUES(?,?)')->execute([$voterId, $candidateId]);
        $pdo->prepare('UPDATE voters SET has_voted=1 WHERE id=?')->execute([$voterId]);

        $pdo->commit();

        log_action($pdo, 'vote_cast', (string)($voter['email'] ?? null), "candidate_id=$candidateId");
        json_success(['message' => 'Vote enregistré']);
    }

    if ($method === 'GET') {
        admin_require_login(true);

        if (isset($_GET['stats'])) {
            $totalVotes = (int)$pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
            $totalVoters = (int)$pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
            $totalCandidates = (int)$pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();

            $participationRate = $totalVoters
                ? round($totalVotes / $totalVoters * 100, 1)
                : 0;

            $recentSql = "
                SELECT v.voted_at, vt.first_name, vt.last_name, vt.department, c.full_name
                FROM votes v
                JOIN voters vt ON vt.id = v.voter_id
                JOIN candidates c ON c.id = v.candidate_id
                ORDER BY v.voted_at DESC
                LIMIT 10
            ";
            $chartSql = "
                SELECT c.full_name AS label, COUNT(v.id) AS count
                FROM candidates c
                LEFT JOIN votes v ON v.candidate_id = c.id
                GROUP BY c.id
                ORDER BY label
            ";

            json_success([
                'totalVotes' => $totalVotes,
                'totalVoters' => $totalVoters,
                'totalCandidates' => $totalCandidates,
                'participationRate' => $participationRate,
                'recentVotes' => $pdo->query($recentSql)->fetchAll(),
                'chart' => $pdo->query($chartSql)->fetchAll(),
            ]);
        }

        $stmt = $pdo->query('SELECT * FROM votes ORDER BY voted_at DESC LIMIT 1000');
        json_success($stmt->fetchAll());
    }

    json_error('Méthode non autorisée', 405);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
