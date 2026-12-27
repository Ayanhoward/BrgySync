<?php
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e): void {
  while (ob_get_level() > 0) {
    ob_end_clean();
  }
  http_response_code(500);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => $e->getMessage(), 'line' => $e->getLine()]);
  exit;
});

register_shutdown_function(static function (): void {
  $err = error_get_last();
  if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
    while (ob_get_level() > 0) {
      ob_end_clean();
    }
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $err['message'], 'line' => $err['line']]);
  }
});

require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
  ob_end_clean();
  http_response_code(401);
  echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  ob_end_clean();
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'POST required. Submit from entry.php.']);
  exit;
}

function clean_cell(string $value): string {
  $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
  $value = str_replace("\xC2\xA0", ' ', $value);
  return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
}

function brgy_lookup_key(string $name): string {
  $key = strtolower(clean_cell($name));
  $key = preg_replace('/^(brgy\.?|barangay)\s+/i', '', $key) ?? $key;
  return trim(preg_replace('/[^a-z0-9\s]+/i', ' ', $key) ?? $key);
}

function norm_name_key(string $name): string {
  $lower = strtolower(clean_cell($name));
  $clean = preg_replace('/[^a-z0-9\s]+/', ' ', $lower) ?? $lower;
  return preg_replace('/\s+/', ' ', trim($clean)) ?? trim($clean);
}

function name_sig_key(string $name): string {
  $key = norm_name_key($name);
  $parts = array_values(array_filter(explode(' ', $key), static fn($p) => $p !== ''));
  if (empty($parts)) return '';
  if (count($parts) === 1) return $parts[0];
  return $parts[0] . '|' . $parts[count($parts) - 1];
}

function normalize_sex(string $raw): string {
  $val = strtolower(clean_cell($raw));
  if ($val === 'male' || $val === 'm') return 'Male';
  if ($val === 'female' || $val === 'f') return 'Female';
  return '';
}

function parse_xlsx_rows(string $filePath): array {
  if (!class_exists('ZipArchive')) {
    throw new RuntimeException('ZipArchive extension is required to import .xlsx files.');
  }
  $zip = new ZipArchive();
  if ($zip->open($filePath) !== true) {
    throw new RuntimeException('Unable to open .xlsx archive.');
  }

  $sharedStrings = [];
  $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
  if ($sharedXml !== false) {
    $sx = @simplexml_load_string($sharedXml);
    if ($sx) {
      foreach ($sx->si as $si) {
        if (isset($si->t)) {
          $sharedStrings[] = (string)$si->t;
        } else {
          $buf = '';
          foreach ($si->r as $r) {
            $buf .= (string)$r->t;
          }
          $sharedStrings[] = $buf;
        }
      }
    }
  }

  $targetSheetPath = 'xl/worksheets/sheet1.xml';
  $wbXml = $zip->getFromName('xl/workbook.xml');
  $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
  if ($wbXml !== false && $relsXml !== false) {
    $wb = @simplexml_load_string($wbXml);
    $rels = @simplexml_load_string($relsXml);
    $relMap = [];
    if ($rels) {
      foreach ($rels->Relationship as $rel) {
        $relMap[(string)$rel['Id']] = (string)$rel['Target'];
      }
    }
    if ($wb && isset($wb->sheets->sheet)) {
      $rNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
      foreach ($wb->sheets->sheet as $sheet) {
        $name = (string)$sheet['name'];
        $attrs = $sheet->attributes($rNs);
        $rId = $attrs ? (string)$attrs['id'] : '';
        if (strcasecmp($name, 'Profiles') === 0 && isset($relMap[$rId])) {
          $target = ltrim($relMap[$rId], '/');
          $targetSheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
          break;
        }
      }
    }
  }

  $sheetXml = $zip->getFromName($targetSheetPath);
  $zip->close();
  if ($sheetXml === false) {
    throw new RuntimeException('Worksheet XML not found in .xlsx file.');
  }

  $xml = @simplexml_load_string($sheetXml);
  if (!$xml || !isset($xml->sheetData->row)) {
    return [];
  }

  $colToIndex = static function (string $ref): int {
    $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?? '';
    $idx = 0;
    for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
      $idx = $idx * 26 + (ord($letters[$i]) - 64);
    }
    return max(0, $idx - 1);
  };

  $rows = [];
  foreach ($xml->sheetData->row as $row) {
    $cells = [];
    foreach ($row->c as $c) {
      $ref = (string)$c['r'];
      $idx = $colToIndex($ref);
      $type = (string)$c['t'];
      $val = '';
      if ($type === 's') {
        $sIdx = (int)$c->v;
        $val = $sharedStrings[$sIdx] ?? '';
      } elseif ($type === 'inlineStr' && isset($c->is->t)) {
        $val = (string)$c->is->t;
      } else {
        $val = (string)$c->v;
      }
      $cells[$idx] = clean_cell($val);
    }
    if (!empty($cells)) {
      ksort($cells);
      $maxKey = max(array_keys($cells));
      $dense = [];
      for ($i = 0; $i <= $maxKey; $i++) {
        $dense[] = $cells[$i] ?? '';
      }
      $rows[] = $dense;
    }
  }

  return $rows;
}

