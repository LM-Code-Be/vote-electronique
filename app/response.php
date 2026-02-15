<?php
declare(strict_types=1);

function json_success(array $data = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $msg, int $code = 400, array $extra = []): void
{
    json_success(['error' => $msg] + $extra, $code);
}

function json_no_content(): void
{
    http_response_code(204);
    exit;
}

