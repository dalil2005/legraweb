<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

$warehouse_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

// Get warehouse details
$stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
$stmt->execute([$warehouse_id]);
$warehouse = $stmt->fetch();

if (!$warehouse) {
    header("Location: index.php?error=not_found");
    exit();
}

// Get zones for this warehouse
$zone_stmt = $db->prepare("SELECT * FROM warehouse_zones WHERE warehouse_id = ? ORDER BY zone_code");
$zone_stmt->execute([$warehouse_id]);
$zones = $zone_stmt->fetchAll();

// Calculate statistics
$total_capacity = 0;
$total_occupied = 0;
foreach ($zones as $zone) {
    $total_capacity += $zone['max_capacity'];
    $total_occupied += $zone['current_load'];
}
$available_capacity = $warehouse['total_capacity'] - $total_capacity;

// Handle add/edit zone
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['zone_action'])) {
    $zone_id = isset($_POST['zone_id']) ? intval($_POST['zone_id']) : 0;
    $zone_code = sanitize_input($_POST['zone_code']);
    $zone_name = sanitize_input($_POST['zone_name']);
    $grain_type = sanitize_input($_POST['grain_type']);
    $max_capacity = floatval($_POST['max_capacity']);
    
    // Validate
    if (empty($zone_code) || empty($zone_name) || $max_capacity <= 0) {
        $error = "Please fill all required fields!";
    } elseif ($max_capacity > $available_capacity + ($zone_id > 0 ? $zones[array_search($zone_id, array_column($zones, 'id'))]['max_capacity'] : 0)) {
        $error = "Zone capacity exceeds available warehouse capacity!";
    } else {
        if ($_POST['zone_action'] == 'add') {
            // Check if zone code exists
            $check = $db->prepare("SELECT id FROM warehouse_zones WHERE warehouse_id = ? AND zone_code = ?");
            $check->execute([$warehouse_id, $zone_code]);
            if ($check->rowCount() > 0) {
                $error = "Zone code already exists in this warehouse!";
            } else {
                $stmt = $db->prepare("INSERT INTO warehouse_zones (warehouse_id, zone_code, zone_name, grain_type, max_capacity) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$warehouse_id, $zone_code, $zone_name, $grain_type, $max_capacity])) {
                    $success = "Zone added successfully!";
                    header("Location: capacity.php?id=$warehouse_id&success=added");
                    exit();
                } else {
                    $error = "Failed to add zone.";
                }
            }
        } elseif ($_POST['zone_action'] == 'edit') {
            $stmt = $db->prepare("UPDATE warehouse_zones SET zone_code = ?, zone_name = ?, grain_type = ?, max_capacity = ? WHERE id = ?");
            if ($stmt->execute([$zone_code, $zone_name, $grain_type, $max_capacity, $zone_id])) {
                $success = "Zone updated successfully!";
                header("Location: capacity.php?id=$warehouse_id&success=updated");
                exit();
            } else {
                $error = "Failed to update zone.";
            }
        }
    }
}

// Handle delete zone
if (isset($_GET['delete_zone'])) {
    $zone_id = intval($_GET['delete_zone']);
    $stmt = $db->prepare("DELETE FROM warehouse_zones WHERE id = ? AND warehouse_id = ?");
    if ($stmt->execute([$zone_id, $warehouse_id])) {
        header("Location: capacity.php?id=$warehouse_id&success=zone_deleted");
        exit();
    } else {
        $error = "Failed to delete zone. It may have related appointments.";
    }
}
?>

