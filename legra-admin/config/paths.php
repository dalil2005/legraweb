<?php
// config/paths.php
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/legraweb/legra-admin');

// Function to create absolute URLs
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

// Function to include files with absolute path
function include_file($path) {
    require_once ROOT_PATH . '/' . ltrim($path, '/');
}
?>