<?php
require_once __DIR__ . '/../config/db.php';
require_api_auth();
header('Content-Type: application/json');

$norm = normalize_name($_GET['name'] ?? '');
if ($norm === '') {
    echo json_encode(['exists' => false]);
    exit;
}

$stmt = $conn->prepare(
    'SELECT bp.full_name, bp.role, bp.purok, b.name AS barangay_name
     FROM brgysync_profiles bp
     JOIN barangays b ON b.id = bp.barangay_id
     WHERE bp.norm_name = ? LIMIT 1'
);
$stmt->bind_param('s', $norm);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

echo json_encode($row ? ['exists' => true, 'match' => $row] : ['exists' => false]);