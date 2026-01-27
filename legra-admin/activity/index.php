<?php
// activity/index.php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

// Only warehouse admins can access this page
if (!isWarehouseAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get warehouse admin's assigned warehouse
$warehouse_id = isset($_SESSION['warehouse_id']) ? $_SESSION['warehouse_id'] : null;

// If not in session, get from database
if (!$warehouse_id) {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $warehouse_id = $result ? $result['id'] : null;
    $_SESSION['warehouse_id'] = $warehouse_id;
}

if (!$warehouse_id) {
    echo "<div class='alert alert-danger'>No warehouse assigned to you.</div>";
    require_once '../includes/footer.php';
    exit();
}

// Get warehouse details
$stmt = $db->prepare("SELECT name FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Date range (default: last 7 days)
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-7 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Get activity summary
$stmt = $db->prepare("
    SELECT 
        COUNT(DISTINCT a.id) as total_appointments,
        SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) as completed_deliveries,
        SUM(CASE WHEN a.status = 'MISSED' THEN 1 ELSE 0 END) as missed_appointments,
        SUM(CASE WHEN a.status = 'PENDING' THEN 1 ELSE 0 END) as pending_appointments,
        COUNT(DISTINCT a.farmer_id) as unique_farmers
    FROM appointments a
    WHERE a.warehouse_id = ? 
    AND DATE(a.scheduled_date) BETWEEN ? AND ?
");
$stmt->execute([$warehouse_id, $date_from, $date_to]);
$summary = $stmt->fetch();

// Get daily activity
$stmt = $db->prepare("
    SELECT 
        DATE(a.scheduled_date) as date,
        COUNT(*) as total,
        SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN a.status = 'MISSED' THEN 1 ELSE 0 END) as missed,
        SUM(CASE WHEN a.status = 'PENDING' THEN 1 ELSE 0 END) as pending
    FROM appointments a
    WHERE a.warehouse_id = ? 
    AND DATE(a.scheduled_date) BETWEEN ? AND ?
    GROUP BY DATE(a.scheduled_date)
    ORDER BY date ASC
");
$stmt->execute([$warehouse_id, $date_from, $date_to]);
$daily_activity = $stmt->fetchAll();

// Get recent appointments
$stmt = $db->prepare("
    SELECT a.*, u.full_name as farmer_name, z.zone_code
    FROM appointments a 
    JOIN users u ON a.farmer_id = u.id 
    LEFT JOIN warehouse_zones z ON a.zone_id = z.id 
    WHERE a.warehouse_id = ? 
    AND DATE(a.scheduled_date) BETWEEN ? AND ?
    ORDER BY a.scheduled_date DESC 
    LIMIT 10
");
$stmt->execute([$warehouse_id, $date_from, $date_to]);
$recent_appointments = $stmt->fetchAll();
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Activity</h1>
        <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($warehouse['name']); ?></span>
    </div>
    
    <!-- Date Filter -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Activity</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?php echo $date_from; ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?php echo $date_to; ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-filter"></i> Apply Filter
                        </button>
                    </div>
                </div>
            </form>
            <div class="mt-2 text-muted">
                Showing activity from <strong><?php echo date('M d, Y', strtotime($date_from)); ?></strong> 
                to <strong><?php echo date('M d, Y', strtotime($date_to)); ?></strong>
            </div>
        </div>
    </div>
    
    <!-- Activity Summary -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $summary['total_appointments'] ?: 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Completed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $summary['completed_deliveries'] ?: 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $summary['pending_appointments'] ?: 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-clock-history fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Missed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $summary['missed_appointments'] ?: 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-x-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Unique Farmers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $summary['unique_farmers'] ?: 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-secondary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                Days</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php 
                                $days = max(1, (strtotime($date_to) - strtotime($date_from)) / (60 * 60 * 24) + 1);
                                echo $days;
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-range fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Activity Chart -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daily Activity Chart</h6>
        </div>
        <div class="card-body">
            <canvas id="activityChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Recent Appointments</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Date & Time</th>
                            <th>Farmer</th>
                            <th>Grain Type</th>
                            <th>Quantity</th>
                            <th>Zone</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_appointments as $appointment): ?>
                        <tr>
                            <td><?php echo date('M d, Y H:i', strtotime($appointment['scheduled_date'])); ?></td>
                            <td><?php echo htmlspecialchars($appointment['farmer_name']); ?></td>
                            <td><span class="badge bg-info"><?php echo $appointment['grain_type']; ?></span></td>
                            <td><?php echo $appointment['expected_quantity']; ?> kg</td>
                            <td>
                                <?php if ($appointment['zone_code']): ?>
                                    <span class="badge bg-success"><?php echo $appointment['zone_code']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">N/A</span>
                                <?php endif; ?>
                            </td>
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
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('activityChart').getContext('2d');
    
    // Prepare data for chart
    var dates = [<?php echo implode(',', array_map(function($row) {
        return "'" . date('M d', strtotime($row['date'])) . "'";
    }, $daily_activity)); ?>];
    
    var total = [<?php echo implode(',', array_map(function($row) {
        return $row['total'];
    }, $daily_activity)); ?>];
    
    var completed = [<?php echo implode(',', array_map(function($row) {
        return $row['completed'];
    }, $daily_activity)); ?>];
    
    var missed = [<?php echo implode(',', array_map(function($row) {
        return $row['missed'];
    }, $daily_activity)); ?>];
    
    var pending = [<?php echo implode(',', array_map(function($row) {
        return $row['pending'];
    }, $daily_activity)); ?>];
    
    var chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Total Appointments',
                data: total,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Completed',
                data: completed,
                borderColor: '#1cc88a',
                backgroundColor: 'rgba(28, 200, 138, 0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Pending',
                data: pending,
                borderColor: '#f6c23e',
                backgroundColor: 'rgba(246, 194, 62, 0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Missed',
                data: missed,
                borderColor: '#e74a3b',
                backgroundColor: 'rgba(231, 74, 59, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            },
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>