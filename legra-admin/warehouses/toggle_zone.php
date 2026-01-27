<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

$zone_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$status = isset($_GET['status']) ? intval($_GET['status']) : 0;
$warehouse_id = isset($_GET['warehouse_id']) ? intval($_GET['warehouse_id']) : 0;

if ($zone_id > 0) {
    $stmt = $db->prepare("UPDATE warehouse_zones SET is_active = ? WHERE id = ?");
    $stmt->execute([$status, $zone_id]);
}

header("Location: capacity.php?id=" . $warehouse_id);
exit();
?>