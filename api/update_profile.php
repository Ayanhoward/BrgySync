<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_api_auth();

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
  exit;
}

$csrf = (string)($input['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
  http_response_code(403);
  echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
  exit;
}

$id             = (int)($input['id'] ?? 0);
$fullName       = trim((string)($input['full_name'] ?? ''));
$designation    = trim((string)($input['designation'] ?? 'Member'));
$listedByLeader = preg_replace('/\s+/', ' ', trim((string)($input['listed_by_leader'] ?? ''))) ?? '';
$sex            = trim((string)($input['sex'] ?? ''));
$birthDate      = trim((string)($input['birth_date'] ?? ''));
$purok          = trim((string)($input['purok'] ?? ''));

if ($id <= 0 || $fullName === '') {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Valid ID and Full Name are required.']);
  exit;
}

if ($designation !== 'Leader' && $designation !== 'Member') {
  $designation = 'Member';
}

$cols = [];
$colRes = $conn->query('SHOW COLUMNS FROM brgysync_profiles');
if ($colRes) {
  while ($c = $colRes->fetch_assoc()) {
    $cols[] = $c['Field'];
  }
}

$desigCol = in_array('designation', $cols, true)
  ? 'designation'
  : (in_array('role', $cols, true) ? 'role' : null);
$leaderCol = in_array('listed_by_leader', $cols, true) ? 'listed_by_leader' : null;

$normName = normalize_name($fullName);
$birthDateDb = ($birthDate !== '') ? $birthDate : null;

$setClauses = [
  'full_name = ?',
  'norm_name = ?',
];
$types = 'ss';
$params = [&$fullName, &$normName];

if ($desigCol !== null) {
  $setClauses[] = "{$desigCol} = ?";
  $types .= 's';
  $params[] = &$designation;
}

if ($leaderCol !== null) {
  $setClauses[] = "{$leaderCol} = ?";
  $types .= 's';
  $params[] = &$listedByLeader;
}

$setClauses[] = 'sex = ?';
$setClauses[] = 'birth_date = ?';
$setClauses[] = 'purok = ?';
$types .= 'sss';
$params[] = &$sex;
$params[] = &$birthDateDb;
$params[] = &$purok;

$types .= 'i';
$params[] = &$id;

$sql = 'UPDATE brgysync_profiles SET ' . implode(', ', $setClauses) . ' WHERE id = ?';
$stmt = $conn->prepare($sql);

if (!$stmt) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Failed to prepare statement.']);
  exit;
}

$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
  echo json_encode(['ok' => true]);
} else {
  http_response_code($conn->errno === 1062 ? 409 : 500);
  $msg = $conn->errno === 1062
    ? 'Another resident already has that name.'
    : 'Database update failed.';
  echo json_encode(['ok' => false, 'error' => $msg]);
}