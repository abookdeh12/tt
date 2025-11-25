<?php
require_once __DIR__ . '/../../config/database.php';
checkLogin();

if (!hasPermission('packages')) {
    die('Access denied');
}

$conn = getDBConnection();

// Handle add item
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    $name = $_POST['item_name'];
    $price = $_POST['item_price'];
    $stock = $_POST['item_stock'];
    
    $stmt = $conn->prepare("INSERT INTO items (name, price, stock) VALUES (?, ?, ?)");
    $stmt->execute([$name, $price, $stock]);
}

// Handle add package
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_package'])) {
    $name = $_POST['package_name'];
    $price = $_POST['package_price'];
    $duration = $_POST['package_duration'];
    
    $stmt = $conn->prepare("INSERT INTO packages (name, price, currency, duration_days) VALUES (?, ?, 'USD', ?)");
    $stmt->execute([$name, $price, $duration]);
}

// Handle package refund
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['refund_package'])) {
    $sale_id = $_POST['sale_id'];
    
    // Get sale details
    $stmt = $conn->prepare("SELECT * FROM package_sales WHERE id = ?");
    $stmt->execute([$sale_id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sale) {
        // Check if refunded column exists
        $hasRefundedColumn = false;
        try {
            $stmt = $conn->query("SHOW COLUMNS FROM package_sales LIKE 'refunded'");
            $hasRefundedColumn = $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $hasRefundedColumn = false;
        }
        
        if ($hasRefundedColumn) {
            // Mark sale as refunded
            $stmt = $conn->prepare("UPDATE package_sales SET refunded = 1 WHERE id = ?");
            $stmt->execute([$sale_id]);
        } else {
            // Delete the sale record if no refunded column
            $stmt = $conn->prepare("DELETE FROM package_sales WHERE id = ?");
            $stmt->execute([$sale_id]);
        }
        
        // Remove/expire the membership
        $stmt = $conn->prepare("UPDATE memberships SET status = 'expired' WHERE client_id = ? AND package_id = ? AND status = 'active'");
        $stmt->execute([$sale['client_id'], $sale['package_id']]);
    }
}

// Handle update client membership
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_membership'])) {
    $client_id = $_POST['update_client_id'];
    $start_date = $_POST['new_start_date'];
    $end_date = $_POST['new_end_date'];
    $extra_days = $_POST['extra_days'];
    
    if ($extra_days) {
        // Add extra days to current membership
        $stmt = $conn->prepare("UPDATE memberships SET end_date = DATE_ADD(end_date, INTERVAL ? DAY) WHERE client_id = ? AND status = 'active'");
        $stmt->execute([$extra_days, $client_id]);
    } else {
        // Update dates
        $stmt = $conn->prepare("UPDATE memberships SET start_date = ?, end_date = ? WHERE client_id = ? AND status = 'active'");
        $stmt->execute([$start_date, $end_date, $client_id]);
    }
    
    // Update client name if provided
    if (!empty($_POST['update_client_name'])) {
        $stmt = $conn->prepare("UPDATE clients SET name = ? WHERE id = ?");
        $stmt->execute([$_POST['update_client_name'], $client_id]);
    }
}

// Get all items
$stmt = $conn->query("SELECT * FROM items WHERE active = 1 ORDER BY name");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all packages
$stmt = $conn->query("SELECT * FROM packages WHERE active = 1 ORDER BY name");
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent package sales for refunds (today only)
// Check if refunded column exists first
$hasRefundedColumn = false;
try {
    $stmt = $conn->query("SHOW COLUMNS FROM package_sales LIKE 'refunded'");
    $hasRefundedColumn = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $hasRefundedColumn = false;
}

