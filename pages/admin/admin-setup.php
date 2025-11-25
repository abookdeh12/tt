<?php
require_once __DIR__ . '/../../config/database.php';

$message = '';
$showForm = true;

// Check if admin already exists
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$stmt->execute();
$adminExists = $stmt->fetchColumn() > 0;

if ($adminExists) {
    // Admin exists, require password to access
    session_start();
    if (!isset($_SESSION['admin_setup_verified'])) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_password'])) {
            $password = $_POST['verify_password'];
            $stmt = $conn->prepare("SELECT password FROM users WHERE role = 'admin' LIMIT 1");
            $stmt->execute();
            $adminPassword = $stmt->fetchColumn();
            
            if (password_verify($password, $adminPassword)) {
                $_SESSION['admin_setup_verified'] = true;
            } else {
                $message = 'Invalid password';
                $showForm = false;
            }
        } else {
            $showForm = false;
        }
    }
} else {
    // No admin exists, allow creation
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_admin'])) {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        if ($stmt->execute([$username, $password])) {
            $message = 'Admin account created successfully! You can now login.';
            header('refresh:2;url=login.php');
        } else {
            $message = 'Error creating admin account';
        }
    }
}

// Handle new account creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_account'])) {
    $username = $_POST['new_username'];
    $password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    if ($stmt->execute([$username, $password, $role])) {
        $message = 'Account created successfully!';
    } else {
        $message = 'Error creating account';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-setup">
    <div class="container">
        <h1>Admin Access</h1>
        
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!$adminExists): ?>
            <!-- Create first admin -->
            <div class="setup-box">
                <h2>Create Admin Account</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" name="create_admin" class="btn-primary">Create Admin</button>
                </form>
            </div>
        <?php elseif (!$showForm): ?>
            <!-- Verify admin password -->
            <div class="setup-box">
                <h2>Enter Admin Password</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="verify_password" required>
                    </div>
                    <button type="submit" class="btn-primary">Verify</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Create new accounts and view passwords -->
            <div class="setup-box">
                <h2>Create New Account</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="new_username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="text" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role">
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" name="create_account" class="btn-primary">Create Account</button>
                </form>
                
                <h2>Existing Accounts</h2>
                <table class="accounts-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("SELECT username, role, created_at FROM users ORDER BY created_at DESC");
                        $stmt->execute();
                        while ($user = $stmt->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <tr>
                            <td><?php echo $user['username']; ?></td>
                            <td><?php echo $user['role']; ?></td>
                            <td><?php echo $user['created_at']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <a href="login.php" class="btn-secondary">Go to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

