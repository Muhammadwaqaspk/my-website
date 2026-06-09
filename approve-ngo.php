<?php
// =====================================================
// Heal2Rise Book - NGO Approval API (Admin Only)
// =====================================================
require_once '../includes/config.php';
requireAdmin(); // Only admin can access

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

$ngo_id = intval($_GET['id'] ?? 0);
$action = clean($_GET['action'] ?? '');

if ($ngo_id === 0 || !in_array($action, ['approve', 'reject'])) {
    $response['message'] = 'Invalid parameters';
    echo json_encode($response);
    exit;
}

$db = getDB();

if ($action === 'approve') {
    $stmt = $db->prepare("UPDATE ngos SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
    $admin_id = $_SESSION['user_id'];
    $stmt->bind_param("ii", $admin_id, $ngo_id);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'NGO approved successfully!';
    } else {
        $response['message'] = 'Failed to approve NGO: ' . $db->error;
    }
} else {
    $stmt = $db->prepare("UPDATE ngos SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $ngo_id);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'NGO rejected successfully!';
    } else {
        $response['message'] = 'Failed to reject NGO: ' . $db->error;
    }
}

echo json_encode($response);
