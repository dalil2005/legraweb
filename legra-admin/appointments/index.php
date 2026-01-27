<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$warehouse_id = isset($_GET['warehouse_id']) ? intval($_GET['warehouse_id']) : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$query = "
    SELECT a.*, 
           u.full_name as farmer_name, 
           u.phone as farmer_phone,
           w.name as warehouse_name,
           z.zone_code
    FROM appointments a 
    JOIN users u ON a.farmer_id = u.id 
    JOIN warehouses w ON a.warehouse_id = w.id 
    LEFT JOIN warehouse_zones z ON a.zone_id = z.id 
    WHERE 1=1
";

$params = [];

if (!empty($status)) {
    $query .= " AND a.status = ?";
    $params[] = $status;
}

if ($warehouse_id > 0) {
    $query .= " AND a.warehouse_id = ?";
    $params[] = $warehouse_id;
}

if (!empty($date_from)) {
    $query .= " AND DATE(a.scheduled_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(a.scheduled_date) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY a.scheduled_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get warehouses for filter
$warehouse_stmt = $db->query("SELECT id, name FROM warehouses ORDER BY name");
$warehouses = $warehouse_stmt->fetchAll();
?>

<div class="container-fluid mt-4">
    <h1 class="h2 mb-4">Appointments Management</h1>
    
    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Appointments</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-control" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="PENDING" <?php echo $status == 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                        <option value="CONFIRMED" <?php echo $status == 'CONFIRMED' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="COMPLETED" <?php echo $status == 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                        <option value="CANCELLED" <?php echo $status == 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="MISSED" <?php echo $status == 'MISSED' ? 'selected' : ''; ?>>Missed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="warehouse_id" class="form-label">Warehouse</label>
                    <select class="form-control" id="warehouse_id" name="warehouse_id">
                        <option value="0">All Warehouses</option>
                        <?php foreach ($warehouses as $warehouse): ?>
                        <option value="<?php echo $warehouse['id']; ?>" 
                            <?php echo $warehouse_id == $warehouse['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($warehouse['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-3">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i> Apply Filters
                    </button>
                    <a href="index.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Appointments Table -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                Appointments (<?php echo count($appointments); ?>)
            </h6>
            <div>
                <span class="badge bg-secondary me-2">Pending: 
                    <?php echo count(array_filter($appointments, fn($a) => $a['status'] == 'PENDING')); ?>
                </span>
                <span class="badge bg-primary">Today: 
                    <?php echo count(array_filter($appointments, fn($a) => date('Y-m-d') == date('Y-m-d', strtotime($a['scheduled_date'])))); ?>
                </span>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($appointments)): ?>
            <div class="text-center py-5">
                <i class="bi bi-calendar-x fa-3x text-muted mb-3"></i>
                <h5>No Appointments Found</h5>
                <p class="text-muted">Try changing your filter criteria.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable">
                    <thead class="table-light">
                        <tr>
                            <th>Appointment ID</th>
                            <th>Farmer</th>
                            <th>Warehouse</th>
                            <th>Zone</th>
                            <th>Grain Type</th>
                            <th>Quantity</th>
                            <th>Scheduled Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td>
                                <small class="text-muted"><?php echo substr($appointment['appointment_uuid'], 0, 8); ?>...</small>
                            </td>
                            <td>
                                <div><strong><?php echo htmlspecialchars($appointment['farmer_name']); ?></strong></div>
                                <small class="text-muted"><?php echo $appointment['farmer_phone']; ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($appointment['warehouse_name']); ?></td>
                            <td>
                                <?php if ($appointment['zone_code']): ?>
                                    <span class="badge bg-info"><?php echo $appointment['zone_code']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-info"><?php echo $appointment['grain_type']; ?></span></td>
                            <td><?php echo $appointment['expected_quantity']; ?> kg</td>
                            <td>
                                <?php echo date('M d, Y', strtotime($appointment['scheduled_date'])); ?><br>
                                <small class="text-muted"><?php echo date('H:i', strtotime($appointment['scheduled_date'])); ?></small>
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
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>