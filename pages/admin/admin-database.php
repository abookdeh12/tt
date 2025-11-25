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
$results = [];

// Handle SQL query execution
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['execute_query'])) {
    $query = trim($_POST['sql_query']);
    
    if (empty($query)) {
        $message = "Please enter a SQL query.";
    } else {
        try {
            // Security check - only allow SELECT, SHOW, DESCRIBE queries for safety
            $queryType = strtoupper(substr(ltrim($query), 0, 6));
            $allowedTypes = ['SELECT', 'SHOW T', 'SHOW C', 'DESCRI'];
            
            $isAllowed = false;
            foreach ($allowedTypes as $type) {
                if (strpos($queryType, $type) === 0) {
                    $isAllowed = true;
                    break;
                }
            }
            
            if (!$isAllowed) {
                $message = "For security reasons, only SELECT, SHOW, and DESCRIBE queries are allowed.";
            } else {
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $message = "Query executed successfully. " . count($results) . " rows returned.";
            }
        } catch (Exception $e) {
            $message = "Error executing query: " . $e->getMessage();
        }
    }
}

// Get database statistics
try {
    $stats = [];
    
    // Get table information
    $stmt = $conn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stats['total_tables'] = count($tables);
    
    // Get record counts for each table
    $tableCounts = [];
    foreach ($tables as $table) {
        $stmt = $conn->query("SELECT COUNT(*) FROM `$table`");
        $tableCounts[$table] = $stmt->fetchColumn();
    }
    $stats['table_counts'] = $tableCounts;
    
    // Database size
    $stmt = $conn->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) AS 'DB Size in MB' FROM information_schema.tables WHERE table_schema = DATABASE()");
    $stats['db_size'] = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $stats = ['error' => $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Database Access - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
        }
        .query-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .sql-textarea {
            width: 100%;
            height: 150px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            resize: vertical;
        }
        .results-table {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        .results-table table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .results-table th,
        .results-table td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .results-table th {
            background: #f5f5f5;
            font-weight: bold;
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
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .warning-box {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="header-bar">
            <h1>🔒 Admin Database Access</h1>
            <div>
                <a href="admin-access.php" class="btn-primary" style="text-decoration: none; margin-right: 10px;">Back to Admin</a>
                <a href="dashboard.php" class="btn-primary" style="text-decoration: none; margin-right: 10px;">Dashboard</a>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="warning-box">
            <strong>⚠️ Warning:</strong> This is a direct database access interface. Only SELECT, SHOW, and DESCRIBE queries are allowed for security. Use with caution!
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : ''; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Database Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Database Overview</h3>
                <p><strong>Total Tables:</strong> <?php echo $stats['total_tables'] ?? 'N/A'; ?></p>
                <p><strong>Database Size:</strong> <?php echo ($stats['db_size'] ?? 'N/A') . ' MB'; ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Table Record Counts</h3>
                <?php if (isset($stats['table_counts'])): ?>
                    <?php foreach ($stats['table_counts'] as $table => $count): ?>
                        <p><strong><?php echo htmlspecialchars($table); ?>:</strong> <?php echo number_format($count); ?> records</p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- SQL Query Interface -->
        <div class="query-section">
            <h2>Execute SQL Query</h2>
            <form method="POST">
                <div class="form-group">
                    <label>SQL Query (SELECT, SHOW, DESCRIBE only)</label>
                    <textarea name="sql_query" class="sql-textarea" placeholder="Example: SELECT * FROM clients LIMIT 10"><?php echo isset($_POST['sql_query']) ? htmlspecialchars($_POST['sql_query']) : ''; ?></textarea>
                </div>
                <button type="submit" name="execute_query" class="btn-primary">Execute Query</button>
            </form>
            
            <div style="margin-top: 20px;">
                <h4>Quick Queries:</h4>
                <button onclick="setQuery('SELECT * FROM users')" class="btn-small">Show All Users</button>
                <button onclick="setQuery('SELECT * FROM clients ORDER BY created_at DESC LIMIT 20')" class="btn-small">Recent Clients</button>
                <button onclick="setQuery('SHOW TABLES')" class="btn-small">Show Tables</button>
                <button onclick="setQuery('SELECT c.name, c.phone, m.end_date FROM clients c LEFT JOIN memberships m ON c.id = m.client_id WHERE m.end_date < CURDATE()')" class="btn-small">Expired Memberships</button>
            </div>
        </div>
        
        <!-- Query Results -->
        <?php if (!empty($results)): ?>
        <div class="results-table">
            <h2>Query Results</h2>
            <table>
                <thead>
                    <tr>
                        <?php if (!empty($results[0])): ?>
                            <?php foreach (array_keys($results[0]) as $column): ?>
                                <th><?php echo htmlspecialchars($column); ?></th>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <?php foreach ($row as $value): ?>
                                <td><?php echo htmlspecialchars($value ?? 'NULL'); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    function setQuery(query) {
        document.querySelector('textarea[name="sql_query"]').value = query;
    }
    </script>
</body>
</html>