function parse_delimited_rows(string $raw): array {
  $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
  $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
  $rows = [];
  foreach ($lines as $line) {
    $trimmed = trim($line);
    if ($trimmed === '') continue;
    $delimiter = str_contains($line, "\t") ? "\t" : ',';
    $rows[] = array_map(static fn($v) => clean_cell((string)$v), str_getcsv($line, $delimiter, '"', '\\'));
  }
  return $rows;
}

try {
  $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
  $hasUploadedFile = !empty($_FILES['import_file']);
  $isMultipart = $hasUploadedFile || stripos($contentType, 'multipart/form-data') !== false;

  $csrf = '';
  $allowNearDup = false;
  $batchLabel = 'Batch 1';
  $batchLeader = '';
  $rows = [];

  if ($isMultipart) {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $allowNearDup = (string)($_POST['allow_near_duplicate'] ?? '0') === '1';
    $batchLabel = clean_cell((string)($_POST['batch_label'] ?? 'Batch 1')) ?: 'Batch 1';
    $batchLeader = clean_cell((string)($_POST['batch_leader'] ?? ''));

    if (!$hasUploadedFile) {
      ob_end_clean();
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => 'No file received. Check upload_max_filesize and post_max_size in php.ini.']);
      exit;
    }

    $uploadError = (int)($_FILES['import_file']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
      ob_end_clean();
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => "File upload error code: {$uploadError}."]);
      exit;
    }

    $tmpPath = (string)$_FILES['import_file']['tmp_name'];
    $origName = (string)$_FILES['import_file']['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    if ($ext === 'xlsx') {
      $rows = parse_xlsx_rows($tmpPath);
    } elseif ($ext === 'csv' || $ext === 'tsv') {
      $rows = parse_delimited_rows((string)file_get_contents($tmpPath));
    } else {
      ob_end_clean();
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => 'Unsupported file type. Use .xlsx, .csv, or .tsv.']);
      exit;
    }
  } else {
    $rawBody = (string)file_get_contents('php://input');
    $input = json_decode($rawBody, true);
    if (!is_array($input)) {
      ob_end_clean();
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
      exit;
    }
    $csrf = (string)($input['csrf_token'] ?? '');
    $allowNearDup = !empty($input['allow_near_duplicate']);
    $batchLabel = clean_cell((string)($input['batch_label'] ?? 'Batch 1')) ?: 'Batch 1';
    $batchLeader = clean_cell((string)($input['batch_leader'] ?? ''));
    $rows = parse_delimited_rows((string)($input['raw_rows'] ?? ''));
  }

  if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    ob_end_clean();
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
    exit;
  }

  if (empty($rows)) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'No rows found to import.']);
    exit;
  }

  $barangayMap = [];
  $barangayNames = [];
  $resBrgy = $conn->query('SELECT id, name FROM barangays');
  if ($resBrgy) {
    while ($b = $resBrgy->fetch_assoc()) {
      $bid = (int)$b['id'];
      $rawName = clean_cell((string)$b['name']);
      $barangayNames[$bid] = $rawName;
      $barangayMap[strtolower($rawName)] = $bid;
      $normKey = brgy_lookup_key($rawName);
      if ($normKey !== '') {
        $barangayMap[$normKey] = $bid;
      }
    }
  }

  $cols = [];
  $colRes = $conn->query('SHOW COLUMNS FROM brgysync_profiles');
  if ($colRes) {
    while ($c = $colRes->fetch_assoc()) {
      $cols[] = $c['Field'];
    }
  }
  $hasBatchCol = in_array('batch_label', $cols, true);
  $hasLeaderCol = in_array('listed_by_leader', $cols, true);
  $desigCol = in_array('designation', $cols, true) ? 'designation' : 'role';

  $leadersByBarangay = [];
  $resLeaders = $conn->query(
    "SELECT barangay_id, full_name FROM brgysync_profiles WHERE LOWER(TRIM({$desigCol})) = 'leader' ORDER BY id ASC"
  );
  if ($resLeaders) {
    while ($lr = $resLeaders->fetch_assoc()) {
      $bid = (int)$lr['barangay_id'];
      if (!isset($leadersByBarangay[$bid])) {
        $leadersByBarangay[$bid] = (string)$lr['full_name'];
      }
    }
  }

  $selectBatch = $hasBatchCol ? ', batch_label' : '';
  $selectLeader = $hasLeaderCol ? ', listed_by_leader' : '';

  $existingNorms = [];
  $existingSigs = [];
  $existingByNorm = [];
  $existingBySig = [];
  $folderCounts = [];
  $resProf = $conn->query("SELECT barangay_id, full_name, {$desigCol} AS designation{$selectBatch}{$selectLeader} FROM brgysync_profiles");
  if ($resProf) {
    while ($p = $resProf->fetch_assoc()) {
      $bid = (int)$p['barangay_id'];
      $fname = (string)$p['full_name'];
      $desig = (string)$p['designation'];
      $rowBatch = (string)($p['batch_label'] ?? 'Batch 1');
      $rowLeader = trim((string)($p['listed_by_leader'] ?? ''));
      if ($rowLeader === '') {
        $rowLeader = $leadersByBarangay[$bid] ?? 'Unassigned';
      }

      $norm = norm_name_key($fname);
      $sig = name_sig_key($fname);

      $meta = [
        'barangay_id' => $bid,
        'barangay_name' => $barangayNames[$bid] ?? 'Unknown',
        'batch_label' => $rowBatch,
        'full_name' => $fname,
        'designation' => $desig,
        'leader_name' => $rowLeader,
      ];

      if ($norm !== '') {
        $existingNorms[$norm] = true;
        $existingByNorm[$norm][] = $meta;
      }
      if ($sig !== '') {
        $existingSigs[$sig] = true;
        $existingBySig[$sig][] = $meta;
      }

      if (!isset($folderCounts[$bid])) {
        $folderCounts[$bid] = ['Leader' => 0, 'Member' => 0];
      }
      if (strcasecmp($desig, 'leader') === 0) {
        $folderCounts[$bid]['Leader']++;
      } else {
        $folderCounts[$bid]['Member']++;
      }
    }
  }

  if ($hasBatchCol && $hasLeaderCol) {
    $stmt = $conn->prepare(
      "INSERT INTO brgysync_profiles (barangay_id, full_name, norm_name, {$desigCol}, batch_label, listed_by_leader, sex, birth_date, purok)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
  } else {
    $stmt = $conn->prepare(
      "INSERT INTO brgysync_profiles (barangay_id, full_name, norm_name, {$desigCol}, sex, birth_date, purok)
       VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
  }
  if (!$stmt) {
    throw new RuntimeException('Prepare failed: ' . $conn->error);
  }

  $isNameFirstLayout = false;
  foreach ($rows as $r) {
    $c0 = strtolower(clean_cell((string)($r[0] ?? '')));
    $c1 = strtolower(clean_cell((string)($r[1] ?? '')));
    if (str_contains($c0, 'name') && str_contains($c1, 'barangay')) {
      $isNameFirstLayout = true;
      break;
    }
    if ($c0 === 'barangay' && str_contains($c1, 'name')) {
      $isNameFirstLayout = false;
      break;
    }
    $k0 = brgy_lookup_key($c0);
    $k1 = brgy_lookup_key($c1);
    if ($k1 !== '' && isset($barangayMap[$k1]) && ($k0 === '' || !isset($barangayMap[$k0]))) {
      $isNameFirstLayout = true;
      break;
    }
  }

  $imported = [];
  $duplicates = [];
  $importedCount = 0;
  $skippedCount = 0;
  $errors = [];

  foreach ($rows as $idx => $cols) {
    $lineNo = $idx + 1;
    $c0 = strtolower(clean_cell((string)($cols[0] ?? '')));
    $c1 = strtolower(clean_cell((string)($cols[1] ?? '')));
    $nonEmptyCount = count(array_filter($cols, static fn($v) => clean_cell((string)$v) !== ''));

    if (
      (str_contains($c0, 'barangay') && str_contains($c1, 'name')) ||
      (str_contains($c0, 'name') && str_contains($c1, 'barangay')) ||
      ($idx === 0 && $nonEmptyCount === 1)
    ) {
      continue;
    }

    if ($isNameFirstLayout) {
      $fullName = clean_cell((string)($cols[0] ?? ''));
      $brgyName = clean_cell((string)($cols[1] ?? ''));
      $sex = normalize_sex((string)($cols[2] ?? ''));
      $designation = 'Member';
      $birthDate = null;
      $purok = '';
    } else {
      $brgyName = clean_cell((string)($cols[0] ?? ''));
      $fullName = clean_cell((string)($cols[1] ?? ''));
      $designation = ucfirst(strtolower(clean_cell((string)($cols[2] ?? 'Member'))));
      if (!in_array($designation, ['Leader', 'Member'], true)) {
        $designation = 'Member';
      }
      $sex = normalize_sex((string)($cols[3] ?? ''));
      $birthDate = clean_cell((string)($cols[4] ?? ''));
      $birthDate = $birthDate !== '' ? substr($birthDate, 0, 10) : null;
      $purok = clean_cell((string)($cols[5] ?? ''));
    }

    $bid = $barangayMap[strtolower($brgyName)] ?? ($barangayMap[brgy_lookup_key($brgyName)] ?? 0);
    if ($bid <= 0 || $fullName === '') {
      $errors[] = "Row {$lineNo}: missing valid barangay or full name (brgy=\"{$brgyName}\", name=\"{$fullName}\").";
      continue;
    }

    $norm = norm_name_key($fullName);
    $sig = name_sig_key($fullName);

    if (isset($existingNorms[$norm])) {
      $skippedCount++;
      $matches = $existingByNorm[$norm] ?? [];
      $holders = array_map(
        static fn($m) => "{$m['barangay_name']} · {$m['batch_label']} (Leader: {$m['leader_name']})",
        $matches
      );
      $duplicates[] = [
        'line' => $lineNo,
        'type' => 'exact',
        'full_name' => $fullName,
        'barangay_name' => $brgyName,
        'batch_label' => $batchLabel,
        'matches' => $matches,
      ];
      $errors[] = "Row {$lineNo}: duplicate {$fullName} — already under " . implode(', ', $holders) . '.';
      continue;
    }

    if (!$allowNearDup && $sig !== '' && isset($existingSigs[$sig])) {
      $skippedCount++;
      $matches = $existingBySig[$sig] ?? [];
      $holders = array_map(
        static fn($m) => "{$m['barangay_name']} · {$m['batch_label']} (Leader: {$m['leader_name']})",
        $matches
      );
      $duplicates[] = [
        'line' => $lineNo,
        'type' => 'near',
        'full_name' => $fullName,
        'barangay_name' => $brgyName,
        'batch_label' => $batchLabel,
        'matches' => $matches,
      ];
      $errors[] = "Row {$lineNo}: near-duplicate {$fullName} — matches " . implode(', ', $holders) . '.';
      continue;
    }

    $currentMembers = $folderCounts[$bid]['Member'] ?? 0;
    if ($designation === 'Member' && $currentMembers >= 15) {
      $skippedCount++;
      $errors[] = "Row {$lineNo}: folder capacity (15 members) reached for {$brgyName}.";
      continue;
    }

    $rowLeader = $batchLeader !== ''
      ? $batchLeader
      : ($designation === 'Leader' ? $fullName : ($leadersByBarangay[$bid] ?? 'Unassigned'));

    if ($hasBatchCol && $hasLeaderCol) {
      $stmt->bind_param('issssssss', $bid, $fullName, $norm, $designation, $batchLabel, $rowLeader, $sex, $birthDate, $purok);
    } else {
      $stmt->bind_param('issssss', $bid, $fullName, $norm, $designation, $sex, $birthDate, $purok);
    }

    if (!$stmt->execute()) {
      if ($conn->errno === 1062) {
        $skippedCount++;
        continue;
      }
      $errors[] = "Row {$lineNo}: DB error ({$conn->error}).";
      continue;
    }

    $meta = [
      'barangay_id' => $bid,
      'barangay_name' => $barangayNames[$bid] ?? $brgyName,
      'batch_label' => $batchLabel,
      'full_name' => $fullName,
      'designation' => $designation,
      'leader_name' => $rowLeader,
    ];
    $existingNorms[$norm] = true;
    $existingByNorm[$norm][] = $meta;
    if ($sig !== '') {
      $existingSigs[$sig] = true;
      $existingBySig[$sig][] = $meta;
    }
    if (!isset($folderCounts[$bid])) {
      $folderCounts[$bid] = ['Leader' => 0, 'Member' => 0];
    }
    $folderCounts[$bid][$designation] = ($folderCounts[$bid][$designation] ?? 0) + 1;

    $importedCount++;
    $imported[] = ['full_name' => $fullName, 'barangay_id' => $bid, 'batch_label' => $batchLabel];
  }

  $stmt->close();

  ob_end_clean();
  echo json_encode([
    'ok' => true,
    'imported_count' => $importedCount,
    'skipped_count' => $skippedCount,
    'imported' => $imported,
    'duplicates' => $duplicates,
    'errors' => $errors,
  ]);
} catch (Throwable $e) {
  while (ob_get_level() > 0) {
    ob_end_clean();
  }
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}