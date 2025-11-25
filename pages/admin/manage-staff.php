<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Only owners can manage staff
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header('Location: dashboard.php');
    exit();
}

$conn = getDBConnection();
$owner_id = $_SESSION['user_id'];
$message = '';

// Handle create staff
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_staff'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, owner_id) VALUES (?, ?, 'staff', ?)");
        $stmt->execute([$username, $password, $owner_id]);
        
        // Get the new staff ID
        $staff_id = $conn->lastInsertId();
        
        // Set permissions
        $permissions = [
            'dashboard_access' => isset($_POST['dashboard']) ? 1 : 0,
            'clients_access' => isset($_POST['clients']) ? 1 : 0,
            'gym_access' => isset($_POST['gym']) ? 1 : 0,
            'pos_access' => isset($_POST['pos']) ? 1 : 0,
            'reports_access' => isset($_POST['reports']) ? 1 : 0,
            'packages_items_access' => isset($_POST['packages']) ? 1 : 0,
            'settings_access' => isset($_POST['settings']) ? 1 : 0
        ];
        
        $stmt = $conn->prepare("
            INSERT INTO staff_permissions 
            (user_id, dashboard_access, clients_access, gym_access, pos_access, reports_access, packages_items_access, settings_access) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $staff_id,
            $permissions['dashboard_access'],
            $permissions['clients_access'],
            $permissions['gym_access'],
            $permissions['pos_access'],
            $permissions['reports_access'],
            $permissions['packages_items_access'],
            $permissions['settings_access']
        ]);
        
        $message = "Staff member created successfully!";
    } catch (Exception $e) {
        $message = "Error: Username already exists";
    }
}

// Handle delete staff
if (isset($_GET['delete'])) {
    $staff_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND owner_id = ? AND role = 'staff'");
    $stmt->execute([$staff_id, $owner_id]);
    header('Location: manage-staff.php');
    exit();
}

// Get all staff for this owner
$stmt = $conn->prepare("
    SELECT u.*, sp.* 
    FROM users u
    LEFT JOIN staff_permissions sp ON u.id = sp.user_id
    WHERE u.owner_id = ? AND u.role = 'staff'
    ORDER BY u.created_at DESC
");
$stmt->execute([$owner_id]);
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - <?php echo htmlspecialchars($_SESSION['gym_name']); ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .create-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .staff-table {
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
        .btn-primary {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary:hover {
            background: #45a049;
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
        .permissions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        .permission-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .permission-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .gym-badge {
            background: #007bff;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        .permission-badge {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            margin: 2px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <div>
                <h1>👥 Manage Staff</h1>
                <span class="gym-badge"><?php echo htmlspecialchars($_SESSION['gym_name']); ?></span>
            </div>
            <div>
                <a href="dashboard.php" class="btn-primary">Dashboard</a>
                <a href="logout.php" class="btn-delete" style="margin-left: 10px;">Logout</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="create-form">
            <h2>Create New Staff Member</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="text" name="password" required>
                    </div>
                </div>
                
                <h3>Permissions</h3>
                <div class="permissions-grid">
                    <div class="permission-item">
                        <input type="checkbox" name="dashboard" id="dashboard" checked>
                        <label for="dashboard">Dashboard</label>
                    </div>
                    <div class="permission-item">
                        <input type="checkbox" name="clients" id="clients" checked>
                        <label for="clients">Clients</label>
                    </div>
                    <div class="permission-item">
                        <input type="checkbox" name="gym" id="gym" checked>
                        <label for="gym">Gym</label>
                    </div>
                    <div class="permission-item">
                        <input type="checkbox" name="pos" id="pos" checked>
                        <label for="pos">POS</label>
                    </div>
                    <div class="permission-item">
                        <input type="checkbox" name="reports" id="reports">
                        <label for="reports">Reports</label>
                    </div>
                    <div class="permission-item">
                        <input type="checkbox" name="packages" id="packages">
                        <label for="packages">Packages & Items</label>
                    </div>
                    <div class="permission-item">
                        <input type="checkbox" name="settings" id="settings">
                        <label for="settings">Settings</label>
                    </div>
                </div>
                
                <button type="submit" name="create_staff" class="btn-primary">Create Staff Member</button>
            </form>
        </div>
        
        <div class="staff-table">
            <h2>Current Staff Members</h2>
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Permissions</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $member): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                        <td>
                            <?php if ($member['dashboard_access']): ?><span class="permission-badge">Dashboard</span><?php endif; ?>
                            <?php if ($member['clients_access']): ?><span class="permission-badge">Clients</span><?php endif; ?>
                            <?php if ($member['gym_access']): ?><span class="permission-badge">Gym</span><?php endif; ?>
                            <?php if ($member['pos_access']): ?><span class="permission-badge">POS</span><?php endif; ?>
                            <?php if ($member['reports_access']): ?><span class="permission-badge">Reports</span><?php endif; ?>
                            <?php if ($member['packages_items_access']): ?><span class="permission-badge">Packages</span><?php endif; ?>
                            <?php if ($member['settings_access']): ?><span class="permission-badge">Settings</span><?php endif; ?>
                        </td>
                        <td><?php echo $member['created_at']; ?></td>
                        <td>
                            <a href="?delete=<?php echo $member['id']; ?>" 
                               class="btn-delete" 
                               onclick="return confirm('Are you sure you want to delete this staff member?')">
                                Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($staff)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No staff members created yet</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

