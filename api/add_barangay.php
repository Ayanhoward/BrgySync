<?php
require_once __DIR__ . '/../config/db.php';
require_api_auth();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$name = trim(preg_replace('/\s+/', ' ', $input['name'] ?? ''));

if ($name === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'alert' => 'Barangay/place name is required.']);
    exit;
}

$chk = $conn->prepare('SELECT id, name FROM barangays WHERE LOWER(name) = LOWER(?) LIMIT 1');
$chk->bind_param('s', $name);
$chk->execute();
$existing = $chk->get_result()->fetch_assoc();

if ($existing) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'alert' => "Place \"{$existing['name']}\" already exists."]);
    exit;
}

$ins = $conn->prepare('INSERT INTO barangays (name) VALUES (?)');
$ins->bind_param('s', $name);
$ins->execute();

echo json_encode([
    'ok' => true,
    'id' => (int)$conn->insert_id,
    'name' => $name,
    'message' => "Added {$name} to BrgySync.",
]);