<?php
// BDE Gym System - XAMPP Installation Script
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BDE Gym System - Installation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .step {
            margin: 20px 0;
            padding: 15px;
            border-left: 4px solid #4CAF50;
            background: #f9f9f9;
        }
        .error {
            color: #d32f2f;
            background: #ffebee;
            border-left-color: #d32f2f;
        }
        .success {
            color: #2e7d32;
            background: #e8f5e8;
            border-left-color: #2e7d32;
        }
        .warning {
            color: #f57c00;
            background: #fff3e0;
            border-left-color: #f57c00;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #45a049;
        }
        .code {
            background: #f4f4f4;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏋️ BDE Gym System Installation</h1>
        
        <?php
        $checks = [];
        
        // Check PHP version
        if (version_compare(PHP_VERSION, '7.4.0') >= 0) {
            $checks[] = ['✅ PHP Version: ' . PHP_VERSION, 'success'];
        } else {
            $checks[] = ['❌ PHP Version too old: ' . PHP_VERSION . ' (Required: 7.4+)', 'error'];
        }
        
        // Check PDO MySQL
        if (extension_loaded('pdo_mysql')) {
            $checks[] = ['✅ PDO MySQL Extension: Available', 'success'];
        } else {
            $checks[] = ['❌ PDO MySQL Extension: Not available', 'error'];
        }
        
        // Check database connection
        try {
            $conn = new PDO("mysql:host=localhost", 'root', '');
            $checks[] = ['✅ MySQL Connection: Working', 'success'];
            
            // Check if database exists
            $stmt = $conn->query("SHOW DATABASES LIKE 'bde_gym_system'");
            if ($stmt->rowCount() > 0) {
                $checks[] = ['✅ Database: bde_gym_system exists', 'success'];
            } else {
                $checks[] = ['⚠️ Database: bde_gym_system not found', 'warning'];
            }
        } catch (Exception $e) {
            $checks[] = ['❌ MySQL Connection: Failed - ' . $e->getMessage(), 'error'];
        }
        
        // Check file permissions
        if (is_writable(__DIR__)) {
            $checks[] = ['✅ File Permissions: Writable', 'success'];
        } else {
            $checks[] = ['❌ File Permissions: Not writable', 'error'];
        }
        
        // Display checks
        foreach ($checks as $check) {
            echo "<div class='step {$check[1]}'>{$check[0]}</div>";
        }
        ?>
        
        <h2>📋 Installation Steps</h2>
        
        <div class="step">
            <h3>1. Database Setup</h3>
            <p>If the database doesn't exist, create it:</p>
            <div class="code">
                1. Go to: <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a><br>
                2. Click "New" and create database: <strong>bde_gym_system</strong><br>
                3. Import the schema.sql file
            </div>
        </div>
        
        <div class="step">
            <h3>2. Create Admin Account</h3>
            <p>Create your first admin user:</p>
            <a href="admin-setup.php" class="btn">Create Admin Account</a>
        </div>
        
        <div class="step">
            <h3>3. Access System</h3>
            <p>Login to your gym management system:</p>
            <a href="login.php" class="btn">Login to System</a>
        </div>
        
        <h2>🔧 Quick Database Setup</h2>
        <div class="step">
            <p>Click below to automatically create the database and tables:</p>
            <a href="?setup_db=1" class="btn">Auto Setup Database</a>
        </div>
        
        <?php
        if (isset($_GET['setup_db'])) {
            try {
                $conn = new PDO("mysql:host=localhost", 'root', '');
                
                // Create database
                $conn->exec("CREATE DATABASE IF NOT EXISTS bde_gym_system");
                echo "<div class='step success'>✅ Database created successfully!</div>";
                
                // Use database
                $conn->exec("USE bde_gym_system");
                
                // Read and execute schema
                $schema = file_get_contents('schema.sql');
                $statements = explode(';', $schema);
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (!empty($statement)) {
                        $conn->exec($statement);
                    }
                }
                
                echo "<div class='step success'>✅ Database tables created successfully!</div>";
                echo "<div class='step success'>🎉 Setup complete! You can now create an admin account.</div>";
                
            } catch (Exception $e) {
                echo "<div class='step error'>❌ Setup failed: " . $e->getMessage() . "</div>";
            }
        }
        ?>
        
        <h2>📱 System Features</h2>
        <div class="step">
            <ul>
                <li>✅ Client Management with WhatsApp integration</li>
                <li>✅ Membership & Package Management</li>
                <li>✅ POS System with Debt Tracking</li>
                <li>✅ Attendance Tracking</li>
                <li>✅ Sales Reports & Analytics</li>
                <li>✅ Multi-user Permissions</li>
                <li>✅ Theme Customization</li>
                <li>✅ Admin Database Access</li>
            </ul>
        </div>
    </div>
</body>
</html>

