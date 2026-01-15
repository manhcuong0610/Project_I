<?php
require_once "connection.php";

// 1. Search for semester 'a'
$searchTerm = 'a';
$sql = "SELECT semester_id, semester_name FROM semester WHERE semester_name LIKE ? OR semester_id LIKE ?";
$params = ["%$searchTerm%", "%$searchTerm%"];
$semesters = db_query($sql, $params);

echo "Found " . count($semesters) . " semester(s) matching '$searchTerm':\n";
foreach ($semesters as $sem) {
    echo "- ID: " . $sem['semester_id'] . ", Name: " . $sem['semester_name'] . "\n";

    // Attempt delete
    echo "  Deleting semester " . $sem['semester_id'] . "...\n";

    // Check constraints first (optional, but good practice even if user said delete)
    $check = db_fetch_one("SELECT COUNT(*) as c FROM class WHERE semester_id = ?", [$sem['semester_id']]);
    if ($check['c'] > 0) {
        echo "  FAILED: Cannot delete because it has " . $check['c'] . " classes.\n";
    } else {
        $del = sqlsrv_query($conn, "DELETE FROM semester WHERE semester_id = ?", [$sem['semester_id']]);
        if ($del) {
            echo "  SUCCESS: Deleted.\n";
        } else {
            echo "  ERROR: " . print_r(sqlsrv_errors(), true) . "\n";
        }
    }
}
?>