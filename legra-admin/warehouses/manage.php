<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'add';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

// Get warehouse data if editing
$warehouse = null;
if ($action == 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
    $stmt->execute([$id]);
    $warehouse = $stmt->fetch();
    if (!$warehouse) {
        $error = "Warehouse not found!";
        $action = 'add';
    }
}

// Get all warehouse admins
$admin_stmt = $db->prepare("SELECT id, full_name, username FROM users WHERE role = 'warehouse_admin' AND is_active = 1");
$admin_stmt->execute();
$admins = $admin_stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $location = sanitize_input($_POST['location']);
    $total_capacity = floatval($_POST['total_capacity']);
    $admin_id = !empty($_POST['admin_id']) ? intval($_POST['admin_id']) : null;
    
    // Validate
    if (empty($name) || empty($location) || $total_capacity <= 0) {
        $error = "Please fill all required fields with valid data!";
    } else {
        if ($action == 'add') {
            // Check if warehouse name exists
            $check = $db->prepare("SELECT id FROM warehouses WHERE name = ?");
            $check->execute([$name]);
            if ($check->rowCount() > 0) {
                $error = "Warehouse name already exists!";
            } else {
                $stmt = $db->prepare("INSERT INTO warehouses (name, location, total_capacity, admin_id) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $location, $total_capacity, $admin_id])) {
                    $success = "Warehouse added successfully!";
                    $warehouse = null; // Clear form
                } else {
                    $error = "Failed to add warehouse.";
                }
            }
        } elseif ($action == 'edit' && $id > 0) {
            // Check if warehouse name exists (excluding current)
            $check = $db->prepare("SELECT id FROM warehouses WHERE name = ? AND id != ?");
            $check->execute([$name, $id]);
            if ($check->rowCount() > 0) {
                $error = "Warehouse name already exists!";
            } else {
                $stmt = $db->prepare("UPDATE warehouses SET name = ?, location = ?, total_capacity = ?, admin_id = ? WHERE id = ?");
                if ($stmt->execute([$name, $location, $total_capacity, $admin_id, $id])) {
                    $success = "Warehouse updated successfully!";
                    // Refresh warehouse data
                    $stmt = $db->prepare("SELECT * FROM warehouses WHERE id = ?");
                    $stmt->execute([$id]);
                    $warehouse = $stmt->fetch();
                } else {
                    $error = "Failed to update warehouse.";
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && $id > 0) {
    $stmt = $db->prepare("DELETE FROM warehouses WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: index.php?success=deleted");
        exit();
    } else {
        $error = "Failed to delete warehouse. It may have related data.";
    }
}
?>

<div class="container-fluid mt-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Warehouses</a></li>
            <li class="breadcrumb-item active">
                <?php echo $action == 'add' ? 'Add New' : 'Edit'; ?> Warehouse
            </li>
        </ol>
    </nav>
    
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <?php echo $action == 'add' ? 'Add New Warehouse' : 'Edit Warehouse'; ?>
                    </h6>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to List
                    </a>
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
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Warehouse Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo $warehouse ? htmlspecialchars($warehouse['name']) : ''; ?>" 
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="location" class="form-label">Location *</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?php echo $warehouse ? htmlspecialchars($warehouse['location']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="total_capacity" class="form-label">Total Capacity (tons) *</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="total_capacity" name="total_capacity" 
                                           step="0.01" min="0.01" 
                                           value="<?php echo $warehouse ? $warehouse['total_capacity'] : ''; ?>" 
                                           required>
                                    <span class="input-group-text">tons</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="admin_id" class="form-label">Warehouse Admin</label>
                                <select class="form-control" id="admin_id" name="admin_id">
                                    <option value="">-- Select Admin --</option>
                                    <?php foreach ($admins as $admin): ?>
                                    <option value="<?php echo $admin['id']; ?>"
                                        <?php echo ($warehouse && $warehouse['admin_id'] == $admin['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($admin['full_name'] . ' (' . $admin['username'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Leave empty if not assigned yet</div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action == 'add' ? 'Add Warehouse' : 'Update Warehouse'; ?>
                                </button>
                                <a href="index.php" class="btn btn-secondary">Cancel</a>
                                
                                <?php if ($action == 'edit'): ?>
                                <button type="button" class="btn btn-danger float-end" 
                                        onclick="confirmDelete(<?php echo $id; ?>)">
                                    <i class="bi bi-trash"></i> Delete Warehouse
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('⚠️ WARNING: Deleting this warehouse will also delete all related zones and appointments!\n\nAre you sure you want to delete?')) {
        window.location.href = 'manage.php?action=delete&id=' + id;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>