<?php
// create_missing.php - Create ALL missing files
echo "<h1>Creating All Missing Files...</h1>";

// Create directories
$directories = [
    'deliveries',
    'activity',
    'warehouse'
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
        echo "✅ Created directory: $dir/<br>";
    }
}

// Create the main deliveries dashboard
$deliveries_dashboard = '<?php
session_start();
require_once \'config/database.php\';
require_once \'includes/auth_check.php\';
require_once \'includes/header.php\';

$database = new Database();
$db = $database->getConnection();

// Only warehouse admins can access
if (!isset($_SESSION[\'user_role\']) || $_SESSION[\'user_role\'] !== \'warehouse_admin\') {
    header("Location: dashboard.php");
    exit();
}

// Get warehouse ID from session or database
$warehouse_id = null;
if (isset($_SESSION[\'warehouse_id\'])) {
    $warehouse_id = $_SESSION[\'warehouse_id\'];
} else {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION[\'user_id\']]);
    $result = $stmt->fetch();
    if ($result) {
        $warehouse_id = $result[\'id\'];
        $_SESSION[\'warehouse_id\'] = $warehouse_id;
    }
}

if (!$warehouse_id) {
    echo "<div class=\'alert alert-warning\'>No warehouse assigned to you.</div>";
    require_once \'includes/footer.php\';
    exit();
}

// Get recent deliveries
$stmt = $db->prepare("
    SELECT d.*, a.grain_type, a.expected_quantity, u.full_name as farmer_name, 
           DATE(d.delivered_at) as delivery_date
    FROM deliveries d
    JOIN appointments a ON d.appointment_id = a.id
    JOIN users u ON a.farmer_id = u.id
    WHERE a.warehouse_id = ?
    ORDER BY d.delivered_at DESC
    LIMIT 10
");
$stmt->execute([$warehouse_id]);
$recent_deliveries = $stmt->fetchAll();

// Get statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_deliveries,
        SUM(d.actual_quantity) as total_quantity,
        AVG(d.quality_rating) as avg_quality,
        COUNT(DISTINCT a.farmer_id) as unique_farmers
    FROM deliveries d
    JOIN appointments a ON d.appointment_id = a.id
    WHERE a.warehouse_id = ? 
    AND DATE(d.delivered_at) = CURDATE()
");
$stmt->execute([$warehouse_id]);
$today_stats = $stmt->fetch();

// Get warehouse name
$stmt = $db->prepare("SELECT name FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Deliveries Dashboard</h1>
        <span class="badge bg-primary"><?php echo htmlspecialchars($warehouse[\'name\']); ?></span>
    </div>
    
    <!-- Today\'s Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Today\'s Deliveries</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $today_stats[\'total_deliveries\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-truck fa-2x text-gray-300"></i>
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
                                Today\'s Quantity</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($today_stats[\'total_quantity\'] ?: 0, 2); ?> kg
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-box-seam fa-2x text-gray-300"></i>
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
                                Avg Quality</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php 
                                if ($today_stats[\'avg_quality\']) {
                                    echo number_format($today_stats[\'avg_quality\'], 1) . \'/5\';
                                } else {
                                    echo \'N/A\';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-star fa-2x text-gray-300"></i>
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
                                Farmers Today</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $today_stats[\'unique_farmers\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-plus-circle display-4 text-primary mb-3"></i>
                            <h5>Record New Delivery</h5>
                            <p>Record a new grain delivery</p>
                            <a href="deliveries/record.php" class="btn btn-primary">Record Delivery</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-list-check display-4 text-success mb-3"></i>
                            <h5>View All Deliveries</h5>
                            <p>View delivery history and records</p>
                            <a href="deliveries/index.php" class="btn btn-success">View Deliveries</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-file-earmark-text display-4 text-info mb-3"></i>
                            <h5>Delivery Reports</h5>
                            <p>Generate delivery reports</p>
                            <a href="reports/index.php?type=deliveries" class="btn btn-info">View Reports</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Deliveries -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Recent Deliveries</h6>
            <a href="deliveries/index.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($recent_deliveries)): ?>
            <div class="text-center py-5">
                <i class="bi bi-truck fa-3x text-muted mb-3"></i>
                <h5>No Deliveries Yet</h5>
                <p class="text-muted">Start recording deliveries to see them here.</p>
                <a href="deliveries/record.php" class="btn btn-primary">Record First Delivery</a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Farmer</th>
                            <th>Grain Type</th>
                            <th>Expected</th>
                            <th>Actual</th>
                            <th>Quality</th>
                            <th>Condition</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_deliveries as $delivery): ?>
                        <tr>
                            <td><?php echo date(\'M d, Y\', strtotime($delivery[\'delivery_date\'])); ?></td>
                            <td><?php echo htmlspecialchars($delivery[\'farmer_name\']); ?></td>
                            <td><span class="badge bg-info"><?php echo $delivery[\'grain_type\']; ?></span></td>
                            <td><?php echo number_format($delivery[\'expected_quantity\'], 2); ?> kg</td>
                            <td><?php echo number_format($delivery[\'actual_quantity\'], 2); ?> kg</td>
                            <td>
                                <?php if ($delivery[\'quality_rating\']): ?>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo $i <= $delivery[\'quality_rating\'] ? \'-fill\' : \'\'; ?> text-warning"></i>
                                    <?php endfor; ?>
                                <?php else: ?>
                                    <span class="text-muted">Not rated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                switch ($delivery[\'grain_condition\']) {
                                    case \'EXCELLENT\': echo \'success\'; break;
                                    case \'GOOD\': echo \'info\'; break;
                                    case \'FAIR\': echo \'warning\'; break;
                                    default: echo \'danger\';
                                }
                                ?>">
                                    <?php echo $delivery[\'grain_condition\']; ?>
                                </span>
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

<?php require_once \'includes/footer.php\'; ?>';

file_put_contents('deliveries_dashboard.php', $deliveries_dashboard);
echo "✅ Created: deliveries_dashboard.php<br>";

// Create warehouse capacity page
$warehouse_capacity = '<?php
session_start();
require_once \'config/database.php\';
require_once \'includes/auth_check.php\';
require_once \'includes/header.php\';

$database = new Database();
$db = $database->getConnection();

// Check if user is warehouse admin
if (!isset($_SESSION[\'user_role\']) || $_SESSION[\'user_role\'] !== \'warehouse_admin\') {
    header("Location: dashboard.php");
    exit();
}

// Get warehouse ID
$warehouse_id = null;
if (isset($_SESSION[\'warehouse_id\'])) {
    $warehouse_id = $_SESSION[\'warehouse_id\'];
} else {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION[\'user_id\']]);
    $result = $stmt->fetch();
    if ($result) {
        $warehouse_id = $result[\'id\'];
        $_SESSION[\'warehouse_id\'] = $warehouse_id;
    }
}

if (!$warehouse_id) {
    echo "<div class=\'alert alert-warning\'>No warehouse assigned to you.</div>";
    require_once \'includes/footer.php\';
    exit();
}

// Get warehouse details
$stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Get zones
$stmt = $db->prepare("SELECT * FROM warehouse_zones WHERE warehouse_id = ?");
$stmt->execute([$warehouse_id]);
$zones = $stmt->fetchAll();

// Calculate capacity
$total_capacity = $warehouse[\'total_capacity\'];
$occupied_capacity = $warehouse[\'occupied_capacity\'];
$available_capacity = $total_capacity - $occupied_capacity;
$utilization_percent = $total_capacity > 0 ? ($occupied_capacity / $total_capacity) * 100 : 0;
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Capacity</h1>
        <span class="badge bg-primary"><?php echo htmlspecialchars($warehouse[\'name\']); ?></span>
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
                                Occupied</div>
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
                                Available</div>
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
    
    <!-- Utilization Progress -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Capacity Utilization</h6>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <strong>Warehouse Utilization: <?php echo number_format($utilization_percent, 1); ?>%</strong>
                <div class="progress mt-2" style="height: 25px;">
                    <div class="progress-bar 
                        <?php echo $utilization_percent > 90 ? \'bg-danger\' : ($utilization_percent > 70 ? \'bg-warning\' : \'bg-success\'); ?>" 
                        role="progressbar" 
                        style="width: <?php echo min($utilization_percent, 100); ?>%"
                        aria-valuenow="<?php echo $utilization_percent; ?>" 
                        aria-valuemin="0" 
                        aria-valuemax="100">
                        <?php echo number_format($utilization_percent, 1); ?>%
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-1">
                    <small>0% (Empty)</small>
                    <small>100% (Full)</small>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <h6>Capacity Summary</h6>
                    <table class="table table-sm">
                        <tr>
                            <td>Total Capacity:</td>
                            <td class="text-end"><?php echo number_format($total_capacity, 2); ?> tons</td>
                        </tr>
                        <tr>
                            <td>Currently Occupied:</td>
                            <td class="text-end"><?php echo number_format($occupied_capacity, 2); ?> tons</td>
                        </tr>
                        <tr>
                            <td>Available Space:</td>
                            <td class="text-end"><?php echo number_format($available_capacity, 2); ?> tons</td>
                        </tr>
                        <tr class="table-active">
                            <td><strong>Utilization:</strong></td>
                            <td class="text-end"><strong><?php echo number_format($utilization_percent, 1); ?>%</strong></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Status</h6>
                    <div class="alert alert-<?php 
                        echo $utilization_percent > 90 ? \'danger\' : 
                             ($utilization_percent > 70 ? \'warning\' : \'success\');
                    ?>">
                        <i class="bi bi-<?php 
                            echo $utilization_percent > 90 ? \'exclamation-triangle\' : 
                                 ($utilization_percent > 70 ? \'exclamation-circle\' : \'check-circle\');
                        ?> me-2"></i>
                        <?php
                        if ($utilization_percent > 90) {
                            echo "Warehouse is almost full! Consider expanding capacity.";
                        } elseif ($utilization_percent > 70) {
                            echo "Warehouse has moderate capacity. Monitor closely.";
                        } else {
                            echo "Warehouse has sufficient capacity available.";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Zones Table -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Storage Zones (<?php echo count($zones); ?>)</h6>
        </div>
        <div class="card-body">
            <?php if (empty($zones)): ?>
            <div class="text-center py-4">
                <i class="bi bi-inboxes fa-3x text-muted mb-3"></i>
                <h5>No Storage Zones</h5>
                <p class="text-muted">No storage zones configured for this warehouse.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Zone Code</th>
                            <th>Zone Name</th>
                            <th>Grain Type</th>
                            <th>Max Capacity</th>
                            <th>Current Load</th>
                            <th>Available</th>
                            <th>Utilization</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zones as $zone): 
                            $zone_available = $zone[\'max_capacity\'] - $zone[\'current_load\'];
                            $zone_utilization = $zone[\'max_capacity\'] > 0 ? ($zone[\'current_load\'] / $zone[\'max_capacity\']) * 100 : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo $zone[\'zone_code\']; ?></strong></td>
                            <td><?php echo htmlspecialchars($zone[\'zone_name\']); ?></td>
                            <td><span class="badge bg-info"><?php echo $zone[\'grain_type\']; ?></span></td>
                            <td><?php echo number_format($zone[\'max_capacity\'], 2); ?> tons</td>
                            <td><?php echo number_format($zone[\'current_load\'], 2); ?> tons</td>
                            <td><?php echo number_format($zone_available, 2); ?> tons</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar 
                                            <?php echo $zone_utilization > 90 ? \'bg-danger\' : ($zone_utilization > 70 ? \'bg-warning\' : \'bg-success\'); ?>" 
                                            role="progressbar" 
                                            style="width: <?php echo min($zone_utilization, 100); ?>%">
                                        </div>
                                    </div>
                                    <span class="text-nowrap"><?php echo number_format($zone_utilization, 1); ?>%</span>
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

<?php require_once \'includes/footer.php\'; ?>';

file_put_contents('warehouse/capacity.php', $warehouse_capacity);
echo "✅ Created: warehouse/capacity.php<br>";

// Create deliveries index
$deliveries_index = '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

$database = new Database();
$db = $database->getConnection();

// Check if user is warehouse admin
if (!isset($_SESSION[\'user_role\']) || $_SESSION[\'user_role\'] !== \'warehouse_admin\') {
    header("Location: ../dashboard.php");
    exit();
}

// Get warehouse ID
$warehouse_id = null;
if (isset($_SESSION[\'warehouse_id\'])) {
    $warehouse_id = $_SESSION[\'warehouse_id\'];
} else {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION[\'user_id\']]);
    $result = $stmt->fetch();
    if ($result) {
        $warehouse_id = $result[\'id\'];
        $_SESSION[\'warehouse_id\'] = $warehouse_id;
    }
}

if (!$warehouse_id) {
    echo "<div class=\'alert alert-warning\'>No warehouse assigned to you.</div>";
    require_once \'../includes/footer.php\';
    exit();
}

// Get warehouse name
$stmt = $db->prepare("SELECT name FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Get deliveries
$stmt = $db->prepare("
    SELECT d.*, a.grain_type, a.expected_quantity, u.full_name as farmer_name, 
           DATE(d.delivered_at) as delivery_date
    FROM deliveries d
    JOIN appointments a ON d.appointment_id = a.id
    JOIN users u ON a.farmer_id = u.id
    WHERE a.warehouse_id = ?
    ORDER BY d.delivered_at DESC
");
$stmt->execute([$warehouse_id]);
$deliveries = $stmt->fetchAll();

// Calculate totals
$total_deliveries = count($deliveries);
$total_quantity = 0;
foreach ($deliveries as $delivery) {
    $total_quantity += $delivery[\'actual_quantity\'];
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Delivery Records</h1>
        <div>
            <span class="badge bg-primary me-2"><?php echo htmlspecialchars($warehouse[\'name\']); ?></span>
            <a href="record.php" class="btn btn-success btn-sm">
                <i class="bi bi-plus-circle"></i> New Delivery
            </a>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Deliveries</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $total_deliveries; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-truck fa-2x text-gray-300"></i>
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
                                Total Quantity</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($total_quantity, 2); ?> kg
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
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Average per Delivery</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $total_deliveries > 0 ? number_format($total_quantity / $total_deliveries, 2) : 0; ?> kg
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calculator fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Deliveries Table -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Deliveries</h6>
        </div>
        <div class="card-body">
            <?php if (empty($deliveries)): ?>
            <div class="text-center py-5">
                <i class="bi bi-truck fa-3x text-muted mb-3"></i>
                <h5>No Delivery Records</h5>
                <p class="text-muted">Start recording deliveries to see them here.</p>
                <a href="record.php" class="btn btn-primary">Record First Delivery</a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Delivery Date</th>
                            <th>Farmer</th>
                            <th>Grain Type</th>
                            <th>Expected (kg)</th>
                            <th>Actual (kg)</th>
                            <th>Difference</th>
                            <th>Quality</th>
                            <th>Condition</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deliveries as $delivery): 
                            $difference = $delivery[\'actual_quantity\'] - $delivery[\'expected_quantity\'];
                            $difference_class = $difference > 0 ? \'text-success\' : ($difference < 0 ? \'text-danger\' : \'text-muted\');
                        ?>
                        <tr>
                            <td><?php echo date(\'M d, Y\', strtotime($delivery[\'delivery_date\'])); ?></td>
                            <td><?php echo htmlspecialchars($delivery[\'farmer_name\']); ?></td>
                            <td><span class="badge bg-info"><?php echo $delivery[\'grain_type\']; ?></span></td>
                            <td><?php echo number_format($delivery[\'expected_quantity\'], 2); ?></td>
                            <td><?php echo number_format($delivery[\'actual_quantity\'], 2); ?></td>
                            <td class="<?php echo $difference_class; ?>">
                                <?php 
                                if ($difference > 0) {
                                    echo \'+\' . number_format($difference, 2);
                                } else {
                                    echo number_format($difference, 2);
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ($delivery[\'quality_rating\']): ?>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo $i <= $delivery[\'quality_rating\'] ? \'-fill\' : \'\'; ?> text-warning"></i>
                                    <?php endfor; ?>
                                    <br><small>(<?php echo $delivery[\'quality_rating\']; ?>/5)</small>
                                <?php else: ?>
                                    <span class="text-muted">Not rated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                switch ($delivery[\'grain_condition\']) {
                                    case \'EXCELLENT\': echo \'success\'; break;
                                    case \'GOOD\': echo \'info\'; break;
                                    case \'FAIR\': echo \'warning\'; break;
                                    default: echo \'danger\';
                                }
                                ?>">
                                    <?php echo $delivery[\'grain_condition\']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($delivery[\'notes\']): ?>
                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                            data-bs-toggle="popover" 
                                            title="Delivery Notes"
                                            data-bs-content="<?php echo htmlspecialchars($delivery[\'notes\']); ?>">
                                        <i class="bi bi-chat-text"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">No notes</span>
                                <?php endif; ?>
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

<script>
// Initialize popovers
document.addEventListener(\'DOMContentLoaded\', function() {
    var popoverTriggerList = [].slice.call(document.querySelectorAll(\'[data-bs-toggle="popover"]\'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
});
</script>

<?php require_once \'../includes/footer.php\'; ?>';

file_put_contents('deliveries/index.php', $deliveries_index);
echo "✅ Created: deliveries/index.php<br>";

// Create deliveries record page
$deliveries_record = '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

$database = new Database();
$db = $database->getConnection();

// Check if user is warehouse admin
if (!isset($_SESSION[\'user_role\']) || $_SESSION[\'user_role\'] !== \'warehouse_admin\') {
    header("Location: ../dashboard.php");
    exit();
}

// Get warehouse ID
$warehouse_id = null;
if (isset($_SESSION[\'warehouse_id\'])) {
    $warehouse_id = $_SESSION[\'warehouse_id\'];
} else {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION[\'user_id\']]);
    $result = $stmt->fetch();
    if ($result) {
        $warehouse_id = $result[\'id\'];
        $_SESSION[\'warehouse_id\'] = $warehouse_id;
    }
}

if (!$warehouse_id) {
    echo "<div class=\'alert alert-warning\'>No warehouse assigned to you.</div>";
    require_once \'../includes/footer.php\';
    exit();
}

$error = \'\';
$success = \'\';

// Get today\'s confirmed appointments for selection
$stmt = $db->prepare("
    SELECT a.id, a.appointment_uuid, u.full_name as farmer_name, 
           a.grain_type, a.expected_quantity
    FROM appointments a
    JOIN users u ON a.farmer_id = u.id
    WHERE a.warehouse_id = ? 
    AND a.status = \'CONFIRMED\'
    AND DATE(a.scheduled_date) = CURDATE()
    ORDER BY a.scheduled_date ASC
");
$stmt->execute([$warehouse_id]);
$appointments = $stmt->fetchAll();

// Handle form submission
if ($_SERVER[\'REQUEST_METHOD\'] == \'POST\') {
    $appointment_id = intval($_POST[\'appointment_id\']);
    $actual_quantity = floatval($_POST[\'actual_quantity\']);
    $quality_rating = !empty($_POST[\'quality_rating\']) ? intval($_POST[\'quality_rating\']) : NULL;
    $grain_condition = sanitize_input($_POST[\'grain_condition\']);
    $notes = sanitize_input($_POST[\'notes\']);
    
    // Validate
    if ($appointment_id <= 0) {
        $error = "Please select an appointment.";
    } elseif ($actual_quantity <= 0) {
        $error = "Please enter a valid quantity.";
    } else {
        // Check if appointment exists and belongs to this warehouse
        $check = $db->prepare("SELECT id FROM appointments WHERE id = ? AND warehouse_id = ?");
        $check->execute([$appointment_id, $warehouse_id]);
        
        if ($check->fetch()) {
            // Record delivery
            $stmt = $db->prepare("
                INSERT INTO deliveries (appointment_id, admin_id, actual_quantity, 
                                       quality_rating, grain_condition, notes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$appointment_id, $_SESSION[\'user_id\'], $actual_quantity, 
                               $quality_rating, $grain_condition, $notes])) {
                
                // Update appointment status
                $update = $db->prepare("UPDATE appointments SET status = \'COMPLETED\' WHERE id = ?");
                $update->execute([$appointment_id]);
                
                $success = "Delivery recorded successfully!";
            } else {
                $error = "Failed to record delivery. Please try again.";
            }
        } else {
            $error = "Invalid appointment selected.";
        }
    }
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>

<div class="container-fluid mt-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Deliveries</a></li>
            <li class="breadcrumb-item active">Record Delivery</li>
        </ol>
    </nav>
    
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Record Grain Delivery</h6>
                </div>
                <div class="card-body">
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        <div class="mt-2">
                            <a href="index.php" class="btn btn-sm btn-primary">View All Deliveries</a>
                            <a href="record.php" class="btn btn-sm btn-success">Record Another</a>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label for="appointment_id" class="form-label">Select Appointment *</label>
                                <select class="form-control" id="appointment_id" name="appointment_id" required>
                                    <option value="">-- Select an appointment --</option>
                                    <?php foreach ($appointments as $appointment): ?>
                                    <option value="<?php echo $appointment[\'id\']; ?>">
                                        <?php echo htmlspecialchars($appointment[\'farmer_name\']); ?> - 
                                        <?php echo $appointment[\'grain_type\']; ?> - 
                                        Expected: <?php echo $appointment[\'expected_quantity\']; ?> kg
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (empty($appointments)): ?>
                                <div class="form-text text-warning">
                                    No confirmed appointments for today. Check the appointments page.
                                </div>
                                <?php else: ?>
                                <div class="form-text">
                                    Select the appointment to record delivery for.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="actual_quantity" class="form-label">Actual Quantity (kg) *</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="actual_quantity" 
                                           name="actual_quantity" step="0.01" min="0.01" required>
                                    <span class="input-group-text">kg</span>
                                </div>
                                <div class="form-text">
                                    Enter the actual quantity delivered in kilograms.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="quality_rating" class="form-label">Quality Rating (Optional)</label>
                                <select class="form-control" id="quality_rating" name="quality_rating">
                                    <option value="">-- Select rating --</option>
                                    <option value="1">1 - Poor</option>
                                    <option value="2">2 - Fair</option>
                                    <option value="3">3 - Good</option>
                                    <option value="4">4 - Very Good</option>
                                    <option value="5">5 - Excellent</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="grain_condition" class="form-label">Grain Condition *</label>
                                <select class="form-control" id="grain_condition" name="grain_condition" required>
                                    <option value="EXCELLENT">Excellent</option>
                                    <option value="GOOD" selected>Good</option>
                                    <option value="FAIR">Fair</option>
                                    <option value="MOIST">Moist</option>
                                    <option value="DAMAGED">Damaged</option>
                                    <option value="MOLDY">Moldy</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="notes" class="form-label">Notes (Optional)</label>
                                <textarea class="form-control" id="notes" name="notes" 
                                          rows="2" placeholder="Any additional notes about the delivery..."></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-success btn-lg" 
                                        <?php echo empty($appointments) ? \'disabled\' : \'\'; ?>>
                                    <i class="bi bi-check-circle"></i> Record Delivery
                                </button>
                                <a href="index.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once \'../includes/footer.php\'; ?>';

file_put_contents('deliveries/record.php', $deliveries_record);
echo "✅ Created: deliveries/record.php<br>";

// Create activity index
$activity_index = '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

$database = new Database();
$db = $database->getConnection();

// Check if user is warehouse admin
if (!isset($_SESSION[\'user_role\']) || $_SESSION[\'user_role\'] !== \'warehouse_admin\') {
    header("Location: ../dashboard.php");
    exit();
}

// Get warehouse ID
$warehouse_id = null;
if (isset($_SESSION[\'warehouse_id\'])) {
    $warehouse_id = $_SESSION[\'warehouse_id\'];
} else {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION[\'user_id\']]);
    $result = $stmt->fetch();
    if ($result) {
        $warehouse_id = $result[\'id\'];
        $_SESSION[\'warehouse_id\'] = $warehouse_id;
    }
}

if (!$warehouse_id) {
    echo "<div class=\'alert alert-warning\'>No warehouse assigned to you.</div>";
    require_once \'../includes/footer.php\';
    exit();
}

// Get warehouse name
$stmt = $db->prepare("SELECT name FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Get date range (default: last 7 days)
$date_from = isset($_GET[\'date_from\']) ? $_GET[\'date_from\'] : date(\'Y-m-d\', strtotime(\'-7 days\'));
$date_to = isset($_GET[\'date_to\']) ? $_GET[\'date_to\'] : date(\'Y-m-d\');

// Get activity summary
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_activities,
        SUM(CASE WHEN a.status = \'COMPLETED\' THEN 1 ELSE 0 END) as deliveries,
        SUM(CASE WHEN a.status = \'MISSED\' THEN 1 ELSE 0 END) as missed,
        SUM(CASE WHEN a.status = \'PENDING\' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN a.status = \'CONFIRMED\' THEN 1 ELSE 0 END) as confirmed,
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
        DATE(a.scheduled_date) as activity_date,
        COUNT(*) as total,
        SUM(CASE WHEN a.status = \'COMPLETED\' THEN 1 ELSE 0 END) as deliveries,
        SUM(CASE WHEN a.status = \'MISSED\' THEN 1 ELSE 0 END) as missed
    FROM appointments a
    WHERE a.warehouse_id = ? 
    AND DATE(a.scheduled_date) BETWEEN ? AND ?
    GROUP BY DATE(a.scheduled_date)
    ORDER BY activity_date ASC
");
$stmt->execute([$warehouse_id, $date_from, $date_to]);
$daily_activity = $stmt->fetchAll();

// Get recent activities
$stmt = $db->prepare("
    SELECT 
        a.*,
        u.full_name as farmer_name,
        z.zone_code,
        CASE 
            WHEN a.status = \'COMPLETED\' THEN \'Delivery Completed\'
            WHEN a.status = \'MISSED\' THEN \'Appointment Missed\'
            WHEN a.status = \'CONFIRMED\' THEN \'Appointment Confirmed\'
            ELSE \'Appointment Scheduled\'
        END as activity_type,
        COALESCE(d.delivered_at, a.scheduled_date) as activity_date
    FROM appointments a
    JOIN users u ON a.farmer_id = u.id
    LEFT JOIN warehouse_zones z ON a.zone_id = z.id
    LEFT JOIN deliveries d ON a.id = d.appointment_id
    WHERE a.warehouse_id = ? 
    AND DATE(a.scheduled_date) BETWEEN ? AND ?
    ORDER BY activity_date DESC
    LIMIT 15
");
$stmt->execute([$warehouse_id, $date_from, $date_to]);
$recent_activities = $stmt->fetchAll();
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Activity</h1>
        <span class="badge bg-primary"><?php echo htmlspecialchars($warehouse[\'name\']); ?></span>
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
                Showing activity from <strong><?php echo date(\'M d, Y\', strtotime($date_from)); ?></strong> 
                to <strong><?php echo date(\'M d, Y\', strtotime($date_to)); ?></strong>
            </div>
        </div>
    </div>
    
    <!-- Activity Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Activities</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $summary[\'total_activities\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-activity fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Deliveries</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $summary[\'deliveries\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Missed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $summary[\'missed\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-x-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Unique Farmers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $summary[\'unique_farmers\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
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
    
    <!-- Recent Activities -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Recent Activities</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Date & Time</th>
                            <th>Activity Type</th>
                            <th>Farmer</th>
                            <th>Grain Type</th>
                            <th>Quantity</th>
                            <th>Zone</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_activities as $activity): ?>
                        <tr>
                            <td><?php echo date(\'M d, Y H:i\', strtotime($activity[\'activity_date\'])); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                switch ($activity[\'status\']) {
                                    case \'COMPLETED\': echo \'success\'; break;
                                    case \'MISSED\': echo \'danger\'; break;
                                    case \'CONFIRMED\': echo \'primary\'; break;
                                    default: echo \'warning\';
                                }
                                ?>">
                                    <?php echo $activity[\'activity_type\']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($activity[\'farmer_name\']); ?></td>
                            <td><span class="badge bg-info"><?php echo $activity[\'grain_type\']; ?></span></td>
                            <td><?php echo $activity[\'expected_quantity\']; ?> kg</td>
                            <td>
                                <?php if ($activity[\'zone_code\']): ?>
                                    <span class="badge bg-success"><?php echo $activity[\'zone_code\']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                switch ($activity[\'status\']) {
                                    case \'COMPLETED\': echo \'success\'; break;
                                    case \'MISSED\': echo \'danger\'; break;
                                    case \'CONFIRMED\': echo \'primary\'; break;
                                    case \'PENDING\': echo \'warning\'; break;
                                    default: echo \'secondary\';
                                }
                                ?>">
                                    <?php echo $activity[\'status\']; ?>
                                </span>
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
document.addEventListener(\'DOMContentLoaded\', function() {
    var ctx = document.getElementById(\'activityChart\').getContext(\'2d\');
    
    // Prepare chart data
    var dates = [<?php 
        $date_labels = [];
        foreach ($daily_activity as $day) {
            $date_labels[] = "\'" . date(\'M d\', strtotime($day[\'activity_date\'])) . "\'";
        }
        echo implode(\', \', $date_labels);
    ?>];
    
    var totalData = [<?php 
        $totals = [];
        foreach ($daily_activity as $day) {
            $totals[] = $day[\'total\'];
        }
        echo implode(\', \', $totals);
    ?>];
    
    var deliveryData = [<?php 
        $deliveries = [];
        foreach ($daily_activity as $day) {
            $deliveries[] = $day[\'deliveries\'];
        }
        echo implode(\', \', $deliveries);
    ?>];
    
    var missedData = [<?php 
        $missed = [];
        foreach ($daily_activity as $day) {
            $missed[] = $day[\'missed\'];
        }
        echo implode(\', \', $missed);
    ?>];
    
    var chart = new Chart(ctx, {
        type: \'bar\',
        data: {
            labels: dates,
            datasets: [{
                label: \'Total Activities\',
                data: totalData,
                backgroundColor: \'rgba(78, 115, 223, 0.5)\',
                borderColor: \'rgba(78, 115, 223, 1)\',
                borderWidth: 1
            }, {
                label: \'Deliveries\',
                data: deliveryData,
                backgroundColor: \'rgba(28, 200, 138, 0.5)\',
                borderColor: \'rgba(28, 200, 138, 1)\',
                borderWidth: 1
            }, {
                label: \'Missed\',
                data: missedData,
                backgroundColor: \'rgba(231, 74, 59, 0.5)\',
                borderColor: \'rgba(231, 74, 59, 1)\',
                borderWidth: 1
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
                    position: \'top\',
                }
            }
        }
    });
});
</script>

<?php require_once \'../includes/footer.php\'; ?>';

file_put_contents('activity/index.php', $activity_index);
echo "✅ Created: activity/index.php<br>";

// Create warehouse admin dashboard
$warehouse_dashboard = '<?php
session_start();
require_once \'config/database.php\';
require_once \'includes/auth_check.php\';
require_once \'includes/header.php\';

$database = new Database();
$db = $database->getConnection();

// Check if user is warehouse admin
if (!isset($_SESSION[\'user_role\']) || $_SESSION[\'user_role\'] !== \'warehouse_admin\') {
    header("Location: dashboard.php");
    exit();
}

// Get warehouse ID
$warehouse_id = null;
if (isset($_SESSION[\'warehouse_id\'])) {
    $warehouse_id = $_SESSION[\'warehouse_id\'];
} else {
    $stmt = $db->prepare("SELECT id FROM warehouses WHERE admin_id = ?");
    $stmt->execute([$_SESSION[\'user_id\']]);
    $result = $stmt->fetch();
    if ($result) {
        $warehouse_id = $result[\'id\'];
        $_SESSION[\'warehouse_id\'] = $warehouse_id;
    }
}

if (!$warehouse_id) {
    echo "<div class=\'alert alert-warning\'>No warehouse assigned to you.</div>";
    require_once \'includes/footer.php\';
    exit();
}

// Get warehouse details
$stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

// Get today\'s statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as today_appointments,
        SUM(CASE WHEN status = \'COMPLETED\' THEN 1 ELSE 0 END) as today_deliveries,
        SUM(CASE WHEN status = \'PENDING\' THEN 1 ELSE 0 END) as pending_appointments,
        SUM(CASE WHEN status = \'MISSED\' THEN 1 ELSE 0 END) as missed_appointments
    FROM appointments 
    WHERE warehouse_id = ? 
    AND DATE(scheduled_date) = CURDATE()
");
$stmt->execute([$warehouse_id]);
$today_stats = $stmt->fetch();

// Get recent appointments
$stmt = $db->prepare("
    SELECT a.*, u.full_name as farmer_name
    FROM appointments a
    JOIN users u ON a.farmer_id = u.id
    WHERE a.warehouse_id = ?
    ORDER BY a.scheduled_date DESC
    LIMIT 5
");
$stmt->execute([$warehouse_id]);
$recent_appointments = $stmt->fetchAll();

// Get recent deliveries
$stmt = $db->prepare("
    SELECT d.*, a.grain_type, u.full_name as farmer_name
    FROM deliveries d
    JOIN appointments a ON d.appointment_id = a.id
    JOIN users u ON a.farmer_id = u.id
    WHERE a.warehouse_id = ?
    ORDER BY d.delivered_at DESC
    LIMIT 5
");
$stmt->execute([$warehouse_id]);
$recent_deliveries = $stmt->fetchAll();

// Calculate capacity
$total_capacity = $warehouse[\'total_capacity\'];
$occupied_capacity = $warehouse[\'occupied_capacity\'];
$available_capacity = $total_capacity - $occupied_capacity;
$utilization_percent = $total_capacity > 0 ? ($occupied_capacity / $total_capacity) * 100 : 0;
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Dashboard</h1>
        <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($warehouse[\'name\']); ?></span>
    </div>
    
    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Today\'s Appointments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $today_stats[\'today_appointments\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-calendar-day fa-2x text-gray-300"></i>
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
                                Today\'s Deliveries</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $today_stats[\'today_deliveries\'] ?: 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-truck fa-2x text-gray-300"></i>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $today_stats[\'pending_appointments\'] ?: 0; ?>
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
                                Capacity Available</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($available_capacity, 2); ?> tons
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
    
    <!-- Main Content -->
    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Capacity Utilization -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Capacity Utilization</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Warehouse Utilization: <?php echo number_format($utilization_percent, 1); ?>%</strong>
                        <div class="progress mt-2" style="height: 30px;">
                            <div class="progress-bar 
                                <?php echo $utilization_percent > 90 ? \'bg-danger\' : 
                                       ($utilization_percent > 70 ? \'bg-warning\' : \'bg-success\'); ?>" 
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
                </div>
            </div>
            
            <!-- Recent Appointments -->
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Appointments</h6>
                    <a href="appointments/index.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Farmer</th>
                                    <th>Grain Type</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo date(\'M d\', strtotime($appointment[\'scheduled_date\'])); ?></td>
                                    <td><?php echo htmlspecialchars($appointment[\'farmer_name\']); ?></td>
                                    <td><span class="badge bg-info"><?php echo $appointment[\'grain_type\']; ?></span></td>
                                    <td><?php echo $appointment[\'expected_quantity\']; ?> kg</td>
                                    <td>
                                        <span class="badge bg-<?php 
                                        switch ($appointment[\'status\']) {
                                            case \'COMPLETED\': echo \'success\'; break;
                                            case \'CONFIRMED\': echo \'primary\'; break;
                                            case \'PENDING\': echo \'warning\'; break;
                                            case \'MISSED\': echo \'danger\'; break;
                                            default: echo \'secondary\';
                                        }
                                        ?>">
                                            <?php echo $appointment[\'status\']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($appointment[\'status\'] == \'CONFIRMED\'): ?>
                                        <a href="deliveries/record.php?appointment_id=<?php echo $appointment[\'id\']; ?>" 
                                           class="btn btn-sm btn-success">Record Delivery</a>
                                        <?php elseif ($appointment[\'status\'] == \'PENDING\'): ?>
                                        <a href="appointments/confirm.php?id=<?php echo $appointment[\'id\']; ?>" 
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
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="deliveries/record.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-plus-circle text-primary me-2"></i>
                            Record New Delivery
                        </a>
                        <a href="appointments/index.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-calendar-check text-success me-2"></i>
                            View Appointments
                        </a>
                        <a href="warehouse/capacity.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-bar-chart-line text-info me-2"></i>
                            Check Capacity
                        </a>
                        <a href="deliveries/index.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-truck text-warning me-2"></i>
                            View Delivery Records
                        </a>
                        <a href="activity/index.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-activity text-danger me-2"></i>
                            Monitor Activity
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Recent Deliveries -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Deliveries</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_deliveries)): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-truck fa-2x text-muted mb-3"></i>
                        <p class="text-muted">No recent deliveries</p>
                    </div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_deliveries as $delivery): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($delivery[\'farmer_name\']); ?></h6>
                                <small><?php echo date(\'H:i\', strtotime($delivery[\'delivered_at\'])); ?></small>
                            </div>
                            <p class="mb-1">
                                <span class="badge bg-info"><?php echo $delivery[\'grain_type\']; ?></span>
                                <strong><?php echo $delivery[\'actual_quantity\']; ?> kg</strong>
                            </p>
                            <?php if ($delivery[\'quality_rating\']): ?>
                            <small class="text-muted">
                                Quality: 
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?php echo $i <= $delivery[\'quality_rating\'] ? \'-fill\' : \'\'; ?> text-warning"></i>
                                <?php endfor; ?>
                            </small>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once \'includes/footer.php\'; ?>';

file_put_contents('dashboard_warehouse.php', $warehouse_dashboard);
echo "✅ Created: dashboard_warehouse.php<br>";

echo "<hr><h2 style=\"color: green;\">🎉 ALL FILES CREATED SUCCESSFULLY!</h2>";
echo "<p>Now you can access these pages:</p>";
echo "<ul>";
echo "<li><a href=\"deliveries_dashboard.php\" target=\"_blank\">Deliveries Dashboard</a></li>";
echo "<li><a href=\"dashboard_warehouse.php\" target=\"_blank\">Warehouse Admin Dashboard</a></li>";
echo "<li><a href=\"warehouse/capacity.php\" target=\"_blank\">Warehouse Capacity</a></li>";
echo "<li><a href=\"deliveries/index.php\" target=\"_blank\">Delivery Records</a></li>";
echo "<li><a href=\"deliveries/record.php\" target=\"_blank\">Record Delivery</a></li>";
echo "<li><a href=\"activity/index.php\" target=\"_blank\">Warehouse Activity</a></li>";
echo "</ul>";
echo "<p><strong>Note:</strong> Make sure you're logged in as a warehouse admin to access these pages.</p>";
?>