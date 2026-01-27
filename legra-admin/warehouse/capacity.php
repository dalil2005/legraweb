<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Only warehouse admins can access this page
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'warehouse_admin') {
    header("Location: ../dashboard.php");
    exit();
}

// Get warehouse admin's assigned warehouse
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

if (!$warehouse_id) {
    echo "<div class='alert alert-warning'>No warehouse assigned to you.</div>";
    require_once '../includes/footer.php';
    exit();
}

// Get warehouse details
$stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Get zones
$stmt = $db->prepare("
    SELECT * FROM warehouse_zones 
    WHERE warehouse_id = ? 
    ORDER BY grain_type, zone_code
");
$stmt->execute([$warehouse_id]);
$zones = $stmt->fetchAll();

// Calculate capacity
$total_capacity = $warehouse['total_capacity'];
$occupied_capacity = $warehouse['occupied_capacity'];
$available_capacity = $total_capacity - $occupied_capacity;
$utilization_percent = $total_capacity > 0 ? ($occupied_capacity / $total_capacity) * 100 : 0;

// Group zones by grain type
$zones_by_grain = [];
foreach ($zones as $zone) {
    if (!isset($zones_by_grain[$zone['grain_type']])) {
        $zones_by_grain[$zone['grain_type']] = [];
    }
    $zones_by_grain[$zone['grain_type']][] = $zone;
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Capacity Overview</h1>
        <div>
            <span class="badge bg-primary me-2"><?php echo htmlspecialchars($warehouse['name']); ?></span>
            <a href="manage.php" class="btn btn-primary btn-sm">
                <i class="bi bi-gear"></i> Manage Capacity
            </a>
        </div>
    </div>
    
    <!-- Capacity Overview -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Capacity</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($total_capacity, 2); ?> tons
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-box-seam fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Currently Occupied</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($occupied_capacity, 2); ?> tons
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-box-seam-fill fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Available Space</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($available_capacity, 2); ?> tons
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-box-arrow-in-down fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Utilization Chart -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Capacity Utilization</h6>
        </div>
        <div class="card-body">
            <div class="mb-4">
                <strong>Overall Warehouse Utilization: <?php echo number_format($utilization_percent, 1); ?>%</strong>
                <div class="progress mt-2" style="height: 30px;">
                    <div class="progress-bar 
                        <?php echo $utilization_percent > 90 ? 'bg-danger' : 
                               ($utilization_percent > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                        role="progressbar" 
                        style="width: <?php echo min($utilization_percent, 100); ?>%">
                        <?php echo number_format($utilization_percent, 1); ?>%
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <small>Total: <?php echo number_format($total_capacity, 2); ?> tons</small>
                    </div>
                    <div class="col-md-4">
                        <small>Occupied: <?php echo number_format($occupied_capacity, 2); ?> tons</small>
                    </div>
                    <div class="col-md-4">
                        <small>Available: <?php echo number_format($available_capacity, 2); ?> tons</small>
                    </div>
                </div>
            </div>
            
            <div class="alert alert-<?php 
                echo $utilization_percent > 90 ? 'danger' : 
                     ($utilization_percent > 70 ? 'warning' : 'success');
            ?>">
                <i class="bi bi-<?php 
                    echo $utilization_percent > 90 ? 'exclamation-triangle' : 
                         ($utilization_percent > 70 ? 'exclamation-circle' : 'check-circle');
                ?> me-2"></i>
                <?php
                if ($utilization_percent > 90) {
                    echo "Warehouse is almost full! Consider expanding capacity or managing zones.";
                } elseif ($utilization_percent > 70) {
                    echo "Warehouse has moderate capacity. Monitor closely.";
                } else {
                    echo "Warehouse has sufficient capacity available.";
                }
                ?>
            </div>
        </div>
    </div>
    
    <!-- Zones by Grain Type -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Storage Zones by Grain Type</h6>
        </div>
        <div class="card-body">
            <?php if (empty($zones_by_grain)): ?>
            <div class="text-center py-4">
                <i class="bi bi-inboxes fa-3x text-muted mb-3"></i>
                <h5>No Storage Zones</h5>
                <p class="text-muted">No storage zones configured for this warehouse.</p>
                <a href="manage.php" class="btn btn-primary">Add Zones</a>
            </div>
            <?php else: ?>
                <?php foreach ($zones_by_grain as $grain_type => $grain_zones): 
                    $grain_capacity = 0;
                    $grain_load = 0;
                    foreach ($grain_zones as $zone) {
                        $grain_capacity += $zone['max_capacity'];
                        $grain_load += $zone['current_load'];
                    }
                    $grain_utilization = $grain_capacity > 0 ? ($grain_load / $grain_capacity) * 100 : 0;
                ?>
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold">
                            <span class="badge bg-info"><?php echo $grain_type; ?></span>
                            <small class="text-muted float-end">
                                <?php echo count($grain_zones); ?> zones | 
                                <?php echo number_format($grain_capacity, 2); ?> tons capacity
                            </small>
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Utilization: <?php echo number_format($grain_utilization, 1); ?>%</strong>
                            <div class="progress mt-2">
                                <div class="progress-bar 
                                    <?php echo $grain_utilization > 90 ? 'bg-danger' : ($grain_utilization > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                    role="progressbar" 
                                    style="width: <?php echo min($grain_utilization, 100); ?>%">
                                    <?php echo number_format($grain_utilization, 1); ?>%
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                    <tr>
                                        <th>Zone Code</th>
                                        <th>Zone Name</th>
                                        <th>Capacity</th>
                                        <th>Current Load</th>
                                        <th>Available</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grain_zones as $zone): 
                                        $zone_available = $zone['max_capacity'] - $zone['current_load'];
                                        $zone_utilization = $zone['max_capacity'] > 0 ? ($zone['current_load'] / $zone['max_capacity']) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><strong><?php echo $zone['zone_code']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($zone['zone_name']); ?></td>
                                        <td><?php echo number_format($zone['max_capacity'], 2); ?> tons</td>
                                        <td><?php echo number_format($zone['current_load'], 2); ?> tons</td>
                                        <td><?php echo number_format($zone_available, 2); ?> tons</td>
                                        <td>
                                            <?php if ($zone['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>