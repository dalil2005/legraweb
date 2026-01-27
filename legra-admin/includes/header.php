<?php
// Start session and include auth check FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the current directory
$current_file = $_SERVER['PHP_SELF'];
$current_dir = dirname($current_file);

// Debug: Uncomment to see what's happening
// echo "Current file: " . $current_file . "<br>";
// echo "Current dir: " . $current_dir . "<br>";

// Calculate base path based on your ACTUAL folder structure
$base_path = '';

// Check current directory to determine base path
if (strpos($current_dir, '/legra-admin/includes') !== false) {
    // We're in includes folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/warehouse') !== false) {
    // We're in warehouse folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/appointments') !== false) {
    // We're in appointments folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/reports') !== false) {
    // We're in reports folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/deliveries') !== false) {
    // We're in deliveries folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/activity') !== false) {
    // We're in activity folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/statistics') !== false) {
    // We're in statistics folder (in root, not in admin)
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/warehouses') !== false) {
    // We're in warehouses folder
    $base_path = '../';
} elseif (strpos($current_dir, '/legra-admin/admins') !== false) {
    // We're in admins folder
    $base_path = '../';
} else {
    // We're in root folder (/legra-admin/)
    $base_path = '';
}

// For debugging: You can uncomment this line to see the calculated path
// echo "Calculated base_path: " . $base_path . "<br>";

// Include auth_check with correct path
$auth_check_path = __DIR__ . '/auth_check.php';
if (file_exists($auth_check_path)) {
    require_once $auth_check_path;
} elseif (file_exists($base_path . 'includes/auth_check.php')) {
    require_once $base_path . 'includes/auth_check.php';
} elseif (file_exists('../includes/auth_check.php')) {
    require_once '../includes/auth_check.php';
} elseif (file_exists('includes/auth_check.php')) {
    require_once 'includes/auth_check.php';
} else {
    die("Error: auth_check.php file not found. Please check file paths.");
}

