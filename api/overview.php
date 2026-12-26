<?php
require_once __DIR__ . '/../config/db.php';
require_api_auth();
header('Content-Type: application/json');

$q = strtolower(trim($_GET['q'] ?? ''));
$barangays = $conn->query('SELECT id, name FROM barangays ORDER BY name ASC')->fetch_all(MYSQLI_ASSOC);

$sql = 'SELECT bp.id, bp.barangay_id, b.name AS barangay_name, bp.role, bp.full_name,
               bp.sex, bp.birth_date, bp.purok, bp.household_no, bp.contact_no, bp.encoded_by
        FROM brgysync_profiles bp
        JOIN barangays b ON b.id = bp.barangay_id
        ORDER BY CASE bp.role WHEN "leader" THEN 0 ELSE 1 END, bp.full_name ASC';
$profiles = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

if ($q !== '') {
    $profiles = array_values(array_filter($profiles, function ($p) use ($q) {
        return str_contains(strtolower($p['full_name']), $q)
            || str_contains(strtolower($p['purok']), $q)
            || str_contains(strtolower($p['household_no']), $q)
            || str_contains(strtolower($p['barangay_name']), $q);
    }));
}

echo json_encode(['barangays' => $barangays, 'profiles' => $profiles]);