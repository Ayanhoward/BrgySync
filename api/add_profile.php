<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '[]', true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = (string)($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
    exit;
}

function normalize_batch_label(string $label): string {
    $trimmed = trim($label);
    if ($trimmed === '') {
        return 'Batch 1';
    }
    if (preg_match('/^batch\s*0*(\d+)$/i', $trimmed, $m)) {
        return 'Batch ' . (int)$m[1];
    }
    return $trimmed;
}

function extract_batch_number(string $label): int {
    if (preg_match('/(\d+)/', $label, $m)) {
        return max(1, (int)$m[1]);
    }
    return 1;
}

function normalize_person_name(string $name): string {
    $s = mb_strtolower(trim($name), 'UTF-8');
    $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return trim((string)$s);
}

$barangayId = (int)($data['barangay_id'] ?? 0);
$fullName = trim((string)($data['full_name'] ?? ''));
$designation = trim((string)($data['designation'] ?? ($data['role'] ?? 'Member')));
$batchLabel = normalize_batch_label((string)($data['batch_label'] ?? 'Batch 1'));
$sex = trim((string)($data['sex'] ?? ''));
$birthDateRaw = trim((string)($data['birth_date'] ?? ''));
$birthDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDateRaw) ? $birthDateRaw : null;
$purok = trim((string)($data['purok'] ?? ''));
$allowNearDup = !empty($data['allow_near_duplicate']);

if ($barangayId <= 0 || $fullName === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Barangay and full name are required.']);
    exit;
}

$roleValue = (strcasecmp($designation, 'Leader') === 0) ? 'leader' : 'member';
$designationValue = ($roleValue === 'leader') ? 'Leader' : 'Member';

$cols = [];
$colRes = $conn->query('SHOW COLUMNS FROM brgysync_profiles');
if ($colRes) {
    while ($c = $colRes->fetch_assoc()) {
        $cols[] = $c['Field'];
    }
}
$hasDesignation = in_array('designation', $cols, true);
$hasRole = in_array('role', $cols, true);
$hasBatchLabel = in_array('batch_label', $cols, true);
$hasListedByLeader = in_array('listed_by_leader', $cols, true);
$hasNormName = in_array('norm_name', $cols, true);

$roleCheckExpr = ($hasRole && $hasDesignation)
    ? "COALESCE(NULLIF(TRIM(designation), ''), NULLIF(TRIM(role), ''), '')"
    : ($hasDesignation ? 'designation' : ($hasRole ? 'role' : "''"));

$normName = normalize_person_name($fullName);

$selectFields = ['id', 'barangay_id', 'full_name'];
$selectFields[] = "{$roleCheckExpr} AS role";
$selectFields[] = $hasBatchLabel ? 'batch_label' : "'Batch 1' AS batch_label";
$selectFields[] = $hasListedByLeader ? 'listed_by_leader' : "'' AS listed_by_leader";

$dupSql = 'SELECT ' . implode(', ', $selectFields) . ' FROM brgysync_profiles';
$dupRes = $conn->query($dupSql);
$matchedDup = null;

if ($dupRes) {
    while ($row = $dupRes->fetch_assoc()) {
        $existingNorm = normalize_person_name((string)($row['full_name'] ?? ''));
        if ($existingNorm !== '' && $existingNorm === $normName) {
            $matchedDup = $row;
            break;
        }
    }
}

if ($matchedDup !== null && !$allowNearDup) {
    $dupBarangayId = (int)$matchedDup['barangay_id'];
    $dupBatch = normalize_batch_label((string)($matchedDup['batch_label'] ?? 'Batch 1'));
    $dupBatchNum = extract_batch_number($dupBatch);

    $brgyName = 'Folder';
    $bStmt = $conn->prepare('SELECT name FROM barangays WHERE id = ? LIMIT 1');
    if ($bStmt) {
        $bStmt->bind_param('i', $dupBarangayId);
        $bStmt->execute();
        $bRow = $bStmt->get_result()->fetch_assoc();
        if ($bRow && !empty($bRow['name'])) {
            $brgyName = (string)$bRow['name'];
        }
    }

    $leaderName = '';
    $batchCol = $hasBatchLabel ? 'batch_label' : "'Batch 1'";
    $listedCol = $hasListedByLeader ? 'listed_by_leader' : "''";

    $lStmt = $conn->prepare(
        "SELECT full_name, {$roleCheckExpr} AS role_val, {$batchCol} AS batch_val, {$listedCol} AS listed_val
         FROM brgysync_profiles
         WHERE barangay_id = ?
         ORDER BY id ASC"
    );

    $exactBatchLeader = '';
    $batch1Leader = '';
    $exactBatchListed = '';
    $batch1Listed = '';

    if ($lStmt) {
        $lStmt->bind_param('i', $dupBarangayId);
        $lStmt->execute();
        $lRes = $lStmt->get_result();
        while ($r = $lRes->fetch_assoc()) {
            $rName = trim((string)($r['full_name'] ?? ''));
            $rRole = strtolower(trim((string)($r['role_val'] ?? '')));
            $rBatch = normalize_batch_label((string)($r['batch_val'] ?? 'Batch 1'));
            $rNum = extract_batch_number($rBatch);
            $rListed = trim((string)($r['listed_val'] ?? ''));

            if ($rRole === 'leader' && $rName !== '') {
                if ($rNum === $dupBatchNum && $exactBatchLeader === '') {
                    $exactBatchLeader = $rName;
                }
                if ($rNum === 1 && $batch1Leader === '') {
                    $batch1Leader = $rName;
                }
            }

            if ($rListed !== '' && strcasecmp($rListed, 'Unassigned') !== 0) {
                if ($rNum === $dupBatchNum && $exactBatchListed === '') {
                    $exactBatchListed = $rListed;
                }
                if ($rNum === 1 && $batch1Listed === '') {
                    $batch1Listed = $rListed;
                }
            }
        }
    }

    $dupListed = trim((string)($matchedDup['listed_by_leader'] ?? ''));

    if ($exactBatchLeader !== '') {
        $leaderName = $exactBatchLeader;
    } elseif ($dupBatchNum === 1 && $batch1Leader !== '') {
        $leaderName = $batch1Leader;
    } elseif ($dupBatchNum === 1 && $batch1Listed !== '') {
        $leaderName = $batch1Listed;
    } elseif ($dupListed !== '' && strcasecmp($dupListed, 'Unassigned') !== 0 && extract_batch_number($dupBatch) === $dupBatchNum) {
        $leaderName = $dupListed;
    } elseif ($exactBatchListed !== '') {
        $leaderName = $exactBatchListed;
    } else {
        $leaderName = 'Unassigned';
    }

    http_response_code(409);
    echo json_encode([
        'ok' => false,
        'duplicate' => true,
        'error' => sprintf(
            'Duplicate blocked: "%s" is already recorded in %s (%s) under Leader: %s.',
            $matchedDup['full_name'],
            $brgyName,
            $dupBatch,
            $leaderName
        ),
        'barangay_name' => $brgyName,
        'batch_label' => $dupBatch,
        'leader_name' => $leaderName,
    ]);
    exit;
}

