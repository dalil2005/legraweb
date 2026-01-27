<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/header.php';

echo "<div class='container-fluid mt-4'>";
echo "<h1>Record Delivery</h1>";
echo "<p>This feature is under construction.</p>";
echo "<a href='index.php' class='btn btn-primary'>Back to Deliveries</a>";
echo "</div>";

require_once '../includes/footer.php';
?>