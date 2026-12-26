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

$rawList = (string)($data['raw_list'] ?? '');
if (trim($rawList) === '') {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Please paste at least one barangay name.']);
  exit;
}

$lines = preg_split('/\r\n|\r|\n/', $rawList) ?: [];
$cleaned = [];
$seen = [];

foreach ($lines as $line) {
  $name = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $line) ?? $line;
  $name = preg_replace('/^\s*\d+[\.\)\-\:]\s*/', '', $name) ?? $name;
  $name = trim((string)preg_replace('/\s+/', ' ', $name));
  if ($name === '') {
    continue;
  }
  $key = strtolower($name);
  if (isset($seen[$key])) {
    continue;
  }
  $seen[$key] = true;
  $cleaned[] = $name;
}

if (empty($cleaned)) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'No valid barangay names found.']);
  exit;
}

$existing = [];
$res = $conn->query('SELECT LOWER(TRIM(name)) AS lname FROM barangays');
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $existing[(string)$row['lname']] = true;
  }
}

$added = [];
$skipped = [];

$stmt = $conn->prepare('INSERT INTO barangays (name) VALUES (?)');
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Prepare failed: ' . $conn->error]);
  exit;
}

foreach ($cleaned as $name) {
  $key = strtolower($name);
  if (isset($existing[$key])) {
    $skipped[] = $name;
    continue;
  }

  $stmt->bind_param('s', $name);
  if ($stmt->execute()) {
    $added[] = [
      'id' => (int)$conn->insert_id,
      'name' => $name,
    ];
    $existing[$key] = true;
  } else {
    $skipped[] = $name;
  }
}

$stmt->close();

echo json_encode([
  'ok' => true,
  'added' => $added,
  'skipped' => $skipped,
]);