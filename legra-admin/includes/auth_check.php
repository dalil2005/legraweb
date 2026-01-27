<?php
// auth_check.php - Updated for Warehouse Admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define constants if not already defined
if (!defined('SESSION_TIMEOUT')) {
    define('SESSION_TIMEOUT', 3600);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

// Check if user is system admin
function isSystemAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'system_admin';
}

// Check if user is warehouse admin
function isWarehouseAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'warehouse_admin';
}

// Get warehouse admin's assigned warehouse ID
function getWarehouseAdminWarehouseId($db, $user_id) {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result ? $result['id'] : null;
}

// Check session timeout
if (isLoggedIn()) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        // Session expired
        session_unset();
        session_destroy();
        header("Location: ../index.php?error=session_expired");
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// Redirect to login if not authenticated (except for login/register pages)
$public_pages = ['index.php', 'register.php', 'logout.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $public_pages) && !isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

// Redirect warehouse admins away from system admin pages
if (isWarehouseAdmin()) {
    $restricted_pages = ['admins/manage.php'];
    if (in_array($current_page, $restricted_pages)) {
        header("Location: ../dashboard.php");
        exit();
    }
}
?>