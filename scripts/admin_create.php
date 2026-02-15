<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function out(string $msg): void
{
    fwrite(STDOUT, $msg . PHP_EOL);
}

function err(string $msg): void
{
    fwrite(STDERR, $msg . PHP_EOL);
}

$opt = getopt('', ['username:', 'password:', 'role::', 'update::']);
$username = isset($opt['username']) ? trim((string)$opt['username']) : '';
$password = isset($opt['password']) ? (string)$opt['password'] : '';
$roleProvided = array_key_exists('role', $opt);
$role = $roleProvided ? trim((string)$opt['role']) : 'admin';
$update = array_key_exists('update', $opt);

if ($username === '' || $password === '') {
    err('Usage: php scripts/admin_create.php --username=admin --password=secret [--role=admin] [--update]');
    exit(2);
}

if (strlen($username) > 50) {
    err('Erreur: username trop long (max 50).');
    exit(2);
}

if (strlen($password) < 8) {
    err('Erreur: mot de passe trop court (min 8).');
    exit(2);
}

/** @var PDO $pdo */
$pdo = require __DIR__ . '/../app/db.php';

// Ensure migrations ran / table exists
try {
    $pdo->query('SELECT 1 FROM admin_users LIMIT 1');
} catch (Throwable $e) {
    err("Erreur: table admin_users introuvable. Lance d'abord: php scripts/migrate.php up");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
if ($hash === false) {
    err('Erreur: impossible de hasher le mot de passe.');
    exit(1);
}

try {
    if (!$roleProvided) {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        if ($count === 0) {
            $role = 'superadmin';
        }
    }
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        err('Erreur: rôle invalide (admin|superadmin).');
        exit(2);
    }

    if ($update) {
        $stmt = $pdo->prepare('UPDATE admin_users SET password_hash=?, role=?, is_active=1 WHERE username=?');
        $stmt->execute([$hash, $role, $username]);
        if ($stmt->rowCount() === 0) {
            $ins = $pdo->prepare('INSERT INTO admin_users(username,password_hash,role,is_active) VALUES(?,?,?,1)');
            $ins->execute([$username, $hash, $role]);
            out("Admin créé: $username");
            exit(0);
        }
        out("Admin mis à jour: $username");
        exit(0);
    }

    $ins = $pdo->prepare('INSERT INTO admin_users(username,password_hash,role,is_active) VALUES(?,?,?,1)');
    $ins->execute([$username, $hash, $role]);
    out("Admin créé: $username");
    exit(0);
} catch (PDOException $e) {
    // Duplicate username
    if (($e->errorInfo[1] ?? null) === 1062) {
        err("Erreur: username déjà existant. Relance avec --update pour changer le mot de passe.");
        exit(1);
    }
    throw $e;
}
