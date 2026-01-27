<?php
// setup_warehouse_admin.php - Create warehouse admin folders and files
echo "<h2>Setting up Warehouse Admin Interface...</h2>";

$folders = [
    'warehouse',
    'deliveries',
    'activity'
];

foreach ($folders as $folder) {
    if (!file_exists($folder)) {
        mkdir($folder, 0777, true);
        echo "Created folder: $folder/<br>";
    }
}

// Copy files to their locations
echo "<p>✅ Warehouse admin interface setup complete!</p>";
echo "<p>Now copy the PHP files I provided to their respective folders.</p>";
echo "<p><strong>Important:</strong> Make sure you have updated:</p>";
echo "<ol>";
echo "<li>includes/header.php</li>";
echo "<li>includes/auth_check.php</li>";
echo "<li>config/database.php (with proper connections)</li>";
echo "</ol>";
?>