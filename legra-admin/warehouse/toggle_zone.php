<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

// Only warehouse admins can access this page
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'warehouse_admin') {
    header("Location: ../dashboard.php");
    exit();
}

$zone_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$status = isset($_GET['status']) ? intval($_GET['status']) : 0;

if ($zone_id > 0) {
    // Get warehouse ID for verification
    $warehouse_id = null;
    if (isset($_SESSION['warehouse_id'])) {
        $warehouse_id = $_SESSION['warehouse_id'];
    } else {
        $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        if ($result) {
            $warehouse_id = $result['id'];
            $_SESSION['warehouse_id'] = $warehouse_id;
        }
    }
    
    if ($warehouse_id) {
        // Verify zone belongs to warehouse admin's warehouse
        $stmt = $db->prepare("UPDATE warehouse_zones SET is_active = ?, updated_at = NOW() WHERE id = ? AND warehouse_id = ?");
        $stmt->execute([$status, $zone_id, $warehouse_id]);
    }
}

header("Location: manage.php");
exit();
?>