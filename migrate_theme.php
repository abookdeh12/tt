<?php
require_once __DIR__ . '/config/database.php';

try {
    $conn = getDBConnection();
    
    // Check if theme_settings column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'theme_settings'");
    
    if ($stmt->rowCount() == 0) {
        // Add theme_settings column
        $conn->exec("ALTER TABLE users ADD COLUMN theme_settings TEXT NULL AFTER gym_name");
        echo "✅ Added theme_settings column to users table\n";
    } else {
        echo "✅ theme_settings column already exists\n";
    }
    
    echo "Migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
}
?>

