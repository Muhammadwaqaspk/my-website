<?php
require_once '../includes/config.php';
requireAdmin();

if (!isset($_GET['id'])) {
    header('Location: ../pages/admin-cases.php');
    exit();
}

$case_id = intval($_GET['id']);
$db = getDB();

// Get case info
$case = $db->query("SELECT * FROM cases WHERE id = $case_id")->fetch_assoc();

if (!$case) {
    header('Location: ../pages/admin-cases.php');
    exit();
}

// Auto-connect to NGO
$result = autoConnectNGO($case_id, $case['issue_type'], $case['city'] ?? 'Karachi');

if ($result) {
    // Success - redirect with success message
    header('Location: ../pages/admin-cases.php?success=assigned');
} else {
    // Failed - redirect with error
    header('Location: ../pages/admin-cases.php?error=no_ngo');
}
exit();
