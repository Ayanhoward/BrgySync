<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = json_decode(file_get_contents('php://input') ?: '{}', true);
$token = is_array($raw) ? ($raw['csrf_token'] ?? '') : '';
$headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$providedToken = $token !== '' ? (string)$token : (string)$headerToken;

if (
    empty($_SESSION['csrf_token']) ||
    $providedToken === '' ||
    !hash_equals((string)$_SESSION['csrf_token'], $providedToken)
) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$folderId = is_array($raw) && isset($raw['folder_id']) ? (int)$raw['folder_id'] : 0;
if ($folderId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid folder ID']);
    exit;
}

$_SESSION['active_folder_id'] = $folderId;
echo json_encode(['ok' => true, 'active_folder_id' => $folderId]);