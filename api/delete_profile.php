<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

require_api_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = (string)($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
    exit;
}

$id = (int)($data['id'] ?? $data['profile_id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid resident profile ID.']);
    exit;
}

$stmt = $conn->prepare('DELETE FROM brgysync_profiles WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('Delete profile prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database prepare failed.']);
    exit;
}

$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    error_log('Delete profile execute failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Delete failed.']);
    exit;
}

if ($stmt->affected_rows === 0) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Resident record not found.']);
    exit;
}

echo json_encode(['ok' => true, 'id' => $id]);