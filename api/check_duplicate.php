<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
  exit;
}

$fullName  = trim((string)($_GET['full_name'] ?? ''));
$birthDate = trim((string)($_GET['birth_date'] ?? ''));
$purok     = trim((string)($_GET['purok'] ?? ''));

if ($fullName === '') {
  echo json_encode(['ok' => true, 'matches' => []]);
  exit;
}

$sql = "
  SELECT p.id, p.barangay_id, b.name AS barangay_name, p.full_name, p.birth_date, p.purok
  FROM brgysync_profiles p
  LEFT JOIN barangays b ON b.id = p.barangay_id
  WHERE LOWER(TRIM(p.full_name)) LIKE CONCAT('%', LOWER(?), '%')
     OR (? <> '' AND p.birth_date = ?)
     OR (? <> '' AND LOWER(TRIM(p.purok)) = LOWER(?))
  LIMIT 5
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('sssss', $fullName, $birthDate, $birthDate, $purok, $purok);
$stmt->execute();
$res = $stmt->get_result();

$matches = [];
while ($row = $res->fetch_assoc()) {
  $matches[] = [
    'id' => (int)$row['id'],
    'barangay_id' => (int)$row['barangay_id'],
    'barangay_name' => (string)($row['barangay_name'] ?? ''),
    'full_name' => (string)$row['full_name'],
    'birth_date' => (string)($row['birth_date'] ?? ''),
    'purok' => (string)($row['purok'] ?? ''),
  ];
}

echo json_encode(['ok' => true, 'matches' => $matches]);