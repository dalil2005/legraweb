<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

$appointment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';

if ($appointment_id > 0 && !empty($status)) {
    $stmt = $db->prepare("UPDATE appointments SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $appointment_id]);
    
    // If cancelled or rejected, free up any assigned zone capacity
    if ($status == 'CANCELLED' || $status == 'REJECTED') {
        // Get appointment details
        $stmt = $db->prepare("SELECT zone_id, expected_quantity FROM appointments WHERE id = ?");
        $stmt->execute([$appointment_id]);
        $appointment = $stmt->fetch();
        
        if ($appointment && $appointment['zone_id']) {
            // Reduce zone load
            $update = $db->prepare("UPDATE warehouse_zones SET current_load = current_load - ? WHERE id = ?");
            $update->execute([$appointment['expected_quantity'], $appointment['zone_id']]);
        }
    }
    
    // If marked as missed, add to violations
    if ($status == 'MISSED') {
        $stmt = $db->prepare("SELECT farmer_id FROM appointments WHERE id = ?");
        $stmt->execute([$appointment_id]);
        $appointment = $stmt->fetch();
        
        if ($appointment) {
            $insert = $db->prepare("INSERT INTO appointment_violations (appointment_id, farmer_id, violation_type, violation_date) 
                                   VALUES (?, ?, 'MISSED', NOW())");
            $insert->execute([$appointment_id, $appointment['farmer_id']]);
            
            // Update farmer's missed appointments count
            $update = $db->prepare("UPDATE users SET missed_appointments = missed_appointments + 1 WHERE id = ?");
            $update->execute([$appointment['farmer_id']]);
            
            // Check if farmer should be suspended (3+ missed appointments)
            $check = $db->prepare("SELECT missed_appointments FROM users WHERE id = ?");
            $check->execute([$appointment['farmer_id']]);
            $farmer = $check->fetch();
            
            if ($farmer['missed_appointments'] >= 3) {
                $suspend = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
                $suspend->execute([$appointment['farmer_id']]);
            }
        }
    }
}

header("Location: index.php");
exit();
?>