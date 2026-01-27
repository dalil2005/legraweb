<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/auth_check.php';

// Only system admins can access this page
if (!isSystemAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

// Handle different actions
switch ($action) {
    case 'add':
    case 'edit':
        // Add/Edit admin
        $admin = null;
        if ($action == 'edit' && $id > 0) {
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND (role = 'system_admin' OR role = 'warehouse_admin')");
            $stmt->execute([$id]);
            $admin = $stmt->fetch();
            if (!$admin) {
                $error = "Admin not found!";
                $action = 'list';
            }
        }
        
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $username = sanitize_input($_POST['username']);
            $email = sanitize_input($_POST['email']);
            $full_name = sanitize_input($_POST['full_name']);
            $role = sanitize_input($_POST['role']);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            // Password handling
            $password_update = !empty($_POST['password']);
            $password = $password_update ? $_POST['password'] : '';
            $confirm_password = $password_update ? $_POST['confirm_password'] : '';
            
            // Validate
            if (empty($username) || empty($email) || empty($full_name)) {
                $error = "Please fill all required fields!";
            } elseif ($password_update && $password !== $confirm_password) {
                $error = "Passwords do not match!";
            } elseif ($password_update && strlen($password) < 8) {
                $error = "Password must be at least 8 characters!";
            } else {
                if ($action == 'add') {
                    // Check if username/email exists
                    $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    $check->execute([$username, $email]);
                    if ($check->rowCount() > 0) {
                        $error = "Username or email already exists!";
                    } else {
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("INSERT INTO users (username, email, full_name, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
                        if ($stmt->execute([$username, $email, $full_name, $password_hash, $role, $is_active])) {
                            $success = "Admin added successfully!";
                            header("Location: manage.php?success=added");
                            exit();
                        } else {
                            $error = "Failed to add admin.";
                        }
                    }
                } elseif ($action == 'edit') {
                    // Check if username/email exists (excluding current)
                    $check = $db->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
                    $check->execute([$username, $email, $id]);
                    if ($check->rowCount() > 0) {
                        $error = "Username or email already exists!";
                    } else {
                        if ($password_update) {
                            $password_hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, password_hash = ?, role = ?, is_active = ? WHERE id = ?");
                            $execute_result = $stmt->execute([$username, $email, $full_name, $password_hash, $role, $is_active, $id]);
                        } else {
                            $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, is_active = ? WHERE id = ?");
                            $execute_result = $stmt->execute([$username, $email, $full_name, $role, $is_active, $id]);
                        }
                        
                        if ($execute_result) {
                            $success = "Admin updated successfully!";
                            header("Location: manage.php?success=updated");
                            exit();
                        } else {
                            $error = "Failed to update admin.";
                        }
                    }
                }
            }
            
            // Refresh admin data if editing
            if ($action == 'edit' && $id > 0) {
                $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $admin = $stmt->fetch();
            }
        }
        break;
        
    case 'delete':
        if ($id > 0) {
            // Don't allow deleting yourself
            if ($id == $_SESSION['user_id']) {
                $error = "You cannot delete your own account!";
            } else {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND (role = 'system_admin' OR role = 'warehouse_admin')");
                if ($stmt->execute([$id])) {
                    $success = "Admin deleted successfully!";
                } else {
                    $error = "Failed to delete admin. They may have related data.";
                }
            }
            $action = 'list';
        }
        break;
        
    case 'list':
    default:
        // List all admins
        $stmt = $db->prepare("SELECT * FROM users WHERE role IN ('system_admin', 'warehouse_admin') ORDER BY role, full_name");
        $stmt->execute();
        $admins = $stmt->fetchAll();
        break;
}

// If listing, show the list
if ($action == 'list'):
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Administrator Management</h1>
        <a href="manage.php?action=add" class="btn btn-primary">
            <i class="bi bi-person-plus me-1"></i> Add New Admin
        </a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php 
        $messages = [
            'added' => 'Admin added successfully!',
            'updated' => 'Admin updated successfully!'
        ];
        echo $messages[$_GET['success']] ?? 'Operation successful!';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">System Administrators</h6>
        </div>
        <div class="card-body">
            <?php 
            $system_admins = array_filter($admins, fn($a) => $a['role'] == 'system_admin');
            $warehouse_admins = array_filter($admins, fn($a) => $a['role'] == 'warehouse_admin');
            ?>
            
            <h6 class="mb-3">System Admins</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($system_admins as $admin): ?>
                        <tr>
                            <td><?php echo $admin['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($admin['full_name']); ?></strong>
                                <?php if ($admin['id'] == $_SESSION['user_id']): ?>
                                    <span class="badge bg-info">You</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td>
                                <?php if ($admin['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($admin['last_login']): ?>
                                    <?php echo date('M d, Y', strtotime($admin['last_login'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">Never</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="manage.php?action=edit&id=<?php echo $admin['id']; ?>" 
                                       class="btn btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                                    <a href="#" class="btn btn-outline-danger"
                                       onclick="confirmDelete(<?php echo $admin['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <h6 class="mb-3">Warehouse Admins</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Assigned Warehouse</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($warehouse_admins as $admin): 
                            // Get assigned warehouse
                            $stmt = $db->prepare("SELECT name FROM warehouses WHERE admin_id = ?");
                            $stmt->execute([$admin['id']]);
                            $warehouse = $stmt->fetch();
                        ?>
                        <tr>
                            <td><?php echo $admin['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($admin['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td>
                                <?php if ($admin['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($admin['last_login']): ?>
                                    <?php echo date('M d, Y', strtotime($admin['last_login'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">Never</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($warehouse): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($warehouse['name']); ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="manage.php?action=edit&id=<?php echo $admin['id']; ?>" 
                                       class="btn btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="#" class="btn btn-outline-danger"
                                       onclick="confirmDelete(<?php echo $admin['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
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
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this admin? This action cannot be undone!')) {
        window.location.href = 'manage.php?action=delete&id=' + id;
    }
}
</script>

<?php else: ?>

<!-- Add/Edit Form -->
<div class="container-fluid mt-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="manage.php">Admin Management</a></li>
            <li class="breadcrumb-item active">
                <?php echo $action == 'add' ? 'Add New Admin' : 'Edit Admin'; ?>
            </li>
        </ol>
    </nav>
    
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <?php echo $action == 'add' ? 'Add New Administrator' : 'Edit Administrator'; ?>
                    </h6>
                    <a href="manage.php" class="btn btn-sm btn-outline-secondary">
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
                    
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo $admin ? htmlspecialchars($admin['full_name']) : ''; ?>" 
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo $admin ? htmlspecialchars($admin['username']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo $admin ? htmlspecialchars($admin['email']) : ''; ?>" 
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="role" class="form-label">Role *</label>
                                <select class="form-control" id="role" name="role" required>
                                    <option value="">-- Select Role --</option>
                                    <option value="system_admin" <?php echo ($admin && $admin['role'] == 'system_admin') ? 'selected' : ''; ?>>System Administrator</option>
                                    <option value="warehouse_admin" <?php echo ($admin && $admin['role'] == 'warehouse_admin') ? 'selected' : ''; ?>>Warehouse Administrator</option>
                                </select>
                            </div>
                        </div>
                        
                        <?php if ($action == 'add'): ?>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="form-text">Min. 8 characters</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">New Password (leave empty to keep current)</label>
                                <input type="password" class="form-control" id="password" name="password">
                                <div class="form-text">Min. 8 characters if changing</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                           <?php echo (!$admin || $admin['is_active']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        Account Active
                                    </label>
                                </div>
                                <div class="form-text">Uncheck to suspend this admin</div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action == 'add' ? 'Add Administrator' : 'Update Administrator'; ?>
                                </button>
                                <a href="manage.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>