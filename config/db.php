<?php
declare(strict_types=1);

if (is_file(__DIR__ . '/security.php')) {
    require_once __DIR__ . '/security.php';
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$host  = getenv('DB_HOST') ?: '127.0.0.1';
$port  = (int)(getenv('DB_PORT') ?: 3306);
$user  = getenv('DB_USER') ?: 'root';
$pass  = getenv('DB_PASS') ?: '';
$db    = getenv('DB_NAME') ?: 'brgysync';
$sslCa = getenv('DB_SSL_CA') ?: '';

mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_init();
if (!$conn) {
    http_response_code(500);
    exit('Database connection failed.');
}

$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

$isLocal = ($sslCa === '' && ($host === '127.0.0.1' || $host === 'localhost'));
$flags = $isLocal ? 0 : MYSQLI_CLIENT_SSL;

if ($sslCa !== '' && is_file($sslCa)) {
    $conn->ssl_set(null, null, $sslCa, null, null);
} elseif (!$isLocal && defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
    $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
}

if (!$conn->real_connect($host, $user, $pass, $db, $port, null, $flags)) {
    error_log('BrgySync DB connection error: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection failed.');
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