<div class="container-fluid mt-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Warehouses</a></li>
            <li class="breadcrumb-item active">Manage Capacity</li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        Warehouse: <?php echo htmlspecialchars($warehouse['name']); ?>
                    </h6>
                    <span class="badge bg-info">Total Capacity: <?php echo $warehouse['total_capacity']; ?> tons</span>
                </div>
                <div class="card-body">
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php 
                        $messages = [
                            'added' => 'Zone added successfully!',
                            'updated' => 'Zone updated successfully!',
                            'zone_deleted' => 'Zone deleted successfully!'
                        ];
                        echo $messages[$_GET['success']] ?? 'Operation successful!';
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Capacity Overview -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Total Capacity</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo number_format($warehouse['total_capacity'], 2); ?> tons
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
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Allocated to Zones</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo number_format($total_capacity, 2); ?> tons
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="bi bi-boxes fa-2x text-gray-300"></i>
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
                                                Available for New Zones</div>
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
                        
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                Currently Occupied</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo number_format($total_occupied, 2); ?> tons
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="bi bi-box-seam-fill fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Add/Edit Zone Form -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <?php echo isset($_GET['edit_zone']) ? 'Edit Zone' : 'Add New Zone'; ?>
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php 
                            $edit_zone = null;
                            if (isset($_GET['edit_zone'])) {
                                $edit_id = intval($_GET['edit_zone']);
                                foreach ($zones as $zone) {
                                    if ($zone['id'] == $edit_id) {
                                        $edit_zone = $zone;
                                        break;
                                    }
                                }
                            }
                            ?>
                            <form method="POST" action="">
                                <input type="hidden" name="zone_action" value="<?php echo $edit_zone ? 'edit' : 'add'; ?>">
                                <input type="hidden" name="zone_id" value="<?php echo $edit_zone ? $edit_zone['id'] : 0; ?>">
                                
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label for="zone_code" class="form-label">Zone Code *</label>
                                        <input type="text" class="form-control" id="zone_code" name="zone_code" 
                                               value="<?php echo $edit_zone ? htmlspecialchars($edit_zone['zone_code']) : ''; ?>" 
                                               required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="zone_name" class="form-label">Zone Name *</label>
                                        <input type="text" class="form-control" id="zone_name" name="zone_name" 
                                               value="<?php echo $edit_zone ? htmlspecialchars($edit_zone['zone_name']) : ''; ?>" 
                                               required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="grain_type" class="form-label">Grain Type *</label>
                                        <select class="form-control" id="grain_type" name="grain_type" required>
                                            <option value="">-- Select Grain --</option>
                                            <option value="WHEAT" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'WHEAT') ? 'selected' : ''; ?>>Wheat</option>
                                            <option value="CORN" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'CORN') ? 'selected' : ''; ?>>Corn</option>
                                            <option value="RICE" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'RICE') ? 'selected' : ''; ?>>Rice</option>
                                            <option value="BARLEY" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'BARLEY') ? 'selected' : ''; ?>>Barley</option>
                                            <option value="OTHER" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'OTHER') ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="max_capacity" class="form-label">Max Capacity (tons) *</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="max_capacity" name="max_capacity" 
                                                   step="0.01" min="0.01" max="<?php echo $available_capacity + ($edit_zone ? $edit_zone['max_capacity'] : 0); ?>" 
                                                   value="<?php echo $edit_zone ? $edit_zone['max_capacity'] : ''; ?>" 
                                                   required>
                                            <span class="input-group-text">tons</span>
                                        </div>
                                        <div class="form-text">
                                            Max available: <?php echo number_format($available_capacity + ($edit_zone ? $edit_zone['max_capacity'] : 0), 2); ?> tons
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12">
                                        <button type="submit" class="btn btn-primary">
                                            <?php echo $edit_zone ? 'Update Zone' : 'Add Zone'; ?>
                                        </button>
                                        <?php if ($edit_zone): ?>
                                        <a href="capacity.php?id=<?php echo $warehouse_id; ?>" class="btn btn-secondary">Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Zones List -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Warehouse Zones</h6>
                            <span class="badge bg-primary"><?php echo count($zones); ?> Zones</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($zones)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inboxes fa-3x text-muted mb-3"></i>
                                <h5>No Zones Found</h5>
                                <p class="text-muted">Add zones to organize storage by grain type.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Zone Code</th>
                                            <th>Zone Name</th>
                                            <th>Grain Type</th>
                                            <th>Capacity</th>
                                            <th>Current Load</th>
                                            <th>Usage</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($zones as $zone): 
                                            $usage_percent = ($zone['current_load'] / $zone['max_capacity']) * 100;
                                        ?>
                                        <tr>
                                            <td><strong><?php echo $zone['zone_code']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($zone['zone_name']); ?></td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $zone['grain_type']; ?></span>
                                            </td>
                                            <td><?php echo number_format($zone['max_capacity'], 2); ?> tons</td>
                                            <td><?php echo number_format($zone['current_load'], 2); ?> tons</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                        <div class="progress-bar 
                                                            <?php echo $usage_percent > 90 ? 'bg-danger' : ($usage_percent > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                                            role="progressbar" 
                                                            style="width: <?php echo min($usage_percent, 100); ?>%">
                                                        </div>
                                                    </div>
                                                    <span class="text-nowrap"><?php echo number_format($usage_percent, 1); ?>%</span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($zone['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="capacity.php?id=<?php echo $warehouse_id; ?>&edit_zone=<?php echo $zone['id']; ?>" 
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="#" class="btn btn-outline-danger" title="Delete"
                                                       onclick="confirmDeleteZone(<?php echo $zone['id']; ?>)">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                    <a href="#" class="btn btn-outline-<?php echo $zone['is_active'] ? 'warning' : 'success'; ?>" 
                                                       title="<?php echo $zone['is_active'] ? 'Deactivate' : 'Activate'; ?>"
                                                       onclick="toggleZoneStatus(<?php echo $zone['id']; ?>, <?php echo $zone['is_active'] ? 0 : 1; ?>)">
                                                        <i class="bi bi-power"></i>
                                                    </a>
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
            </div>
        </div>
    </div>
</div>

<script>
function confirmDeleteZone(zoneId) {
    if (confirm('Delete this zone? Any related appointments will lose zone assignment.')) {
        window.location.href = 'capacity.php?id=<?php echo $warehouse_id; ?>&delete_zone=' + zoneId;
    }
}

function toggleZoneStatus(zoneId, newStatus) {
    if (confirm(newStatus ? 'Activate this zone?' : 'Deactivate this zone? New appointments cannot be assigned to inactive zones.')) {
        window.location.href = 'toggle_zone.php?id=' + zoneId + '&status=' + newStatus + '&warehouse_id=<?php echo $warehouse_id; ?>';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>