$listedByLeaderValue = '';
if ($hasListedByLeader) {
    if ($roleValue === 'leader') {
        $listedByLeaderValue = $fullName;
    } else {
        $targetBatchNum = extract_batch_number($batchLabel);
        $batchCol = $hasBatchLabel ? 'batch_label' : "'Batch 1'";
        $findLeader = $conn->prepare(
            "SELECT full_name, {$batchCol} AS batch_val
             FROM brgysync_profiles
             WHERE barangay_id = ? AND LOWER({$roleCheckExpr}) = 'leader'
             ORDER BY id ASC"
        );
        if ($findLeader) {
            $findLeader->bind_param('i', $barangayId);
            $findLeader->execute();
            $fRes = $findLeader->get_result();
            while ($fr = $fRes->fetch_assoc()) {
                $fBatch = normalize_batch_label((string)($fr['batch_val'] ?? 'Batch 1'));
                if (extract_batch_number($fBatch) === $targetBatchNum) {
                    $listedByLeaderValue = trim((string)($fr['full_name'] ?? ''));
                    break;
                }
            }
        }
        if ($listedByLeaderValue === '') {
            $listedByLeaderValue = 'Unassigned';
        }
    }
}

$insertCols = ['barangay_id', 'full_name', 'sex', 'birth_date', 'purok'];
$placeholders = ['?', '?', '?', '?', '?'];
$types = 'issss';
$params = [$barangayId, $fullName, $sex, $birthDate, $purok];

if ($hasDesignation) {
    $insertCols[] = 'designation';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $designationValue;
}
if ($hasRole) {
    $insertCols[] = 'role';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $roleValue;
}
if ($hasBatchLabel) {
    $insertCols[] = 'batch_label';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $batchLabel;
}
if ($hasListedByLeader) {
    $insertCols[] = 'listed_by_leader';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $listedByLeaderValue;
}
if ($hasNormName) {
    $insertCols[] = 'norm_name';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $normName;
}

$sql = 'INSERT INTO brgysync_profiles (' . implode(', ', $insertCols) . ') VALUES (' . implode(', ', $placeholders) . ')';
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to prepare insert statement.']);
    exit;
}

$stmt->bind_param($types, ...$params);

try {
    $ok = $stmt->execute();
} catch (mysqli_sql_exception $e) {
    if ((int)$e->getCode() === 1062) {
        http_response_code(409);
        echo json_encode([
            'ok' => false,
            'duplicate' => true,
            'error' => sprintf('Duplicate blocked: "%s" already exists in the registry.', $fullName),
        ]);
        exit;
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to save resident profile: ' . $e->getMessage()]);
    exit;
}

if (!$ok) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to save resident profile: ' . $stmt->error]);
    exit;
}

$newId = (int)$conn->insert_id;

if ($roleValue === 'leader' && $hasListedByLeader && $hasBatchLabel) {
    $targetBatchNum = extract_batch_number($batchLabel);
    $syncStmt = $conn->prepare(
        "SELECT id, batch_label
         FROM brgysync_profiles
         WHERE barangay_id = ? AND LOWER({$roleCheckExpr}) <> 'leader'"
    );
    if ($syncStmt) {
        $syncStmt->bind_param('i', $barangayId);
        $syncStmt->execute();
        $sRes = $syncStmt->get_result();
        $updStmt = $conn->prepare('UPDATE brgysync_profiles SET listed_by_leader = ? WHERE id = ?');
        while ($sr = $sRes->fetch_assoc()) {
            $sBatch = normalize_batch_label((string)($sr['batch_label'] ?? 'Batch 1'));
            if (extract_batch_number($sBatch) === $targetBatchNum && $updStmt) {
                $sid = (int)$sr['id'];
                $updStmt->bind_param('si', $fullName, $sid);
                $updStmt->execute();
            }
        }
    }
}

echo json_encode([
    'ok' => true,
    'id' => $newId,
    'batch_label' => $batchLabel,
    'listed_by_leader' => $listedByLeaderValue,
]);