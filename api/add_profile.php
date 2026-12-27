<?php
require_once __DIR__ . '/../config/db.php';
require_api_auth();
header('Content-Type: application/json; charset=utf-8');

try {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input) || !$input) {
        $input = $_POST;
    }

    $barangayId  = (int)($input['barangay_id'] ?? 0);
    $role        = strtolower(trim((string)($input['role'] ?? 'member'))) === 'leader' ? 'leader' : 'member';
    $fullName    = trim(preg_replace('/\s+/', ' ', (string)($input['full_name'] ?? '')));
    $sex         = trim((string)($input['sex'] ?? ''));
    $birthDate   = trim((string)($input['birth_date'] ?? ''));
    $birthDate   = $birthDate !== '' ? $birthDate : null;
    $purok       = trim((string)($input['purok'] ?? ''));
    $householdNo = trim((string)($input['household_no'] ?? ''));
    $contactNo   = trim((string)($input['contact_no'] ?? ''));
    $batchLabel  = trim(preg_replace('/\s+/', ' ', (string)($input['batch_label'] ?? 'Batch 1')));
    if ($batchLabel === '') {
        $batchLabel = 'Batch 1';
    }
    $listedByLeader = trim(preg_replace('/\s+/', ' ', (string)($input['listed_by_leader'] ?? '')));

    if ($barangayId <= 0 || $fullName === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'alert' => 'Barangay and full name are required.']);
        exit;
    }

    $normName = normalize_name($fullName);

    $dupStmt = $conn->prepare(
        'SELECT bp.barangay_id, bp.full_name, bp.role, bp.batch_label, bp.listed_by_leader, b.name AS barangay_name
         FROM brgysync_profiles bp
         JOIN barangays b ON b.id = bp.barangay_id
         WHERE bp.norm_name = ? LIMIT 1'
    );
    if (!$dupStmt) {
        throw new RuntimeException('dupStmt prepare failed: ' . $conn->error);
    }
    $dupStmt->bind_param('s', $normName);
    $dupStmt->execute();
    $dup = $dupStmt->get_result()->fetch_assoc();

    if ($dup) {
        $dupBarangayId = (int)($dup['barangay_id'] ?? $barangayId);
        $dupBatch = trim((string)($dup['batch_label'] ?? 'Batch 1'));
        if ($dupBatch === '') {
            $dupBatch = 'Batch 1';
        }
        $dupBatchNum = preg_match('/(\d+)/', $dupBatch, $m) ? (int)$m[1] : 1;

        $leaderName = '';
        $lFind = $conn->prepare(
            'SELECT full_name, batch_label FROM brgysync_profiles
             WHERE barangay_id = ? AND LOWER(role) = "leader"
             ORDER BY id ASC'
        );
        if ($lFind) {
            $lFind->bind_param('i', $dupBarangayId);
            $lFind->execute();
            $res = $lFind->get_result();
            $exactBatchLeader = '';
            $batch1Leader = '';
            $firstLeader = '';
            while ($lr = $res->fetch_assoc()) {
                $rowLeader = trim((string)($lr['full_name'] ?? ''));
                if ($rowLeader === '') {
                    continue;
                }
                if ($firstLeader === '') {
                    $firstLeader = $rowLeader;
                }
                $rowBatch = trim((string)($lr['batch_label'] ?? ''));
                $rowNum = preg_match('/(\d+)/', $rowBatch, $rm) ? (int)$rm[1] : 0;
                if ($rowNum === 1 && $batch1Leader === '') {
                    $batch1Leader = $rowLeader;
                }
                if (strcasecmp($rowBatch, $dupBatch) === 0 || ($rowNum > 0 && $rowNum === $dupBatchNum)) {
                    $exactBatchLeader = $rowLeader;
                    break;
                }
            }
            if ($exactBatchLeader !== '') {
                $leaderName = $exactBatchLeader;
            } elseif ($dupBatchNum === 1 && $batch1Leader !== '') {
                $leaderName = $batch1Leader;
            } else {
                $leaderName = trim((string)($dup['listed_by_leader'] ?? ''));
                if ($leaderName === '') {
                    $leaderName = $firstLeader;
                }
            }
        }

        if ($leaderName === '') {
            $leaderName = 'Unassigned';
        }

        http_response_code(409);
        echo json_encode([
            'ok' => false,
            'alert' => "Duplicate blocked: \"{$dup['full_name']}\" is already recorded in {$dup['barangay_name']} ({$dupBatch}) under Leader: {$leaderName}."
        ]);
        exit;
    }

    $currentLeaderName = '';
    $lStmt = $conn->prepare(
        'SELECT id, full_name FROM brgysync_profiles
         WHERE barangay_id = ? AND LOWER(role) = "leader" AND batch_label = ?
         ORDER BY id ASC LIMIT 1'
    );
    if (!$lStmt) {
        throw new RuntimeException('lStmt prepare failed: ' . $conn->error);
    }
    $lStmt->bind_param('is', $barangayId, $batchLabel);
    $lStmt->execute();
    $existingLeaderRow = $lStmt->get_result()->fetch_assoc();

    if ($role === 'leader') {
        if ($existingLeaderRow) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'alert' => "{$batchLabel} already has a leader."]);
            exit;
        }
        $currentLeaderName = $fullName;
    } else {
        $cStmt = $conn->prepare(
            'SELECT COUNT(*) AS cnt FROM brgysync_profiles
             WHERE barangay_id = ? AND LOWER(role) = "member" AND batch_label = ?'
        );
        if (!$cStmt) {
            throw new RuntimeException('cStmt prepare failed: ' . $conn->error);
        }
        $cStmt->bind_param('is', $barangayId, $batchLabel);
        $cStmt->execute();
        $cnt = (int)($cStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
        if ($cnt >= 15) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'alert' => "Maximum of 15 members reached for {$batchLabel}."]);
            exit;
        }
        $currentLeaderName = $listedByLeader !== '' ? $listedByLeader : (string)($existingLeaderRow['full_name'] ?? 'Unassigned');
    }

    $encodedBy = $_SESSION['email'] ?? 'admin@brgysync.local';
    $ins = $conn->prepare(
        'INSERT INTO brgysync_profiles
            (barangay_id, role, batch_label, listed_by_leader, full_name, norm_name, sex, birth_date, purok, household_no, contact_no, encoded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$ins) {
        throw new RuntimeException('ins prepare failed: ' . $conn->error);
    }
    $ins->bind_param(
        'isssssssssss',
        $barangayId,
        $role,
        $batchLabel,
        $currentLeaderName,
        $fullName,
        $normName,
        $sex,
        $birthDate,
        $purok,
        $householdNo,
        $contactNo,
        $encodedBy
    );

    if (!$ins->execute()) {
        if ($conn->errno === 1062) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'alert' => "Duplicate blocked: \"{$fullName}\" already exists."]);
            exit;
        }
        throw new RuntimeException('ins execute failed: ' . $ins->error);
    }

    if ($role === 'leader') {
        $syncSql = 'UPDATE brgysync_profiles
                    SET listed_by_leader = ?
                    WHERE barangay_id = ?
                      AND batch_label = ?
                      AND LOWER(role) = "member"
                      AND (listed_by_leader IS NULL OR TRIM(listed_by_leader) = "" OR LOWER(TRIM(listed_by_leader)) = "unassigned")';
        $syncStmt = $conn->prepare($syncSql);
        if ($syncStmt) {
            $syncStmt->bind_param('sis', $fullName, $barangayId, $batchLabel);
            $syncStmt->execute();
        }
    }

    echo json_encode([
        'ok' => true,
        'message' => "Saved \"{$fullName}\" as {$role} in {$batchLabel} (Leader: {$currentLeaderName})."
    ]);
} catch (Throwable $e) {
    error_log('add_profile.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'alert' => 'Failed to save profile.',
    ]);
}