<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

try {
    // Total warehouses
    $stmt = $db->query("SELECT COUNT(*) as total FROM warehouses");
    $stats['warehouses'] = $stmt->fetch()['total'] ?? 0;

    // Total appointments today
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE DATE(scheduled_date) = CURDATE()");
    $stmt->execute();
    $stats['appointments_today'] = $stmt->fetch()['total'] ?? 0;

    // Pending appointments
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE status = 'PENDING'");
    $stmt->execute();
    $stats['pending_appointments'] = $stmt->fetch()['total'] ?? 0;

    // Total farmers
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'farmer' AND is_active = 1");
    $stmt->execute();
    $stats['active_farmers'] = $stmt->fetch()['total'] ?? 0;

    // Recent appointments
    $stmt = $db->prepare("
        SELECT a.*, u.full_name as farmer_name, w.name as warehouse_name 
        FROM appointments a 
        JOIN users u ON a.farmer_id = u.id 
        JOIN warehouses w ON a.warehouse_id = w.id 
        ORDER BY a.scheduled_date DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_appointments = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Error loading data: " . $e->getMessage();
    $recent_appointments = [];
}
?>

<div class="container-fluid mt-4">
    <h1 class="h2 mb-4">Dashboard</h1>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-warning">
        <?php echo $error; ?>
        <p class="mb-0">Make sure you've run the sample data SQL in phpMyAdmin.</p>
    </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Warehouses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['warehouses']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-building fa-2x text-gray-300"></i>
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
                                Today's Appointments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['appointments_today']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-check fa-2x text-gray-300"></i>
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
                                Active Farmers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['active_farmers']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Appointments -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Recent Appointments</h6>
            <a href="appointments/index.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($recent_appointments)): ?>
            <div class="text-center py-5">
                <i class="bi bi-calendar-x fa-3x text-muted mb-3"></i>
                <h5>No appointments found</h5>
                <p class="text-muted">Add some sample data or create new appointments.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Farmer</th>
                            <th>Warehouse</th>
                            <th>Grain Type</th>
                            <th>Quantity</th>
                            <th>Scheduled Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_appointments as $appointment): ?>
                        <tr>
                            <td><?php echo substr($appointment['appointment_uuid'], 0, 8); ?>...</td>
                            <td><?php echo htmlspecialchars($appointment['farmer_name']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['warehouse_name']); ?></td>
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
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>