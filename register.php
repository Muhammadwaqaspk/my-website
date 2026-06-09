<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => []];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request';
    echo json_encode($response);
    exit;
}

// Get data
$full_name = clean($_POST['full_name'] ?? '');
$email = clean($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$phone = clean($_POST['phone'] ?? '');
$age = intval($_POST['age'] ?? 0);
$gender = clean($_POST['gender'] ?? '');
$city = clean($_POST['city'] ?? '');
$address = clean($_POST['address'] ?? '');
$issue_type = clean($_POST['issue_category'] ?? '');
$issue_description = clean($_POST['issue_description'] ?? '');
$emergency_contact_name = clean($_POST['emergency_contact_name'] ?? '');
$emergency_contact_phone = clean($_POST['emergency_contact_phone'] ?? '');

// Validation
if (empty($full_name) || empty($email) || empty($password)) {
    $response['message'] = 'Please fill all required fields';
    echo json_encode($response);
    exit;
}

if ($password !== $confirm_password) {
    $response['message'] = 'Passwords do not match';
    echo json_encode($response);
    exit;
}

$db = getDB();

// Check email exists
$check = $db->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $response['message'] = 'Email already registered';
    echo json_encode($response);
    exit;
}

// Hash password
$hash = password_hash($password, PASSWORD_BCRYPT);

// Insert user
$stmt = $db->prepare("INSERT INTO users (full_name, email, password, phone, age, gender, city, address, issue_type, issue_description, emergency_contact_name, emergency_contact_phone, status, assigned_ngo_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NULL)");
$stmt->bind_param("ssssisssssss", $full_name, $email, $hash, $phone, $age, $gender, $city, $address, $issue_type, $issue_description, $emergency_contact_name, $emergency_contact_phone);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    $case_number = 'CASE-' . date('Y') . '-' . str_pad($user_id, 5, '0', STR_PAD_LEFT);
    
    // Create case
    $case_stmt = $db->prepare("INSERT INTO cases (case_number, user_id, case_type, status, notes) VALUES (?, ?, ?, 'pending', ?)");
    $notes = "Issue: $issue_type, City: $city";
    $case_stmt->bind_param("siss", $case_number, $user_id, $issue_type, $notes);
    $case_stmt->execute();
    $case_id = $case_stmt->insert_id;
    
    // AUTO ASSIGN NGO
    $ngo_id = autoConnectNGO($case_id, $issue_type, $city);
    
    $response['success'] = true;
    $response['message'] = 'Registration successful! Case: ' . $case_number;
    $response['data'] = ['redirect' => 'login.html', 'case_number' => $case_number];
} else {
    $response['message'] = 'Registration failed: ' . $db->error;
}

echo json_encode($response);
?>