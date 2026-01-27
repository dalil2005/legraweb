<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get warehouse admin's assigned warehouse
$warehouse_id = getWarehouseAdminWarehouseId($db, $_SESSION['user_id']);

if (!$warehouse_id) {
    echo "<div class='alert alert-danger'>No warehouse assigned to you. Please contact system administrator.</div>";
    require_once 'includes/footer.php';
    exit();
}

// Get warehouse details
$stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Get statistics for this warehouse
$stats = [];

// Today's appointments
$stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE warehouse_id = ? AND DATE(scheduled_date) = CURDATE()");
$stmt->execute([$warehouse_id]);
$stats['today_appointments'] = $stmt->fetch()['total'];

// Pending appointments
$stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE warehouse_id = ? AND status = 'PENDING'");
$stmt->execute([$warehouse_id]);
$stats['pending_appointments'] = $stmt->fetch()['total'];

// This week's appointments
$stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE warehouse_id = ? AND YEARWEEK(scheduled_date) = YEARWEEK(CURDATE())");
$stmt->execute([$warehouse_id]);
$stats['week_appointments'] = $stmt->fetch()['total'];

// Capacity utilization
$capacity_percent = $warehouse['total_capacity'] > 0 ? ($warehouse['occupied_capacity'] / $warehouse['total_capacity']) * 100 : 0;

// Recent appointments
$stmt = $db->prepare("
    SELECT a.*, u.full_name as farmer_name, z.zone_code
    FROM appointments a 
    JOIN users u ON a.farmer_id = u.id 
    LEFT JOIN warehouse_zones z ON a.zone_id = z.id 
    WHERE a.warehouse_id = ? 
    ORDER BY a.scheduled_date DESC 
    LIMIT 10
");
$stmt->execute([$warehouse_id]);
$recent_appointments = $stmt->fetchAll();

// Recent deliveries
$stmt = $db->prepare("
    SELECT d.*, a.appointment_uuid, u.full_name as farmer_name, z.zone_code
    FROM deliveries d
    JOIN appointments a ON d.appointment_id = a.id
    JOIN users u ON a.farmer_id = u.id
    LEFT JOIN warehouse_zones z ON a.zone_id = z.id
    WHERE a.warehouse_id = ?
    ORDER BY d.delivered_at DESC
    LIMIT 5
");
$stmt->execute([$warehouse_id]);
$recent_deliveries = $stmt->fetchAll();
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Dashboard</h1>
        <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($warehouse['name']); ?></span>
    </div>
    
    <!-- Warehouse Info Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Warehouse Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($warehouse['location']); ?></p>
                    <p><strong>Total Capacity:</strong> <?php echo number_format($warehouse['total_capacity'], 2); ?> tons</p>
                    <p><strong>Occupied Capacity:</strong> <?php echo number_format($warehouse['occupied_capacity'], 2); ?> tons</p>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Capacity Utilization:</strong>
                        <div class="progress mt-2" style="height: 25px;">
                            <div class="progress-bar 
                                <?php echo $capacity_percent > 90 ? 'bg-danger' : ($capacity_percent > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                role="progressbar" 
                                style="width: <?php echo min($capacity_percent, 100); ?>%"
                                aria-valuenow="<?php echo $capacity_percent; ?>" 
                                aria-valuemin="0" 
                                aria-valuemax="100">
                                <?php echo number_format($capacity_percent, 1); ?>%
                            </div>
                        </div>
                        <small class="text-muted">
                            <?php echo number_format($warehouse['occupied_capacity'], 2); ?> / <?php echo number_format($warehouse['total_capacity'], 2); ?> tons
                        </small>
                    </div>
                    <p><strong>Available:</strong> <?php echo number_format($warehouse['total_capacity'] - $warehouse['occupied_capacity'], 2); ?> tons</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Today's Appointments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['today_appointments']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-day fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Appointments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pending_appointments']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-clock-history fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                This Week's Appointments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['week_appointments']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-week fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Capacity Available</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($warehouse['total_capacity'] - $warehouse['occupied_capacity'], 2); ?> tons
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-box-seam fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Recent Appointments -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Appointments</h6>
                    <a href="appointments/index.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Farmer</th>
                                    <th>Grain Type</th>
                                    <th>Quantity</th>
                                    <th>Scheduled Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($appointment['farmer_name']); ?></td>
                                    <td><span class="badge bg-info"><?php echo $appointment['grain_type']; ?></span></td>
                                    <td><?php echo $appointment['expected_quantity']; ?> kg</td>
                                    <td><?php echo date('M d, Y H:i', strtotime($appointment['scheduled_date'])); ?></td>
                                    <td>
                                        <?php 
                                        $status_badge = [
                                            'PENDING' => 'warning',
                                            'CONFIRMED' => 'primary',
                                            'COMPLETED' => 'success',
                                            'CANCELLED' => 'danger',
                                            'MISSED' => 'secondary'
                                        ];
                                        $badge = $status_badge[$appointment['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $badge; ?>"><?php echo $appointment['status']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($appointment['status'] == 'CONFIRMED'): ?>
                                        <a href="deliveries/record.php?id=<?php echo $appointment['id']; ?>" 
                                           class="btn btn-sm btn-success">Record Delivery</a>
                                        <?php elseif ($appointment['status'] == 'PENDING'): ?>
                                        <a href="appointments/confirm.php?id=<?php echo $appointment['id']; ?>" 
                                           class="btn btn-sm btn-primary">Confirm</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Deliveries -->
        <div class="col-lg-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Deliveries</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_deliveries)): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-truck fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No recent deliveries</p>
                    </div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_deliveries as $delivery): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($delivery['farmer_name']); ?></h6>
                                <small><?php echo date('H:i', strtotime($delivery['delivered_at'])); ?></small>
                            </div>
                            <p class="mb-1">
                                <strong><?php echo $delivery['actual_quantity']; ?> kg</strong> delivered
                                <?php if ($delivery['quality_rating']): ?>
                                    <span class="badge bg-warning ms-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi bi-star<?php echo $i <= $delivery['quality_rating'] ? '-fill' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </span>
                                <?php endif; ?>
                            </p>
                            <small class="text-muted">
                                Zone: <?php echo $delivery['zone_code'] ?: 'Not assigned'; ?> | 
                                Condition: <?php echo $delivery['grain_condition']; ?>
                            </small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>