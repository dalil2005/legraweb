<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Get all warehouses
$stmt = $db->query("
    SELECT w.*, u.full_name as admin_name 
    FROM warehouses w 
    LEFT JOIN users u ON w.admin_id = u.id 
    ORDER BY w.created_at DESC
");
$warehouses = $stmt->fetchAll();
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Warehouses</h1>
        <a href="manage.php?action=add" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Add Warehouse
        </a>
    </div>
    
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Warehouses</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="warehousesTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Location</th>
                            <th>Admin</th>
                            <th>Capacity</th>
                            <th>Occupied</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($warehouses as $warehouse): 
                            $capacity_percent = $warehouse['total_capacity'] > 0 ? ($warehouse['occupied_capacity'] / $warehouse['total_capacity']) * 100 : 0;
                        ?>
                        <tr>
                            <td><?php echo $warehouse['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($warehouse['name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($warehouse['location']); ?></td>
                            <td>
                                <?php echo $warehouse['admin_name'] ? htmlspecialchars($warehouse['admin_name']) : '<span class="text-muted">Not assigned</span>'; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar 
                                            <?php echo $capacity_percent > 90 ? 'bg-danger' : ($capacity_percent > 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                            role="progressbar" 
                                            style="width: <?php echo min($capacity_percent, 100); ?>%">
                                        </div>
                                    </div>
                                    <span class="text-nowrap">
                                        <?php echo number_format($warehouse['occupied_capacity'], 2); ?> / 
                                        <?php echo number_format($warehouse['total_capacity'], 2); ?> tons
                                    </span>
                                </div>
                                <small class="text-muted"><?php echo number_format($capacity_percent, 1); ?>% full</small>
                            </td>
                            <td><?php echo number_format($warehouse['occupied_capacity'], 2); ?> tons</td>
                            <td>
                                <?php if ($capacity_percent >= 100): ?>
                                    <span class="badge bg-danger">Full</span>
                                <?php elseif ($capacity_percent >= 90): ?>
                                    <span class="badge bg-warning">Almost Full</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Available</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="manage.php?action=edit&id=<?php echo $warehouse['id']; ?>" 
                                       class="btn btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="capacity.php?id=<?php echo $warehouse['id']; ?>" 
                                       class="btn btn-outline-info" title="Manage Capacity">
                                        <i class="bi bi-gear"></i>
                                    </a>
                                    <a href="#" class="btn btn-outline-danger" title="Delete"
                                       onclick="confirmDelete(<?php echo $warehouse['id']; ?>)">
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
function confirmDelete(warehouseId) {
    if (confirm('Are you sure you want to delete this warehouse? This action cannot be undone!')) {
        window.location.href = 'manage.php?action=delete&id=' + warehouseId;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>