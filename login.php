<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => []];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request';
    echo json_encode($response);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$type = trim($_POST['user_type'] ?? 'user');

if (empty($email) || empty($password)) {
    $response['message'] = 'Enter email and password';
    echo json_encode($response);
    exit;
}

$db = getDB();

// ADMIN LOGIN
if ($type === 'admin') {
    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_type'] = 'admin';
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        
        $response['success'] = true;
        $response['data'] = ['redirect' => 'admin-dashboard.php', 'user_type' => 'admin'];
    } else {
        $response['message'] = 'Invalid admin credentials';
    }
}
// NGO LOGIN
elseif ($type === 'ngo') {
    $stmt = $db->prepare("SELECT * FROM ngos WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $ngo = $stmt->get_result()->fetch_assoc();
    
    if ($ngo && password_verify($password, $ngo['password'])) {
        if ($ngo['status'] !== 'approved') {
            $response['message'] = 'NGO pending approval';
        } else {
            $_SESSION['user_id'] = $ngo['id'];
            $_SESSION['user_type'] = 'ngo';
            $_SESSION['ngo_id'] = $ngo['id'];
            
            $response['success'] = true;
            $response['data'] = ['redirect' => 'ngo-dashboard.php', 'user_type' => 'ngo'];
        }
    } else {
        $response['message'] = 'Invalid NGO credentials';
    }
}
// USER LOGIN
else {
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'pending') {
            $response['message'] = 'Account pending approval';
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'user';
            $_SESSION['user_name'] = $user['full_name'];
            
            $response['success'] = true;
            $response['data'] = ['redirect' => 'user-dashboard.php', 'user_type' => 'user'];
        }
    } else {
        $response['message'] = 'Invalid user credentials';
    }
}

echo json_encode($response);
?>