<?php
require_once __DIR__ . '/config/database.php';

$conn = getDBConnection();

try {
    // Add refunded column to package_sales table if it doesn't exist
    $stmt = $conn->query("SHOW COLUMNS FROM package_sales LIKE 'refunded'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE package_sales ADD COLUMN refunded BOOLEAN DEFAULT FALSE");
        echo "Added refunded column to package_sales table.<br>";
    } else {
        echo "Refunded column already exists in package_sales table.<br>";
    }
    
    echo "Migration completed successfully!";
    
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage();
}
?>

