<?php
// user_auth_check.php - Session validation for user portal
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: user_login.php");
    exit();
}

// Set session timeout (30 minutes)
$timeout_duration = 1800;

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: user_login.php?timeout=1");
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time();

// Helper function to check role access
function checkRoleAccess($allowed_roles) {
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        header("Location: user_dashboard.php?error=access_denied");
        exit();
    }
}

// Helper function to log activity
function logActivity($conn, $action, $table_affected = null, $record_id = null, $details = null) {
    $user_id = $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, table_affected, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $user_id, $action, $table_affected, $record_id, $details, $ip_address);
    $stmt->execute();
    $stmt->close();
}
?>