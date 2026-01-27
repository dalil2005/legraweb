<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Default date range (last 30 days)
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'appointments';

// Generate report data based on type
$report_data = [];
$report_title = '';

if (isset($_GET['generate'])) {
    switch ($report_type) {
        case 'appointments':
            $report_title = 'Appointments Report';
            $stmt = $db->prepare("
                SELECT 
                    DATE(a.scheduled_date) as date,
                    COUNT(*) as total_appointments,
                    SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.status = 'MISSED' THEN 1 ELSE 0 END) as missed,
                    SUM(CASE WHEN a.status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled,
                    SUM(a.expected_quantity) as total_quantity
                FROM appointments a
                WHERE DATE(a.scheduled_date) BETWEEN ? AND ?
                GROUP BY DATE(a.scheduled_date)
                ORDER BY date DESC
            ");
            $stmt->execute([$date_from, $date_to]);
            $report_data = $stmt->fetchAll();
            break;
            
        case 'warehouse':
            $report_title = 'Warehouse Utilization Report';
            $stmt = $db->prepare("
                SELECT 
                    w.name as warehouse_name,
                    w.total_capacity,
                    w.occupied_capacity,
                    COUNT(DISTINCT z.id) as zones_count,
                    COUNT(DISTINCT a.id) as appointments_count,
                    ROUND((w.occupied_capacity / w.total_capacity) * 100, 2) as utilization_percent
                FROM warehouses w
                LEFT JOIN warehouse_zones z ON w.id = z.warehouse_id
                LEFT JOIN appointments a ON w.id = a.warehouse_id AND DATE(a.scheduled_date) BETWEEN ? AND ?
                GROUP BY w.id
                ORDER BY utilization_percent DESC
            ");
            $stmt->execute([$date_from, $date_to]);
            $report_data = $stmt->fetchAll();
            break;
            
        case 'farmers':
            $report_title = 'Farmers Activity Report';
            $stmt = $db->prepare("
                SELECT 
                    u.full_name,
                    u.farm_name,
                    u.email,
                    u.phone,
                    COUNT(a.id) as total_appointments,
                    SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.status = 'MISSED' THEN 1 ELSE 0 END) as missed,
                    SUM(a.expected_quantity) as total_quantity,
                    u.missed_appointments,
                    u.is_active
                FROM users u
                LEFT JOIN appointments a ON u.id = a.farmer_id AND DATE(a.scheduled_date) BETWEEN ? AND ?
                WHERE u.role = 'farmer'
                GROUP BY u.id
                ORDER BY total_appointments DESC
            ");
            $stmt->execute([$date_from, $date_to]);
            $report_data = $stmt->fetchAll();
            break;
    }
}
?>

<div class="container-fluid mt-4">
    <h1 class="h2 mb-4">Reports & Analytics</h1>
    
    <!-- Report Generator -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Generate Report</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="report_type" class="form-label">Report Type</label>
                    <select class="form-control" id="report_type" name="report_type" required>
                        <option value="">-- Select Report --</option>
                        <option value="appointments" <?php echo $report_type == 'appointments' ? 'selected' : ''; ?>>Appointments Report</option>
                        <option value="warehouse" <?php echo $report_type == 'warehouse' ? 'selected' : ''; ?>>Warehouse Utilization</option>
                        <option value="farmers" <?php echo $report_type == 'farmers' ? 'selected' : ''; ?>>Farmers Activity</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?php echo $date_from; ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?php echo $date_to; ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" name="generate" value="1" class="btn btn-primary">
                            <i class="bi bi-gear"></i> Generate Report
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <?php if (!empty($report_data)): ?>
    <!-- Report Results -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $report_title; ?> 
                <small class="text-muted">(<?php echo $date_from; ?> to <?php echo $date_to; ?>)</small>
            </h6>
            <div>
                <button onclick="window.print()" class="btn btn-sm btn-secondary">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
        <div class="card-body">
            <!-- Summary Stats -->
            <div class="row mb-4">
                <?php if ($report_type == 'appointments'): ?>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Appointments</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo array_sum(array_column($report_data, 'total_appointments')); ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-check fa-2x text-gray-300"></i>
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
                                        Completed</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo array_sum(array_column($report_data, 'completed')); ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-check-circle fa-2x text-gray-300"></i>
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
                                        Missed</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo array_sum(array_column($report_data, 'missed')); ?>
                                    </div>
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
                                        Total Quantity</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo number_format(array_sum(array_column($report_data, 'total_quantity')), 2); ?> kg
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-box-seam fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Report Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <?php if (!empty($report_data)): 
                                $first_row = $report_data[0];
                                foreach ($first_row as $key => $value): 
                                    if ($key == 'date' || $key == 'warehouse_name' || $key == 'full_name'): ?>
                                    <th><?php echo ucwords(str_replace('_', ' ', $key)); ?></th>
                                    <?php elseif (!is_numeric($key)): ?>
                                    <th><?php echo ucwords(str_replace('_', ' ', $key)); ?></th>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <?php foreach ($row as $key => $value): 
                                if ($key == 'date' || $key == 'warehouse_name' || $key == 'full_name'): ?>
                                <td>
                                    <?php if ($key == 'date'): ?>
                                        <?php echo date('M d, Y', strtotime($value)); ?>
                                    <?php elseif ($key == 'is_active'): ?>
                                        <span class="badge bg-<?php echo $value ? 'success' : 'danger'; ?>">
                                            <?php echo $value ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    <?php elseif ($key == 'utilization_percent'): ?>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                <div class="progress-bar 
                                                    <?php echo $value > 90 ? 'bg-danger' : ($value > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                                    role="progressbar" 
                                                    style="width: <?php echo min($value, 100); ?>%">
                                                </div>
                                            </div>
                                            <span><?php echo number_format($value, 1); ?>%</span>
                                        </div>
                                    <?php elseif (is_numeric($value) && $key != 'total_quantity'): ?>
                                        <?php echo number_format($value); ?>
                                    <?php elseif (is_numeric($value) && $key == 'total_quantity'): ?>
                                        <?php echo number_format($value, 2); ?> kg
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($value); ?>
                                    <?php endif; ?>
                                </td>
                                <?php elseif (!is_numeric($key)): ?>
                                <td>
                                    <?php if ($key == 'is_active'): ?>
                                        <span class="badge bg-<?php echo $value ? 'success' : 'danger'; ?>">
                                            <?php echo $value ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    <?php elseif (is_numeric($value) && strpos($key, 'percent') !== false): ?>
                                        <?php echo number_format($value, 2); ?>%
                                    <?php elseif (is_numeric($value)): ?>
                                        <?php echo number_format($value, 2); ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($value); ?>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>