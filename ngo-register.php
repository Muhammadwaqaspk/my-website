<?php
// =====================================================
// Heal2Rise Book - NGO Registration API
// =====================================================
require_once '../includes/config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => []];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

// Get form data
$organization_name = clean($_POST['organization_name'] ?? '');
$registration_number = clean($_POST['registration_number'] ?? '');
$email = clean($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$phone = clean($_POST['phone'] ?? '');
$website = clean($_POST['website'] ?? '');
$address = clean($_POST['address'] ?? '');
$city = clean($_POST['city'] ?? '');
$description = clean($_POST['description'] ?? '');
$services = isset($_POST['services']) ? implode(', ', $_POST['services']) : '';

// Validation
if (empty($organization_name) || empty($email) || empty($password) || empty($registration_number)) {
    $response['message'] = 'Please fill in all required fields';
    echo json_encode($response);
    exit;
}

if ($password !== $confirm_password) {
    $response['message'] = 'Passwords do not match';
    echo json_encode($response);
    exit;
}

if (strlen($password) < 8) {
    $response['message'] = 'Password must be at least 8 characters long';
    echo json_encode($response);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'Please enter a valid email address';
    echo json_encode($response);
    exit;
}

$db = getDB();

// Check if email already exists
$check = $db->prepare("SELECT id FROM ngos WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $response['message'] = 'Email already registered. Please login instead.';
    echo json_encode($response);
    exit;
}

// Check registration number
$check2 = $db->prepare("SELECT id FROM ngos WHERE registration_number = ?");
$check2->bind_param("s", $registration_number);
$check2->execute();
if ($check2->get_result()->num_rows > 0) {
    $response['message'] = 'Registration number already exists.';
    echo json_encode($response);
    exit;
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Insert NGO (status = pending, needs admin approval)
$stmt = $db->prepare("INSERT INTO ngos (organization_name, registration_number, email, password, phone, website, address, city, description, services, status, total_cases, active_cases, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 0, NOW())");
$stmt->bind_param("ssssssssss", $organization_name, $registration_number, $email, $hashed_password, $phone, $website, $address, $city, $description, $services);

if ($stmt->execute()) {
    $ngo_id = $stmt->insert_id;

    $response['success'] = true;
    $response['message'] = 'NGO registration successful! Your application is pending admin approval. You will be notified via email once approved.';
    $response['data'] = [
        'redirect' => 'login.html',
        'ngo_id' => $ngo_id
    ];
} else {
    $response['message'] = 'Registration failed: ' . $db->error;
}

echo json_encode($response);
