<?php
declare(strict_types=1);

/** @var PDO $pdo */
$pdo = require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../app/csrf.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $email = trim((string)($_GET['email'] ?? ''));
        if ($email !== '') {
            $stmt = $pdo->prepare('SELECT id, has_voted FROM voters WHERE email=?');
            $stmt->execute([$email]);
            $voter = $stmt->fetch();
            if (!$voter) {
                json_error('Électeur introuvable', 404);
            }
            json_success($voter);
        }

        admin_require_login(true);
        $stmt = $pdo->query('SELECT id, first_name, last_name, email, department, has_voted, created_at FROM voters ORDER BY last_name, first_name');
        json_success($stmt->fetchAll());
    }

    if ($method === 'POST') {
        // CSV import (admin only)
        if (!empty($_FILES['file']['tmp_name'])) {
            admin_require_login(true);
            csrf_require();

            $tmp = (string)$_FILES['file']['tmp_name'];
            $handle = fopen($tmp, 'rb');
            if ($handle === false) {
                json_error('Impossible de lire le fichier', 500);
            }

            $imported = 0;
            $updated = 0;
            $skipped = 0;

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                INSERT INTO voters(first_name,last_name,email,department)
                VALUES(?,?,?,?)
                ON DUPLICATE KEY UPDATE first_name=VALUES(first_name), last_name=VALUES(last_name), department=VALUES(department)
            ");

            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if (!$row) {
                    continue;
                }

                // Support either header row or raw data.
                if ($imported === 0 && $updated === 0 && $skipped === 0) {
                    $joined = strtolower(implode(',', $row));
                    if (str_contains($joined, 'email') && str_contains($joined, 'first')) {
                        continue;
                    }
                }

                $first = trim((string)($row[0] ?? ''));
                $last = trim((string)($row[1] ?? ''));
                $email = trim((string)($row[2] ?? ''));
                $dept = trim((string)($row[3] ?? ''));

                if ($first === '' || $last === '' || $dept === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;
                    continue;
                }

                $stmt->execute([$first, $last, $email, $dept]);
                if ($stmt->rowCount() === 1) {
                    $imported++;
                } else {
                    $updated++;
                }
            }
            fclose($handle);
            $pdo->commit();

            log_action($pdo, 'voters_import', null, "imported=$imported updated=$updated skipped=$skipped");
            json_success(['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped]);
        }

        // Public upsert
        $data = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($data)) {
            json_error('JSON invalide', 422);
        }

        $first = trim((string)($data['first_name'] ?? ''));
        $last = trim((string)($data['last_name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $dept = trim((string)($data['department'] ?? ''));

        if ($first === '' || $last === '' || $dept === '') {
            json_error('Champs requis manquants', 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Email invalide', 422);
        }

        $stmt = $pdo->prepare("
            INSERT INTO voters(first_name,last_name,email,department)
            VALUES(?,?,?,?)
            ON DUPLICATE KEY UPDATE first_name=VALUES(first_name), last_name=VALUES(last_name), department=VALUES(department)
        ");
        $stmt->execute([$first, $last, $email, $dept]);

        log_action($pdo, 'voter_upsert', $email, "$first $last ($dept)");
        json_success(['message' => 'OK']);
    }

    json_error('Méthode non autorisée', 405);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $debug = env_get('APP_ENV', 'local') !== 'production';
    json_error($debug ? $e->getMessage() : 'Erreur serveur', 500);
}
