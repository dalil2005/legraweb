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

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : 'view';
$zone_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $zone_code = sanitize_input($_POST['zone_code']);
    $zone_name = sanitize_input($_POST['zone_name']);
    $grain_type = sanitize_input($_POST['grain_type']);
    $max_capacity = floatval($_POST['max_capacity']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (isset($_POST['add_zone'])) {
        // Add new zone
        if (empty($zone_code) || empty($zone_name) || empty($grain_type) || $max_capacity <= 0) {
            $error = "Please fill all required fields with valid values.";
        } else {
            // Check if zone code already exists
            $check = $db->prepare("SELECT id FROM warehouse_zones WHERE warehouse_id = ? AND zone_code = ?");
            $check->execute([$warehouse_id, $zone_code]);
            
            if ($check->rowCount() > 0) {
                $error = "Zone code already exists in this warehouse.";
            } else {
                // Calculate total allocated capacity
                $stmt = $db->prepare("SELECT SUM(max_capacity) as total_allocated FROM warehouse_zones WHERE warehouse_id = ?");
                $stmt->execute([$warehouse_id]);
                $result = $stmt->fetch();
                $total_allocated = $result['total_allocated'] ?: 0;
                
                // Check if new zone exceeds warehouse capacity
                if ($total_allocated + $max_capacity > $warehouse['total_capacity']) {
                    $error = "Adding this zone would exceed warehouse capacity. Available: " . 
                            number_format($warehouse['total_capacity'] - $total_allocated, 2) . " tons";
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO warehouse_zones (warehouse_id, zone_code, zone_name, grain_type, max_capacity, is_active, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    if ($stmt->execute([$warehouse_id, $zone_code, $zone_name, $grain_type, $max_capacity, $is_active, $_SESSION['user_id']])) {
                        $success = "Zone added successfully!";
                    } else {
                        $error = "Failed to add zone. Please try again.";
                    }
                }
            }
        }
    }
    elseif (isset($_POST['edit_zone'])) {
        // Edit existing zone
        if (empty($zone_code) || empty($zone_name) || empty($grain_type) || $max_capacity <= 0) {
            $error = "Please fill all required fields with valid values.";
        } else {
            // Check if zone code already exists (excluding current zone)
            $check = $db->prepare("SELECT id FROM warehouse_zones WHERE warehouse_id = ? AND zone_code = ? AND id != ?");
            $check->execute([$warehouse_id, $zone_code, $zone_id]);
            
            if ($check->rowCount() > 0) {
                $error = "Zone code already exists in this warehouse.";
            } else {
                // Get current zone capacity
                $stmt = $db->prepare("SELECT max_capacity FROM warehouse_zones WHERE id = ?");
                $stmt->execute([$zone_id]);
                $current_zone = $stmt->fetch();
                $current_capacity = $current_zone['max_capacity'];
                
                // Calculate total allocated capacity (excluding current zone)
                $stmt = $db->prepare("SELECT SUM(max_capacity) as total_allocated FROM warehouse_zones WHERE warehouse_id = ? AND id != ?");
                $stmt->execute([$warehouse_id, $zone_id]);
                $result = $stmt->fetch();
                $total_allocated = $result['total_allocated'] ?: 0;
                
                // Check if new capacity exceeds warehouse capacity
                if ($total_allocated + $max_capacity > $warehouse['total_capacity']) {
                    $error = "New capacity would exceed warehouse capacity. Available: " . 
                            number_format($warehouse['total_capacity'] - $total_allocated, 2) . " tons";
                } else {
                    $stmt = $db->prepare("
                        UPDATE warehouse_zones 
                        SET zone_code = ?, zone_name = ?, grain_type = ?, max_capacity = ?, is_active = ?, updated_at = NOW()
                        WHERE id = ? AND warehouse_id = ?
                    ");
                    
                    if ($stmt->execute([$zone_code, $zone_name, $grain_type, $max_capacity, $is_active, $zone_id, $warehouse_id])) {
                        $success = "Zone updated successfully!";
                    } else {
                        $error = "Failed to update zone. Please try again.";
                    }
                }
            }
        }
    }
    elseif (isset($_POST['update_capacity'])) {
        // Update warehouse total capacity
        $new_capacity = floatval($_POST['total_capacity']);
        
        if ($new_capacity <= 0) {
            $error = "Please enter a valid capacity.";
        } elseif ($new_capacity < $warehouse['occupied_capacity']) {
            $error = "New capacity cannot be less than currently occupied capacity (" . 
                    number_format($warehouse['occupied_capacity'], 2) . " tons).";
        } else {
            $stmt = $db->prepare("UPDATE warehouses SET total_capacity = ? WHERE id = ?");
            
            if ($stmt->execute([$new_capacity, $warehouse_id])) {
                $success = "Warehouse capacity updated successfully!";
                // Refresh warehouse data
                $stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
                $stmt->execute([$warehouse_id]);
                $warehouse = $stmt->fetch();
            } else {
                $error = "Failed to update warehouse capacity.";
            }
        }
    }
}

// Handle delete action
if ($action == 'delete' && $zone_id > 0) {
    // Check if zone has any appointments or deliveries
    $check = $db->prepare("
        SELECT COUNT(*) as appointment_count 
        FROM appointments 
        WHERE zone_id = ?
    ");
    $check->execute([$zone_id]);
    $result = $check->fetch();
    
    if ($result['appointment_count'] > 0) {
        $error = "Cannot delete zone because it has associated appointments. Please reassign appointments first.";
    } else {
        $stmt = $db->prepare("DELETE FROM warehouse_zones WHERE id = ? AND warehouse_id = ?");
        if ($stmt->execute([$zone_id, $warehouse_id])) {
            $success = "Zone deleted successfully!";
        } else {
            $error = "Failed to delete zone.";
        }
    }
}

// Get zones for this warehouse
$stmt = $db->prepare("
    SELECT z.*, u.full_name as created_by_name
    FROM warehouse_zones z
    LEFT JOIN users u ON z.created_by = u.id
    WHERE z.warehouse_id = ?
    ORDER BY z.grain_type, z.zone_code
");
$stmt->execute([$warehouse_id]);
$zones = $stmt->fetchAll();

// Calculate statistics
$total_zones = count($zones);
$total_allocated_capacity = 0;
$total_current_load = 0;
$zones_by_grain = [];

foreach ($zones as $zone) {
    $total_allocated_capacity += $zone['max_capacity'];
    $total_current_load += $zone['current_load'];
    
    if (!isset($zones_by_grain[$zone['grain_type']])) {
        $zones_by_grain[$zone['grain_type']] = [
            'count' => 0,
            'capacity' => 0,
            'load' => 0
        ];
    }
    $zones_by_grain[$zone['grain_type']]['count']++;
    $zones_by_grain[$zone['grain_type']]['capacity'] += $zone['max_capacity'];
    $zones_by_grain[$zone['grain_type']]['load'] += $zone['current_load'];
}

$available_capacity = $warehouse['total_capacity'] - $total_allocated_capacity;
$warehouse_utilization = $warehouse['total_capacity'] > 0 ? ($warehouse['occupied_capacity'] / $warehouse['total_capacity']) * 100 : 0;

// Get zone for editing
$edit_zone = null;
if ($action == 'edit' && $zone_id > 0) {
    $stmt = $db->prepare("SELECT * FROM warehouse_zones WHERE id = ? AND warehouse_id = ?");
    $stmt->execute([$zone_id, $warehouse_id]);
    $edit_zone = $stmt->fetch();
    
    if (!$edit_zone) {
        $error = "Zone not found or you don't have permission to edit it.";
        $action = 'view';
    }
}


?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouse Capacity Management</h1>
        <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($warehouse['name']); ?></span>
    </div>
    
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
    </div>
    <?php endif; ?>
    
    <!-- Warehouse Capacity Overview -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Warehouse Capacity Overview</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-4">
                        <strong>Warehouse Capacity: <?php echo number_format($warehouse_utilization, 1); ?>% Utilized</strong>
                        <div class="progress mt-2" style="height: 30px;">
                            <div class="progress-bar 
                                <?php echo $warehouse_utilization > 90 ? 'bg-danger' : 
                                       ($warehouse_utilization > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                role="progressbar" 
                                style="width: <?php echo min($warehouse_utilization, 100); ?>%">
                                <?php echo number_format($warehouse_utilization, 1); ?>%
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-4">
                                <small>Total: <?php echo number_format($warehouse['total_capacity'], 2); ?> tons</small>
                            </div>
                            <div class="col-md-4">
                                <small>Occupied: <?php echo number_format($warehouse['occupied_capacity'], 2); ?> tons</small>
                            </div>
                            <div class="col-md-4">
                                <small>Available: <?php echo number_format($warehouse['total_capacity'] - $warehouse['occupied_capacity'], 2); ?> tons</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Update Warehouse Capacity Form -->
                    <form method="POST" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-8">
                                <label for="total_capacity" class="form-label">Update Total Warehouse Capacity</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="total_capacity" name="total_capacity" 
                                           step="0.01" min="<?php echo $warehouse['occupied_capacity']; ?>" 
                                           value="<?php echo $warehouse['total_capacity']; ?>" required>
                                    <span class="input-group-text">tons</span>
                                </div>
                                <div class="form-text">
                                    Minimum: <?php echo number_format($warehouse['occupied_capacity'], 2); ?> tons (currently occupied)
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" name="update_capacity" class="btn btn-primary">
                                        Update Capacity
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6>Zone Allocation Summary</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td>Total Zones:</td>
                                    <td class="text-end"><?php echo $total_zones; ?></td>
                                </tr>
                                <tr>
                                    <td>Allocated to Zones:</td>
                                    <td class="text-end"><?php echo number_format($total_allocated_capacity, 2); ?> tons</td>
                                </tr>
                                <tr>
                                    <td>Available for New Zones:</td>
                                    <td class="text-end"><?php echo number_format($available_capacity, 2); ?> tons</td>
                                </tr>
                                <tr>
                                    <td>Current Zone Load:</td>
                                    <td class="text-end"><?php echo number_format($total_current_load, 2); ?> tons</td>
                                </tr>
                                <tr class="table-active">
                                    <td><strong>Zone Utilization:</strong></td>
                                    <td class="text-end">
                                        <strong>
                                            <?php echo $total_allocated_capacity > 0 ? 
                                                number_format(($total_current_load / $total_allocated_capacity) * 100, 1) : 0; ?>%
                                        </strong>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Zone Management -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <?php echo $action == 'add' ? 'Add New Zone' : ($action == 'edit' ? 'Edit Zone' : 'Storage Zones Management'); ?>
            </h6>
            <?php if ($action == 'view'): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addZoneModal">
                <i class="bi bi-plus-circle"></i> Add New Zone
            </button>
            <?php endif; ?>
        </div>
        <div class="card-body">
            
            <?php if ($action == 'add' || $action == 'edit'): ?>
            <!-- Add/Edit Zone Form -->
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h6><?php echo $action == 'add' ? 'Add New Storage Zone' : 'Edit Storage Zone'; ?></h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="zone_code" class="form-label">Zone Code *</label>
                                        <input type="text" class="form-control" id="zone_code" name="zone_code" 
                                               value="<?php echo $edit_zone ? htmlspecialchars($edit_zone['zone_code']) : ''; ?>" 
                                               required>
                                        <div class="form-text">Unique code for the zone (e.g., A, B-1, C-COLD)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="zone_name" class="form-label">Zone Name *</label>
                                        <input type="text" class="form-control" id="zone_name" name="zone_name" 
                                               value="<?php echo $edit_zone ? htmlspecialchars($edit_zone['zone_name']) : ''; ?>" 
                                               required>
                                        <div class="form-text">Descriptive name (e.g., Wheat Storage, Cold Storage)</div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="grain_type" class="form-label">Grain Type *</label>
                                        <select class="form-control" id="grain_type" name="grain_type" required>
                                            <option value="">-- Select Grain Type --</option>
                                            <option value="WHEAT" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'WHEAT') ? 'selected' : ''; ?>>Wheat</option>
                                            <option value="CORN" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'CORN') ? 'selected' : ''; ?>>Corn</option>
                                            <option value="RICE" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'RICE') ? 'selected' : ''; ?>>Rice</option>
                                            <option value="BARLEY" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'BARLEY') ? 'selected' : ''; ?>>Barley</option>
                                            <option value="OTHER" <?php echo ($edit_zone && $edit_zone['grain_type'] == 'OTHER') ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="max_capacity" class="form-label">Maximum Capacity (tons) *</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="max_capacity" name="max_capacity" 
                                                   step="0.01" min="0.01" 
                                                   max="<?php echo $available_capacity + ($edit_zone ? $edit_zone['max_capacity'] : 0); ?>"
                                                   value="<?php echo $edit_zone ? $edit_zone['max_capacity'] : ''; ?>" 
                                                   required>
                                            <span class="input-group-text">tons</span>
                                        </div>
                                        <div class="form-text">
                                            Max available: <?php echo number_format($available_capacity + ($edit_zone ? $edit_zone['max_capacity'] : 0), 2); ?> tons
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                                   <?php echo (!$edit_zone || $edit_zone['is_active']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_active">
                                                Zone is active (can accept new appointments)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12">
                                        <?php if ($action == 'add'): ?>
                                        <button type="submit" name="add_zone" class="btn btn-success">
                                            <i class="bi bi-plus-circle"></i> Add Zone
                                        </button>
                                        <?php else: ?>
                                        <button type="submit" name="edit_zone" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Update Zone
                                        </button>
                                        <?php endif; ?>
                                        <a href="manage.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <!-- Zones List -->
            <div class="row">
                <!-- Grain Type Summary -->
                <div class="col-md-12 mb-4">
                    <h6>Capacity by Grain Type</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Grain Type</th>
                                    <th>Zones</th>
                                    <th>Total Capacity</th>
                                    <th>Current Load</th>
                                    <th>Available</th>
                                    <th>Utilization</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($zones_by_grain as $grain_type => $data): 
                                    $available = $data['capacity'] - $data['load'];
                                    $utilization = $data['capacity'] > 0 ? ($data['load'] / $data['capacity']) * 100 : 0;
                                ?>
                                <tr>
                                    <td><span class="badge bg-info"><?php echo $grain_type; ?></span></td>
                                    <td><?php echo $data['count']; ?></td>
                                    <td><?php echo number_format($data['capacity'], 2); ?> tons</td>
                                    <td><?php echo number_format($data['load'], 2); ?> tons</td>
                                    <td><?php echo number_format($available, 2); ?> tons</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                                <div class="progress-bar 
                                                    <?php echo $utilization > 90 ? 'bg-danger' : ($utilization > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                                    role="progressbar" 
                                                    style="width: <?php echo min($utilization, 100); ?>%">
                                                </div>
                                            </div>
                                            <span class="text-nowrap"><?php echo number_format($utilization, 1); ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Zones Table -->
                <div class="col-md-12">
                    <h6>All Storage Zones</h6>
                    <?php if (empty($zones)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inboxes fa-3x text-muted mb-3"></i>
                        <h5>No Storage Zones</h5>
                        <p class="text-muted">Add your first storage zone to get started.</p>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addZoneModal">
                            <i class="bi bi-plus-circle"></i> Add First Zone
                        </button>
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
                                    <th>Utilization</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($zones as $zone): 
                                    $zone_available = $zone['max_capacity'] - $zone['current_load'];
                                    $zone_utilization = $zone['max_capacity'] > 0 ? ($zone['current_load'] / $zone['max_capacity']) * 100 : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo $zone['zone_code']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($zone['zone_name']); ?></td>
                                    <td><span class="badge bg-info"><?php echo $zone['grain_type']; ?></span></td>
                                    <td><?php echo number_format($zone['max_capacity'], 2); ?> tons</td>
                                    <td><?php echo number_format($zone['current_load'], 2); ?> tons</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                <div class="progress-bar 
                                                    <?php echo $zone_utilization > 90 ? 'bg-danger' : ($zone_utilization > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                                    role="progressbar" 
                                                    style="width: <?php echo min($zone_utilization, 100); ?>%">
                                                </div>
                                            </div>
                                            <span class="text-nowrap"><?php echo number_format($zone_utilization, 1); ?>%</span>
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
                                        <?php echo $zone['created_by_name'] ? htmlspecialchars($zone['created_by_name']) : 'System'; ?>
                                        <br><small class="text-muted">
                                            <?php echo date('M d, Y', strtotime($zone['updated_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="manage.php?action=edit&id=<?php echo $zone['id']; ?>" 
                                               class="btn btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="#" class="btn btn-outline-danger" title="Delete"
                                               onclick="confirmDelete(<?php echo $zone['id']; ?>, '<?php echo $zone['zone_code']; ?>')">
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
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Zone Modal -->
<div class="modal fade" id="addZoneModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Storage Zone</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="manage.php?action=add">
                    <div class="mb-3">
                        <label for="modal_zone_code" class="form-label">Zone Code *</label>
                        <input type="text" class="form-control" id="modal_zone_code" name="zone_code" required>
                        <div class="form-text">Unique code (e.g., A, B-1, C-COLD)</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="modal_zone_name" class="form-label">Zone Name *</label>
                        <input type="text" class="form-control" id="modal_zone_name" name="zone_name" required>
                        <div class="form-text">Descriptive name (e.g., Wheat Storage)</div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="modal_grain_type" class="form-label">Grain Type *</label>
                            <select class="form-control" id="modal_grain_type" name="grain_type" required>
                                <option value="">-- Select --</option>
                                <option value="WHEAT">Wheat</option>
                                <option value="CORN">Corn</option>
                                <option value="RICE">Rice</option>
                                <option value="BARLEY">Barley</option>
                                <option value="OTHER">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_max_capacity" class="form-label">Capacity (tons) *</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="modal_max_capacity" name="max_capacity" 
                                       step="0.01" min="0.01" max="<?php echo $available_capacity; ?>" required>
                                <span class="input-group-text">tons</span>
                            </div>
                            <div class="form-text">Max: <?php echo number_format($available_capacity, 2); ?> tons</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="modal_is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="modal_is_active">
                                Zone is active
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="add_zone" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Add Zone
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(zoneId, zoneCode) {
    if (confirm('Are you sure you want to delete zone "' + zoneCode + '"?\n\nThis action cannot be undone!')) {
        window.location.href = 'manage.php?action=delete&id=' + zoneId;
    }
}

function toggleZoneStatus(zoneId, newStatus) {
    var action = newStatus ? 'activate' : 'deactivate';
    var message = newStatus ? 
        'Activate this zone? New appointments can be assigned to it.' :
        'Deactivate this zone? No new appointments will be assigned to it.';
    
    if (confirm(message)) {
        window.location.href = 'toggle_zone.php?id=' + zoneId + '&status=' + newStatus;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>