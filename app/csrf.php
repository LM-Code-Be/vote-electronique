<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/response.php';

function csrf_token(): string
{
    $token = $_SESSION['csrf_token'] ?? null;
    if (!is_string($token) || strlen($token) < 32) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
    }
    return $token;
}

function csrf_require(): void
{
    $expected = csrf_token();
    $got = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($got) || $got === '' || !hash_equals($expected, $got)) {
        json_error('CSRF invalide', 403);
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

function csrf_require_post(bool $asJson = false): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    $expected = csrf_token();
    $got = $_POST['csrf_token'] ?? '';
    if (!is_string($got) || $got === '' || !hash_equals($expected, $got)) {
        if ($asJson) json_error('CSRF invalide', 403);
        http_response_code(403);
        echo 'CSRF invalide';
        exit;
    }
}