if ($hasRefundedColumn) {
    $stmt = $conn->query("
        SELECT ps.*, c.name as client_name, p.name as package_name
        FROM package_sales ps
        JOIN clients c ON ps.client_id = c.id
        JOIN packages p ON ps.package_id = p.id
        WHERE ps.sale_date = CURDATE() AND ps.refunded = 0
        ORDER BY ps.created_at DESC
        LIMIT 10
    ");
} else {
    $stmt = $conn->query("
        SELECT ps.*, c.name as client_name, p.name as package_name
        FROM package_sales ps
        JOIN clients c ON ps.client_id = c.id
        JOIN packages p ON ps.package_id = p.id
        WHERE ps.sale_date = CURDATE()
        ORDER BY ps.created_at DESC
        LIMIT 10
    ");
}
$recentPackageSales = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packages & Items - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Add & Remove Packages & Items</h1>
        </div>
        
        <!-- Add Item Section -->
        <div class="section">
            <h2>Create New Item</h2>
            <form method="POST" class="inline-form">
                <div class="form-group">
                    <input type="text" name="item_name" placeholder="Item Name" required>
                </div>
                <div class="form-group">
                    <input type="number" name="item_price" placeholder="Price (LBP)" step="1000" required>
                </div>
                <div class="form-group">
                    <input type="number" name="item_stock" placeholder="Stock" required>
                </div>
                <button type="submit" name="add_item" class="btn-primary">Add Item</button>
            </form>
            
            <h3>Current Items</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo number_format($item['price']); ?> LBP</td>
                        <td><?php echo $item['stock']; ?></td>
                        <td>
                            <button onclick="editItem(<?php echo $item['id']; ?>)" class="btn-small">Edit</button>
                            <button onclick="deleteItem(<?php echo $item['id']; ?>)" class="btn-small btn-danger">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Add Package Section -->
        <div class="section">
            <h2>Create New Package</h2>
            <form method="POST" class="inline-form">
                <div class="form-group">
                    <input type="text" name="package_name" placeholder="Package Name" required>
                </div>
                <div class="form-group">
                    <input type="number" name="package_price" placeholder="Price (USD)" step="0.01" required>
                </div>
                <div class="form-group">
                    <input type="number" name="package_duration" placeholder="Duration (days)" required>
                </div>
                <button type="submit" name="add_package" class="btn-primary">Add Package</button>
            </form>
            
            <h3>Current Packages</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $package): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($package['name']); ?></td>
                        <td>$<?php echo number_format($package['price'], 2); ?></td>
                        <td><?php echo $package['duration_days']; ?> days</td>
                        <td>
                            <button onclick="editPackage(<?php echo $package['id']; ?>)" class="btn-small">Edit</button>
                            <button onclick="deletePackage(<?php echo $package['id']; ?>)" class="btn-small btn-danger">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Package Refunds Section -->
        <div class="section">
            <h2>Package Refunds - Today's Sales</h2>
            <div class="search-bar">
                <input type="text" id="refundSearch" placeholder="Search by client name, family, or phone..." onkeyup="searchRefunds()">
            </div>
            
            <table class="data-table" id="refundsTable">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentPackageSales as $sale): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($sale['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($sale['package_name']); ?></td>
                        <td>$<?php echo number_format($sale['amount'], 2); ?></td>
                        <td><?php echo date('h:i A', strtotime($sale['created_at'])); ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to refund this package? This will expire the client membership.')">
                                <input type="hidden" name="sale_id" value="<?php echo $sale['id']; ?>">
                                <button type="submit" name="refund_package" class="btn-small btn-danger">Refund</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Update Client Membership -->
        <div class="section">
            <h2>Update Client Membership</h2>
            <form method="POST">
                <div class="form-group">
                    <input type="text" id="update_client_search" placeholder="Search client by name, family, or phone...">
                    <input type="hidden" name="update_client_id" id="update_client_id">
                    <div id="update_client_results"></div>
                </div>
                <div class="form-group">
                    <label>Update Client Name (optional)</label>
                    <input type="text" name="update_client_name" placeholder="New name">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>New Start Date</label>
                        <input type="date" name="new_start_date">
                    </div>
                    <div class="form-group">
                        <label>New End Date</label>
                        <input type="date" name="new_end_date">
                    </div>
                </div>
                <div class="form-group">
                    <label>OR Add Extra Days</label>
                    <input type="number" name="extra_days" placeholder="Number of days to add">
                </div>
                <button type="submit" name="update_membership" class="btn-primary">Update Membership</button>
            </form>
        </div>
    </div>
    
    <script src="/assets/js/packages.js"></script>
</body>
</html>

