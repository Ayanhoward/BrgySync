<?php
require_once __DIR__ . '/../config/db.php';
require_auth();

$barangayId = isset($_GET['barangay_id']) ? (int)$_GET['barangay_id'] : 0;
$sql = 'SELECT b.name AS barangay, bp.role, bp.full_name, bp.sex, bp.birth_date,
               bp.purok, bp.household_no, bp.contact_no, bp.encoded_by
        FROM brgysync_profiles bp
        JOIN barangays b ON b.id = bp.barangay_id';
$params = [];
$types = '';
if ($barangayId > 0) {
    $sql .= ' WHERE bp.barangay_id = ?';
    $params[] = $barangayId;
    $types .= 'i';
}
$sql .= ' ORDER BY b.name ASC, CASE bp.role WHEN "leader" THEN 0 ELSE 1 END, bp.full_name ASC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=brgysync_profiles.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['Barangay', 'Role', 'Full Name', 'Sex', 'Birth Date', 'Purok', 'Household No', 'Contact No', 'Encoded By']);
foreach ($rows as $r) {
    fputcsv($out, array_values($r));
}
fclose($out);