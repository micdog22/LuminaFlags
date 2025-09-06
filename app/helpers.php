<?php
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function view(string $tpl, array $data=[]): void {
    extract($data);
    require __DIR__ . "/Views/$tpl.php";
}

function redirect(string $to): void {
    header("Location: $to", true, 302);
    exit;
}

function json_ok($data): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_err(string $msg, int $code=400): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false, 'error'=>$msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function request_path(): string {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    return rtrim($uri, '/') ?: '/';
}

function request_method(): string {
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function param(string $name, string $default=''): string {
    return trim((string)($_GET[$name] ?? $default));
}

function post(string $name, string $default=''): string {
    return trim((string)($_POST[$name] ?? $default));
}
