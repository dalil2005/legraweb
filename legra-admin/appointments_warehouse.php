<?php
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
$warehouse_id = getWarehouseAdminWarehouseId($db, $_SESSION['user_id']);

if (!$warehouse_id) {
    echo "<div class='alert alert-danger'>No warehouse assigned to you.</div>";
    require_once '../includes/footer.php';
    exit();
}

// Filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$grain_type = isset($_GET['grain_type']) ? $_GET['grain_type'] : '';

// Build query for this warehouse only
$query = "
    SELECT a.*, 
           u.full_name as farmer_name, 
           u.phone as farmer_phone,
           u.farm_name,
           z.zone_code,
           z.zone_name
    FROM appointments a 
    JOIN users u ON a.farmer_id = u.id 
    LEFT JOIN warehouse_zones z ON a.zone_id = z.id 
    WHERE a.warehouse_id = ?
";

$params = [$warehouse_id];

if (!empty($status)) {
    $query .= " AND a.status = ?";
    $params[] = $status;
}

if (!empty($grain_type)) {
    $query .= " AND a.grain_type = ?";
    $params[] = $grain_type;
}

if (!empty($date_from)) {
    $query .= " AND DATE(a.scheduled_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(a.scheduled_date) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY a.scheduled_date ASC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get warehouse details
$stmt = $db->prepare("SELECT name FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Appointments</h1>
        <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($warehouse['name']); ?></span>
    </div>
    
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
                        <option value="MISSED" <?php echo $status == 'MISSED' ? 'selected' : ''; ?>>Missed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="grain_type" class="form-label">Grain Type</label>
                    <select class="form-control" id="grain_type" name="grain_type">
                        <option value="">All Types</option>
                        <option value="WHEAT" <?php echo $grain_type == 'WHEAT' ? 'selected' : ''; ?>>Wheat</option>
                        <option value="CORN" <?php echo $grain_type == 'CORN' ? 'selected' : ''; ?>>Corn</option>
                        <option value="RICE" <?php echo $grain_type == 'RICE' ? 'selected' : ''; ?>>Rice</option>
                        <option value="BARLEY" <?php echo $grain_type == 'BARLEY' ? 'selected' : ''; ?>>Barley</option>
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
                    <a href="calendar.php" class="btn btn-info float-end">
                        <i class="bi bi-calendar-week"></i> Calendar View
                    </a>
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
                <span class="badge bg-warning me-2">Pending: 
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
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Farmer</th>
                            <th>Farm</th>
                            <th>Contact</th>
                            <th>Grain Type</th>
                            <th>Zone</th>
                            <th>Quantity</th>
                            <th>Scheduled Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($appointment['farmer_name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($appointment['farm_name']); ?></td>
                            <td><?php echo $appointment['farmer_phone']; ?></td>
                            <td><span class="badge bg-info"><?php echo $appointment['grain_type']; ?></span></td>
                            <td>
                                <?php if ($appointment['zone_code']): ?>
                                    <span class="badge bg-success"><?php echo $appointment['zone_code']; ?></span>
                                    <small class="text-muted"><?php echo $appointment['zone_name']; ?></small>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Assigned</span>
                                <?php endif; ?>
                            </td>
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
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <?php if ($appointment['status'] == 'PENDING'): ?>
                                    <a href="confirm.php?id=<?php echo $appointment['id']; ?>" 
                                       class="btn btn-success" title="Confirm Appointment">
                                        <i class="bi bi-check-circle"></i> Confirm
                                    </a>
                                    <a href="reject.php?id=<?php echo $appointment['id']; ?>" 
                                       class="btn btn-danger" title="Reject Appointment">
                                        <i class="bi bi-x-circle"></i> Reject
                                    </a>
                                    <?php elseif ($appointment['status'] == 'CONFIRMED'): ?>
                                    <a href="../deliveries/record.php?id=<?php echo $appointment['id']; ?>" 
                                       class="btn btn-primary" title="Record Delivery">
                                        <i class="bi bi-truck"></i> Deliver
                                    </a>
                                    <a href="missed.php?id=<?php echo $appointment['id']; ?>" 
                                       class="btn btn-warning" title="Mark as Missed">
                                        <i class="bi bi-clock"></i> Missed
                                    </a>
                                    <?php elseif ($appointment['status'] == 'COMPLETED'): ?>
                                    <span class="text-success">✓ Delivered</span>
                                    <?php endif; ?>
                                </div>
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