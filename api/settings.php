<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../app/csrf.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    admin_require_login(true);

    if ($method === 'GET') {
        $settings = $pdo->query('SELECT * FROM settings LIMIT 1')->fetch();
        json_success($settings ?: []);
    }

    if ($method === 'PUT') {
        csrf_require();
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) {
            json_error('JSON invalide', 422);
        }

        $title = trim((string)($data['title'] ?? ''));
        $electionDate = trim((string)($data['election_date'] ?? ''));
        $voteStart = trim((string)($data['vote_start'] ?? ''));
        $voteEnd = trim((string)($data['vote_end'] ?? ''));
        $maxVotesRaw = $data['max_votes'] ?? null;
        $maxVotes = null;
        if ($maxVotesRaw !== null && $maxVotesRaw !== '') {
            $maxVotes = max(1, (int)$maxVotesRaw);
        }
        $allowChange = !empty($data['allow_vote_change']);
        $description = (string)($data['description'] ?? '');

        if ($title === '' || $electionDate === '' || $voteStart === '' || $voteEnd === '') {
            json_error('Champs requis manquants', 422);
        }

        // Normalize datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME.
        $voteStart = str_replace('T', ' ', $voteStart);
        $voteEnd = str_replace('T', ' ', $voteEnd);

        $stmt = $pdo->prepare("
            INSERT INTO settings(id,title,description,election_date,vote_start,vote_end,max_votes,allow_vote_change)
            VALUES(1,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                title=VALUES(title),
                description=VALUES(description),
                election_date=VALUES(election_date),
                vote_start=VALUES(vote_start),
                vote_end=VALUES(vote_end),
                max_votes=VALUES(max_votes),
                allow_vote_change=VALUES(allow_vote_change)
        ");
        $stmt->execute([$title, $description, $electionDate, $voteStart, $voteEnd, $maxVotes, $allowChange ? 1 : 0]);

        log_action($pdo, 'settings_update', null, $title);
        json_success(['message' => 'Enregistré']);
    }

    json_error('Méthode non autorisée', 405);
} catch (Throwable $e) {
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
