<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once __DIR__ . '/config/database.php';
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $conn = getDBConnection();
    
    // Check if owner_id column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'owner_id'");
    $hasOwnerColumn = $stmt->rowCount() > 0;
    
    if ($hasOwnerColumn) {
        // New multi-tenant system
        $stmt = $conn->prepare("SELECT id, username, password, role, owner_id, gym_name FROM users WHERE username = ?");
    } else {
        // Old system without multi-tenant
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    }
    
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        // Set owner_id for multi-tenant system if columns exist
        if ($hasOwnerColumn) {
            if ($user['role'] == 'owner') {
                $_SESSION['owner_id'] = $user['id'];
                $_SESSION['gym_name'] = $user['gym_name'] ?? 'My Gym';
            } elseif ($user['role'] == 'staff') {
                $_SESSION['owner_id'] = $user['owner_id'];
                // Get gym name from owner if exists
                if ($user['owner_id']) {
                    $stmt = $conn->prepare("SELECT gym_name FROM users WHERE id = ?");
                    $stmt->execute([$user['owner_id']]);
                    $_SESSION['gym_name'] = $stmt->fetchColumn() ?: 'Gym';
                }
            } else {
                // Admin sees all
                $_SESSION['owner_id'] = null;
                $_SESSION['gym_name'] = 'All Gyms';
            }
        } else {
            // Old system - no multi-tenant
            $_SESSION['owner_id'] = null;
            $_SESSION['gym_name'] = 'BDE Gym';
        }
        
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Invalid username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> - Login</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1>AB System</h1>
            <h2>Login</h2>
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn-primary">Login</button>
            </form>
            <div style="margin-top: 20px; text-align: center;">
                <a href="admin-setup.php" style="font-size: 12px; color: #666; text-decoration: none;">Admin Access</a>
            </div>
        </div>
    </div>
</body>
</html>

