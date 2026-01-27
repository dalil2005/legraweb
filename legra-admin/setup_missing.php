<?php
// setup_missing.php - Create missing warehouse admin files
echo "<h2>Creating Missing Warehouse Admin Files...</h2>";

// Create directories
$directories = ['warehouse', 'deliveries', 'activity'];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
        echo "Created directory: $dir/<br>";
    }
}

// Create basic files
$files = [
    'warehouse/capacity.php' => '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

echo "<div class=\"container-fluid mt-4\">";
echo "<h1>Warehouse Capacity</h1>";
echo "<p>View and manage warehouse capacity.</p>";
echo "<div class=\"alert alert-info\">This page is now working!</div>";
echo "</div>";

require_once \'../includes/footer.php\';
?>',
    
    'deliveries/index.php' => '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

echo "<div class=\"container-fluid mt-4\">";
echo "<h1>Delivery Records</h1>";
echo "<p>View and manage delivery records.</p>";
echo "<div class=\"alert alert-info\">This page is now working!</div>";
echo "</div>";

require_once \'../includes/footer.php\';
?>',
    
    'activity/index.php' => '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';
require_once \'../includes/header.php\';

echo "<div class=\"container-fluid mt-4\">";
echo "<h1>Warehouse Activity</h1>";
echo "<p>Monitor warehouse activity and statistics.</p>";
echo "<div class=\"alert alert-info\">This page is now working!</div>";
echo "</div>";

require_once \'../includes/footer.php\';
?>',
    
    'appointments/confirm.php' => '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';

$database = new Database();
$db = $database->getConnection();

$appointment_id = isset($_GET[\'id\']) ? intval($_GET[\'id\']) : 0;

if ($appointment_id > 0) {
    $stmt = $db->prepare("UPDATE appointments SET status = \'CONFIRMED\' WHERE id = ?");
    $stmt->execute([$appointment_id]);
    $_SESSION[\'success\'] = "Appointment confirmed!";
}

header("Location: index.php");
exit();
?>',
    
    'appointments/missed.php' => '<?php
session_start();
require_once \'../config/database.php\';
require_once \'../includes/auth_check.php\';

$database = new Database();
$db = $database->getConnection();

$appointment_id = isset($_GET[\'id\']) ? intval($_GET[\'id\']) : 0;

if ($appointment_id > 0) {
    $stmt = $db->prepare("UPDATE appointments SET status = \'MISSED\' WHERE id = ?");
    $stmt->execute([$appointment_id]);
    $_SESSION[\'success\'] = "Appointment marked as missed!";
}

header("Location: index.php");
exit();
?>'
];

foreach ($files as $file => $content) {
    file_put_contents($file, $content);
    echo "Created: $file<br>";
}

echo "<hr><h3 style=\"color: green;\">✅ All missing files created!</h3>";
echo "<p>Now try accessing:</p>";
echo "<ul>";
echo "<li><a href=\"warehouse/capacity.php\">Warehouse Capacity</a></li>";
echo "<li><a href=\"deliveries/index.php\">Delivery Records</a></li>";
echo "<li><a href=\"activity/index.php\">Warehouse Activity</a></li>";
echo "</ul>";
echo "<p>If you still get 'Not Found' error, check your URL structure.</p>";
echo "<p>Your project should be accessible at: <strong>http://localhost/legraweb/legra-admin/</strong></p>";
?>