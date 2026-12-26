<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
  exit;
}

if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok' => false, 'error' => 'Unauthorized.']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
  $data = $_POST;
}

$csrfToken = (string)($data['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrfToken)) {
  http_response_code(403);
  echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
  exit;
}

function normalizeFullName(string $name): string {
  $clean = strtolower((string)preg_replace('/[^[:alnum:]\s]+/u', ' ', $name));
  return trim((string)preg_replace('/\s+/', ' ', $clean));
}

function buildNameSignature(string $name): string {
  $norm = normalizeFullName($name);
  if ($norm === '') {
    return '';
  }
  $parts = explode(' ', $norm);
  if (count($parts) === 1) {
    return $parts[0];
  }
  return $parts[0] . '|' . $parts[count($parts) - 1];
}

$barangayId = isset($data['barangay_id']) ? (int)$data['barangay_id'] : 0;
$designation = trim((string)($data['designation'] ?? 'Member'));
$fullName = trim((string)($data['full_name'] ?? ''));
$sex = trim((string)($data['sex'] ?? ''));
$birthDate = trim((string)($data['birth_date'] ?? ''));
$purok = trim((string)($data['purok'] ?? ''));
$allowNearDuplicate = !empty($data['allow_near_duplicate']);

if ($barangayId <= 0) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Please select a valid barangay folder.']);
  exit;
}

if ($fullName === '') {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Full name is required.']);
  exit;
}

if (!in_array($designation, ['Member', 'Leader'], true)) {
  $designation = 'Member';
}

if (!in_array($sex, ['', 'Male', 'Female'], true)) {
  $sex = '';
}

$birthDateParam = $birthDate !== '' ? $birthDate : null;
$normName = normalizeFullName($fullName);

if ($normName === '') {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Full name could not be normalized.']);
  exit;
}

$stmtPlace = $conn->prepare('SELECT id, name FROM barangays WHERE id = ? LIMIT 1');
if (!$stmtPlace) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Failed to verify barangay folder.']);
  exit;
}
$stmtPlace->bind_param('i', $barangayId);
$stmtPlace->execute();
$placeRow = $stmtPlace->get_result()->fetch_assoc();
$stmtPlace->close();

if (!$placeRow) {
  http_response_code(404);
  echo json_encode(['ok' => false, 'error' => 'Selected barangay folder does not exist.']);
  exit;
}

$stmtDup = $conn->prepare('SELECT id, barangay_id, full_name FROM brgysync_profiles WHERE norm_name = ? LIMIT 1');
if ($stmtDup) {
  $stmtDup->bind_param('s', $normName);
  $stmtDup->execute();
  $dup = $stmtDup->get_result()->fetch_assoc();
  $stmtDup->close();

  if ($dup) {
    http_response_code(409);
    echo json_encode([
      'ok' => false,
      'error' => 'Duplicate resident "' . $dup['full_name'] . '" already exists in the registry.',
      'existing_id' => (int)$dup['id'],
      'existing_barangay_id' => (int)$dup['barangay_id'],
    ]);
    exit;
  }
}

$signature = buildNameSignature($fullName);
if ($signature !== '' && !$allowNearDuplicate) {
  $stmtNear = $conn->prepare('SELECT id, barangay_id, full_name FROM brgysync_profiles');
  if ($stmtNear) {
    $stmtNear->execute();
    $resNear = $stmtNear->get_result();
    while ($row = $resNear->fetch_assoc()) {
      if (buildNameSignature((string)$row['full_name']) === $signature) {
        $stmtNear->close();
        http_response_code(409);
        echo json_encode([
          'ok' => false,
          'code' => 'NEAR_DUPLICATE',
          'error' => 'Possible duplicate of "' . $row['full_name'] . '" already exists. Check the checkbox to confirm if this is a different person.',
          'existing_id' => (int)$row['id'],
          'existing_barangay_id' => (int)$row['barangay_id'],
        ]);
        exit;
      }
    }
    $stmtNear->close();
  }
}

if ($designation === 'Member') {
  $maxMembers = 15;
  $stmtCap = $conn->prepare(
    "SELECT COUNT(*) AS cnt FROM brgysync_profiles WHERE barangay_id = ? AND LOWER(COALESCE(designation, 'member')) <> 'leader'"
  );
  if (!$stmtCap) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to check member limit.']);
    exit;
  }
  $stmtCap->bind_param('i', $barangayId);
  $stmtCap->execute();
  $capRow = $stmtCap->get_result()->fetch_assoc();
  $stmtCap->close();

  if ((int)($capRow['cnt'] ?? 0) >= $maxMembers) {
    http_response_code(409);
    echo json_encode([
      'ok' => false,
      'code' => 'MAX_MEMBERS_REACHED',
      'error' => 'This barangay leader already has the maximum of 15 members.',
    ]);
    exit;
  }
}

$sql = 'INSERT INTO brgysync_profiles (
  barangay_id,
  designation,
  full_name,
  norm_name,
  sex,
  birth_date,
  purok
) VALUES (?, ?, ?, ?, ?, ?, ?)';

$stmt = $conn->prepare($sql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Prepare failed: ' . $conn->error]);
  exit;
}

$stmt->bind_param(
  'issssss',
  $barangayId,
  $designation,
  $fullName,
  $normName,
  $sex,
  $birthDateParam,
  $purok
);

if (!$stmt->execute()) {
  $errno = $stmt->errno;
  $error = $stmt->error;
  $stmt->close();

  http_response_code($errno === 1062 ? 409 : 500);
  echo json_encode([
    'ok' => false,
    'errno' => $errno,
    'error' => $errno === 1062
      ? 'Duplicate normalized name constraint triggered.'
      : 'Insert failed: ' . $error,
  ]);
  exit;
}

$newId = (int)$stmt->insert_id;
$stmt->close();

echo json_encode([
  'ok' => true,
  'id' => $newId,
  'profile' => [
    'id' => $newId,
    'barangay_id' => $barangayId,
    'designation' => $designation,
    'full_name' => $fullName,
    'norm_name' => $normName,
    'sex' => $sex,
    'birth_date' => $birthDateParam,
    'purok' => $purok,
  ],
]);