// Get user's assigned warehouse if they're a warehouse admin
$assigned_warehouse = null;
if (function_exists('isWarehouseAdmin') && isWarehouseAdmin() && function_exists('getWarehouseAdminWarehouseId')) {
    $db_config_path = $base_path . 'config/database.php';
    if (file_exists($db_config_path)) {
        require_once $db_config_path;
        try {
            $database = new Database();
            $db = $database->getConnection();
            $warehouse_id = getWarehouseAdminWarehouseId($db, $_SESSION['user_id']);
            
            if ($warehouse_id) {
                $stmt = $db->prepare("SELECT name FROM warehouses WHERE id = ?");
                $stmt->execute([$warehouse_id]);
                $assigned_warehouse = $stmt->fetch();
            }
        } catch (Exception $e) {
            // Silently fail, warehouse badge won't show
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEGRA - <?php echo isSystemAdmin() ? 'Admin' : 'Warehouse'; ?> Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?php echo $base_path; ?>assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #39FF14;
            --hover-color: rgba(57, 255, 20, 0.08);
            --card-color: #FFFFFF;
            --border-color: rgba(0, 0, 0, 0.08);
            --text-primary: #1A1A1A;
            --text-secondary: rgba(26, 26, 26, 0.7);
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F8F9FC;
        }
        
        .app-bar {
            background-color: #FFFFFF;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid var(--border-color);
            padding: 12px 0;
        }
        
        .navbar-brand {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: var(--text-primary) !important;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-img {
            height: 40px;
            width: auto;
            object-fit: contain;
        }
        
        .nav-link {
            color: var(--text-secondary) !important;
            font-weight: 500;
            padding: 8px 16px !important;
            border-radius: 12px;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            color: var(--primary-color) !important;
            background-color: var(--hover-color);
            transform: translateY(-2px);
        }
        
        .dropdown-menu {
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            padding: 8px;
        }
        
        .dropdown-item {
            border-radius: 12px;
            padding: 10px 16px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .dropdown-item:hover {
            background-color: var(--hover-color);
            color: var(--primary-color);
        }
        
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
        }
        
        .sidebar {
            background-color: var(--card-color);
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.05);
            border-right: 1px solid var(--border-color);
            min-height: calc(100vh - 76px);
            padding-top: 20px;
        }
        
        .sidebar .nav-link {
            padding: 14px 20px !important;
            margin: 4px 12px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
            border-radius: 0 12px 12px 0;
            font-weight: 500;
        }
        
        .sidebar .nav-link:hover {
            color: var(--primary-color) !important;
            background-color: var(--hover-color);
            border-left: 3px solid var(--primary-color);
            transform: translateX(4px);
        }
        
        .sidebar .nav-link.active {
            color: var(--primary-color) !important;
            background-color: var(--hover-color);
            border-left: 3px solid var(--primary-color);
            font-weight: 600;
        }
        
        .sidebar .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
            font-size: 18px;
        }
        
        main {
            padding: 24px;
            background-color: #F8F9FC;
            min-height: calc(100vh - 76px);
        }
        
        .warehouse-badge {
            background-color: rgba(57, 255, 20, 0.12);
            border: 1px solid rgba(57, 255, 20, 0.25);
            border-radius: 20px;
            padding: 8px 16px;
            color: var(--primary-color);
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .warehouse-badge i {
            font-size: 18px;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            background-color: rgba(57, 255, 20, 0.15);
            color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                min-height: auto;
                border-right: none;
                border-bottom: 1px solid var(--border-color);
                margin-bottom: 20px;
                border-radius: 16px;
            }
            
            main {
                margin-left: 0 !important;
                padding: 16px;
            }
            
            .logo-img {
                height: 35px;
            }
        }
        
        @media (max-width: 576px) {
            .logo-img {
                height: 30px;
            }
            
            .navbar-brand span {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
    <nav class="navbar navbar-expand-lg app-bar">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $base_path; ?>dashboard.php">
                <img src="<?php echo $base_path; ?>assets/images/logo.png" alt="LEGRA Logo" class="logo-img">
                <span>LEGRA <?php echo isSystemAdmin() ? 'Admin' : 'Warehouse'; ?></span>
            </a>
            
            <?php if (isWarehouseAdmin() && $assigned_warehouse): ?>
            <div class="warehouse-badge me-3 d-none d-lg-flex">
                <i class="bi bi-building"></i>
                <?php echo htmlspecialchars($assigned_warehouse['name']); ?>
            </div>
            <?php endif; ?>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="bi bi-list" style="font-size: 1.5rem;"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if (isWarehouseAdmin() && $assigned_warehouse): ?>
                    <li class="nav-item d-block d-lg-none">
                        <div class="warehouse-badge me-3">
                            <i class="bi bi-building"></i>
                            <?php echo htmlspecialchars($assigned_warehouse['name']); ?>
                        </div>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar">
                                <i class="bi bi-person-fill"></i>
                            </div>
                            <span class="d-none d-md-inline"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <div class="dropdown-header px-3 py-2">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h6>
                                    <small class="text-muted"><?php echo isSystemAdmin() ? 'System Admin' : 'Warehouse Admin'; ?></small>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>profile.php"><i class="bi bi-person"></i> Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo $base_path; ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 d-none d-md-block sidebar">
                <div class="sidebar-sticky pt-2">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        
                        <?php if (isWarehouseAdmin()): ?>
                        <!-- Warehouse Admin Menu -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'appointments') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>appointments/index.php">
                                <i class="bi bi-calendar-check"></i> Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'capacity') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>warehouse/capacity.php">
                                <i class="bi bi-bar-chart-line"></i> Capacity
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'deliveries') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>deliveries/dashboard.php">
                                <i class="bi bi-truck"></i> Deliveries
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>reports/index.php">
                                <i class="bi bi-file-earmark-text"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'activity') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>activity/index.php">
                                <i class="bi bi-activity"></i> Activity
                            </a>
                        </li>
                        
                        <?php elseif (isSystemAdmin()): ?>
                        <!-- System Admin Menu -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'warehouses') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>warehouses/index.php">
                                <i class="bi bi-building"></i> Warehouses
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'appointments') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>appointments/index.php">
                                <i class="bi bi-calendar-check"></i> Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'admins') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>admins/manage.php">
                                <i class="bi bi-people"></i> Admins
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>reports/index.php">
                                <i class="bi bi-file-earmark-text"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'statistics') !== false ? 'active' : ''; ?>" 
                               href="<?php echo $base_path; ?>statistics/dashboard.php">
                                <i class="bi bi-bar-chart"></i> Statistics
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <main class="col-lg-10 col-md-9 ms-auto px-4">
            <?php endif; ?>