<?php
require_once 'config/database.php';
require_once 'config/constants.php';

session_start();

$error = '';
$success = '';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];

    $database = new Database();
    $db = $database->getConnection();

    // Check login attempts
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $db->prepare("SELECT * FROM login_attempts WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)");
    $stmt->execute([$ip, LOCKOUT_TIME]);

    if ($stmt->rowCount() >= MAX_LOGIN_ATTEMPTS) {
        $error = "Too many login attempts. Please try again in 15 minutes.";
    } else {
        // Get user
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND (role = 'warehouse_admin' OR role = 'system_admin')");
        $stmt->execute([$username]);

        if ($user = $stmt->fetch()) {
            if (password_verify($password, $user['password_hash'])) {
                // Successful login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['last_activity'] = time();

                // Update last login
                $update = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->execute([$user['id']]);

                // Clear failed attempts
                $clear = $db->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
                $clear->execute([$ip]);

                // Redirect based on role
                if ($user['role'] == 'system_admin') {
                    header("Location: dashboard.php");
                } elseif ($user['role'] == 'warehouse_admin') {
                    header("Location: dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                // Failed login
                $stmt = $db->prepare("INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)");
                $stmt->execute([$ip, $username]);
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEGRA - Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 400px;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo i {
            font-size: 48px;
            color: #667eea;
        }
    </style>
</head>

<body>
    <div class="login-card">
        <div class="logo">
            <i class="bi bi-shop"></i>
            <h3 class="mt-3">LEGRA Admin</h3>
            <p class="text-muted">Grain Management System</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username" required
                    placeholder="Enter your username">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required
                    placeholder="Enter your password">
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">Login</button>
            </div>
        </form>

        <div class="text-center mt-3">
            <a href="register.php" class="text-decoration-none">Need an account? Register here</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>