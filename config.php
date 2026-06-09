<?php
// =====================================================
// Heal2Rise Book - Configuration File (SECURED)
// =====================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'heal2rise_book');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF Token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Connect to Database
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die("Database Connection Failed: " . $db->connect_error);
        }
        $db->set_charset("utf8mb4");
    }
    return $db;
}

// Helper function to sanitize input
function clean($data) {
    $db = getDB();
    return htmlspecialchars(strip_tags(trim($db->real_escape_string($data))), ENT_QUOTES, 'UTF-8');
}

// CSRF Token validation
function validateCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check user type
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function isNGO() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'ngo';
}

function isUser() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
}

// Auth guard - redirect if not logged in
function requireAuth() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Admin guard
function requireAdmin() {
    requireAuth();
    if (!isAdmin()) {
        header("Location: index.php");
        exit();
    }
}

// NGO guard
function requireNGO() {
    requireAuth();
    if (!isNGO()) {
        header("Location: index.php");
        exit();
    }
}

// User guard
function requireUser() {
    requireAuth();
    if (!isUser()) {
        header("Location: index.php");
        exit();
    }
}

// Redirect function
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Show alert message
function showAlert($type, $message) {
    $colors = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    $color = $colors[$type] ?? 'alert-info';
    return '<div class="alert ' . $color . ' alert-dismissible fade show" role="alert">' . $message . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

// AUTO-CONNECT FUNCTION - Case ko NGO se connect karta hai
function autoConnectNGO($case_id, $category, $city) {
    $db = getDB();

    // Step 1: Same city mein available approved NGO dhoondo
    $stmt = $db->prepare("SELECT id FROM ngos WHERE city = ? AND status = 'approved' ORDER BY active_cases ASC LIMIT 1");
    $stmt->bind_param("s", $city);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($ngo = $result->fetch_assoc()) {
        $ngo_id = $ngo['id'];
    } else {
        // Step 2: Koi bhi approved NGO le lo with least active cases
        $result = $db->query("SELECT id FROM ngos WHERE status = 'approved' ORDER BY active_cases ASC LIMIT 1");
        if ($ngo = $result->fetch_assoc()) {
            $ngo_id = $ngo['id'];
        } else {
            return false; // Koi NGO nahi
        }
    }

    // Step 3: Case ko NGO assign karo (SECURED with prepared statement)
    $stmt = $db->prepare("UPDATE cases SET ngo_id = ?, status = 'assigned', assigned_at = NOW() WHERE id = ?");
    $stmt->bind_param("ii", $ngo_id, $case_id);
    $stmt->execute();

    // Step 4: User ka assigned_ngo_id update karo
    $case_result = $db->query("SELECT user_id FROM cases WHERE id = " . intval($case_id));
    if ($case_data = $case_result->fetch_assoc()) {
        $user_id = $case_data['user_id'];
        $user_stmt = $db->prepare("UPDATE users SET assigned_ngo_id = ?, status = 'active' WHERE id = ?");
        $user_stmt->bind_param("ii", $ngo_id, $user_id);
        $user_stmt->execute();
    }

    // Step 5: NGO ke stats update karo (SECURED)
    $stats_stmt = $db->prepare("UPDATE ngos SET active_cases = active_cases + 1, total_cases = total_cases + 1 WHERE id = ?");
    $stats_stmt->bind_param("i", $ngo_id);
    $stats_stmt->execute();

    return true;
}

// Logout function
function logout() {
    session_unset();
    session_destroy();
    redirect('index.html');
}
