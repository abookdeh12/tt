<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Only super admin can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$conn = getDBConnection();
$message = '';

// Handle create owner
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_owner'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $gym_name = $_POST['gym_name'];
    
    try {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, gym_name) VALUES (?, ?, 'owner', ?)");
        $stmt->execute([$username, $password, $gym_name]);
        $message = "Owner account created successfully!";
    } catch (Exception $e) {
        $message = "Error: Username already exists";
    }
}

// Handle delete owner
if (isset($_GET['delete'])) {
    $owner_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'owner'");
    $stmt->execute([$owner_id]);
    header('Location: admin-access.php');
    exit();
}

// Handle delete staff
if (isset($_GET['delete_staff'])) {
    $staff_id = $_GET['delete_staff'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'staff'");
    $stmt->execute([$staff_id]);
    header('Location: admin-access.php');
    exit();
}

// Get all owners
$stmt = $conn->query("SELECT id, username, password, role, gym_name, created_at FROM users WHERE role = 'owner' ORDER BY created_at DESC");
$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all staff accounts
$stmt = $conn->query("SELECT u.id, u.username, u.password, u.role, u.owner_id, u.created_at, owner.gym_name as gym_name FROM users u LEFT JOIN users owner ON u.owner_id = owner.id WHERE u.role = 'staff' ORDER BY u.created_at DESC");
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access - Manage Owners</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
        }
        .create-owner-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .owners-table {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f5f5f5;
            font-weight: bold;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group {
            flex: 1;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-primary {
            background: #4CAF50;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-primary:hover {
            background: #45a049;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .logout-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="header-bar">
            <h1>🔐 Admin Access - Manage Gym Owners</h1>
            <div>
                <a href="admin-database.php" class="btn-secondary" style="text-decoration: none; margin-right: 10px;">🗄️ Database Access</a>
                <a href="dashboard.php" class="btn-primary" style="text-decoration: none; margin-right: 10px;">Dashboard</a>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="create-owner-form">
            <h2>Create New Gym Owner</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Gym Name</label>
                        <input type="text" name="gym_name" placeholder="e.g. Power Gym" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" placeholder="e.g. powergym" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="text" name="password" placeholder="Enter password" required>
                    </div>
                </div>
                <button type="submit" name="create_owner" class="btn-primary">Create Owner Account</button>
            </form>
        </div>
        
        <div class="owners-table">
            <h2>Existing Gym Owners</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gym Name</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($owners as $owner): ?>
                    <tr>
                        <td><?php echo $owner['id']; ?></td>
                        <td><?php echo htmlspecialchars($owner['gym_name']); ?></td>
                        <td><?php echo htmlspecialchars($owner['username']); ?></td>
                        <td>
                            <span class="password-hidden" id="pass-<?php echo $owner['id']; ?>" style="cursor: pointer; color: #007bff;" onclick="togglePassword(<?php echo $owner['id']; ?>, '<?php echo htmlspecialchars($owner['password']); ?>')">👁️ Show Password</span>
                        </td>
                        <td><?php echo $owner['created_at']; ?></td>
                        <td>
                            <a href="?delete=<?php echo $owner['id']; ?>" 
                               class="btn-delete" 
                               onclick="return confirm('Are you sure? This will delete all data for this gym!')">
                                🗑️ Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($owners)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No gym owners created yet</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Staff Accounts Section -->
        <div class="owners-table" style="margin-top: 30px;">
            <h2>Staff Accounts</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Gym</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $member): ?>
                    <tr>
                        <td><?php echo $member['id']; ?></td>
                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                        <td>
                            <span class="password-hidden" id="staff-pass-<?php echo $member['id']; ?>" style="cursor: pointer; color: #007bff;" onclick="togglePassword('staff-<?php echo $member['id']; ?>', '<?php echo htmlspecialchars($member['password']); ?>')">👁️ Show Password</span>
                        </td>
                        <td><?php echo htmlspecialchars($member['gym_name'] ?? 'No Gym'); ?></td>
                        <td><?php echo $member['created_at']; ?></td>
                        <td>
                            <a href="?delete_staff=<?php echo $member['id']; ?>" 
                               class="btn-delete" 
                               onclick="return confirm('Are you sure? This staff member will no longer be able to login!')">
                                🗑️ Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($staff)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No staff accounts created yet</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    function togglePassword(id, hashedPassword) {
        const element = document.getElementById('pass-' + id) || document.getElementById('staff-pass-' + id);
        if (element.innerHTML.includes('Show Password')) {
            element.innerHTML = '🔒 ' + hashedPassword;
            element.style.color = '#dc3545';
        } else {
            element.innerHTML = '👁️ Show Password';
            element.style.color = '#007bff';
        }
    }
    </script>
</body>
</html>

