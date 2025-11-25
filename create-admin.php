<?php
// Create admin account directly
$host = 'localhost';
$dbname = 'bde_gym_system';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    
    // Create admin user
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, role) VALUES (?, ?, ?)");
    $result = $stmt->execute(['admin', password_hash('123', PASSWORD_DEFAULT), 'admin']);
    
    if ($result) {
        echo "Admin created! Username: admin, Password: 123<br>";
        echo "<a href='login.php'>Login Now</a>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

