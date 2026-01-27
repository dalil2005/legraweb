<?php
// fix_all_paths.php - Run this ONCE to fix all files
echo "<h2>Fixing All File Paths...</h2>";

$files_to_fix = [
    // Root files
    'dashboard.php' => 'root',
    'profile.php' => 'root',
    
    // Subfolder files
    'warehouses/index.php' => 'subfolder',
    'warehouses/manage.php' => 'subfolder',
    'warehouses/capacity.php' => 'subfolder',
    
    'appointments/index.php' => 'subfolder',
    
    'reports/index.php' => 'subfolder',
    
    'admins/manage.php' => 'subfolder',
    
    'statistics/index.php' => 'subfolder'
];

foreach ($files_to_fix as $file => $type) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Remove any existing session_start() and require_once lines
        $lines = explode("\n", $content);
        $new_lines = [];
        
        foreach ($lines as $line) {
            if (trim($line) == '<?php') {
                $new_lines[] = '<?php';
                // Add correct headers based on file type
                if ($type == 'root') {
                    $new_lines[] = 'session_start();';
                    $new_lines[] = 'require_once \'config/database.php\';';
                    $new_lines[] = 'require_once \'includes/auth_check.php\';';
                    $new_lines[] = 'require_once \'includes/header.php\';';
                } else { // subfolder
                    $new_lines[] = 'session_start();';
                    $new_lines[] = 'require_once \'../config/database.php\';';
                    $new_lines[] = 'require_once \'../includes/auth_check.php\';';
                    $new_lines[] = 'require_once \'../includes/header.php\';';
                }
            } elseif (strpos(trim($line), 'session_start') === 0 || 
                     strpos(trim($line), 'require_once') === 0 ||
                     strpos(trim($line), 'include_once') === 0 ||
                     strpos(trim($line), 'require ') === 0 ||
                     strpos(trim($line), 'include ') === 0) {
                // Skip old include/require lines
                continue;
            } else {
                $new_lines[] = $line;
            }
        }
        
        // Add correct footer
        $content = implode("\n", $new_lines);
        
        // Remove duplicate footer includes
        $footer_pattern = '/require_once [\'"][^\'"]*footer\.php[\'"];/';
        $content = preg_replace($footer_pattern, '', $content);
        
        // Add correct footer
        if ($type == 'root') {
            $content .= "\n\n<?php require_once 'includes/footer.php'; ?>";
        } else {
            $content .= "\n\n<?php require_once '../includes/footer.php'; ?>";
        }
        
        file_put_contents($file, $content);
        echo "Fixed: $file<br>";
    }
}

echo "<h3 style='color: green;'>✅ ALL FILES FIXED!</h3>";
echo "<p>Now make sure you have updated:</p>";
echo "<ol>";
echo "<li><strong>includes/header.php</strong> (with the code above)</li>";
echo "<li><strong>includes/footer.php</strong> (with the code above)</li>";
echo "<li><strong>includes/auth_check.php</strong> (make sure it exists)</li>";
echo "</ol>";
echo "<p>Then test your navigation. It should work perfectly now!</p>";
?>