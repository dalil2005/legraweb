<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

$appointment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($appointment_id > 0) {
    $stmt = $db->prepare("UPDATE appointments SET status = 'MISSED' WHERE id = ?");
    $stmt->execute([$appointment_id]);
    $_SESSION['success'] = "Appointment marked as missed!";
}

header("Location: index.php");
exit();
?>