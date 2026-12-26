<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db   = 'brgysync';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    die('Database connection failed.');
}
$conn->set_charset('utf8mb4');

function require_auth(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_api_auth(): void {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'alert' => 'Unauthorized.']);
        exit;
    }
}

function normalize_name(string $name): string {
    $lower = mb_strtolower(trim($name), 'UTF-8');
    $cleaned = preg_replace('/[^a-z0-9\s]/u', ' ', $lower) ?? $lower;
    return trim(preg_replace('/\s+/u', ' ', $cleaned) ?? $cleaned);
}