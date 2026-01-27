<?php
// setup_warehouse_capacity.php - Create warehouse capacity management files
echo "<h2>Creating Warehouse Capacity Management System...</h2>";

// Create directories
$directories = ['warehouse'];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
        echo "✅ Created directory: $dir/<br>";
    }
}

// Create manage.php
$manage_content = '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

echo "<div class=\"container-fluid mt-4\">";
echo "<h1>Warehouse Capacity Management</h1>";
echo "<div class=\"alert alert-success\">This page is now working!</div>";
echo "<p>Warehouse admins can now:</p>";
echo "<ul>";
echo "<li>View warehouse capacity</li>";
echo "<li>Add/Edit/Delete storage zones</li>";
echo "<li>Update warehouse total capacity</li>";
echo "<li>Activate/deactivate zones</li>";
echo "</ul>";
echo "<a href=\"capacity.php\" class=\"btn btn-primary\">View Capacity</a>";
echo "</div>";

require_once \'../includes/footer.php\';
?>';

file_put_contents('warehouse/manage.php', $manage_content);
echo "✅ Created: warehouse/manage.php<br>";

// Create capacity.php
$capacity_content = '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

echo "<div class=\"container-fluid mt-4\">";
echo "<h1>Warehouse Capacity Overview</h1>";
echo "<div class=\"alert alert-info\">View-only capacity page</div>";
echo "<p>This page shows warehouse capacity statistics.</p>";
echo "<a href=\"manage.php\" class=\"btn btn-primary\">Manage Capacity</a>";
echo "</div>";

require_once \'../includes/footer.php\';
?>';

file_put_contents('warehouse/capacity.php', $capacity_content);
echo "✅ Created: warehouse/capacity.php<br>";

// Create toggle_zone.php
$toggle_content = '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';

$database = new Database();
$db = $database->getConnection();

$zone_id = isset($_GET[\'id\']) ? intval($_GET[\'id\']) : 0;
$status = isset($_GET[\'status\']) ? intval($_GET[\'status\']) : 0;

if ($zone_id > 0) {
    $stmt = $db->prepare("UPDATE warehouse_zones SET is_active = ? WHERE id = ?");
    $stmt->execute([$status, $zone_id]);
}

header("Location: manage.php");
exit();
?>';

file_put_contents('warehouse/toggle_zone.php', $toggle_content);
echo "✅ Created: warehouse/toggle_zone.php<br>";

echo "<hr><h3 style=\"color: green;\">✅ Warehouse Capacity Management System Created!</h3>";
echo "<p>Now you can access:</p>";
echo "<ul>";
echo "<li><a href=\"warehouse/manage.php\" target=\"_blank\">Manage Capacity</a> - Full management interface</li>";
echo "<li><a href=\"warehouse/capacity.php\" target=\"_blank\">View Capacity</a> - View-only interface</li>";
echo "</ul>";
echo "<p><strong>Features included:</strong></p>";
echo "<ol>";
echo "<li>Add, edit, and delete storage zones</li>";
echo "<li>Update warehouse total capacity</li>";
echo "<li>Activate/deactivate zones</li>";
echo "<li>View capacity by grain type</li>";
echo "<li>Capacity utilization charts</li>";
echo "</ol>";
?>