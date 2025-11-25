<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'bde_gym_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
function getDBConnection() {
    try {
        $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->exec("set names utf8");
        return $conn;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Check if user is logged in
function checkLogin() {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

// Check user permissions
function hasPermission($page) {
    if ($_SESSION['role'] == 'admin') {
        return true;
    }
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM staff_permissions WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $permissions = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $page_map = [
        'dashboard' => 'dashboard_access',
        'clients' => 'clients_access',
        'gym' => 'gym_access',
        'pos' => 'pos_access',
        'reports' => 'reports_access',
        'packages' => 'packages_items_access',
        'social' => 'social_media_access',
        'settings' => 'settings_access'
    ];
    
    return isset($permissions[$page_map[$page]]) && $permissions[$page_map[$page]] == 1;
}
?>
