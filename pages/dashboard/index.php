<?php
require_once __DIR__ . '/../../config/database.php';
checkLogin();

if (!hasPermission('dashboard')) {
    die('Access denied');
}

$conn = getDBConnection();

// Check if owner_id column exists in clients table
$stmt = $conn->query("SHOW COLUMNS FROM clients LIKE 'owner_id'");
$hasMultiTenant = $stmt->rowCount() > 0;

// Get owner_id for filtering (null for admin sees all)
$owner_id = $_SESSION['owner_id'] ?? null;

// Get today's date
$today = date('Y-m-d');

// Get package sales (USD) for today
if ($hasMultiTenant && $owner_id) {
    // Multi-tenant filtering
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(ps.amount), 0) as total 
        FROM package_sales ps
        JOIN clients c ON ps.client_id = c.id
        WHERE ps.sale_date = ? AND ps.currency = 'USD' AND c.owner_id = ?
    ");
    $stmt->execute([$today, $owner_id]);
} else {
    // No filtering - show all
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM package_sales WHERE sale_date = ? AND currency = 'USD'");
    $stmt->execute([$today]);
}
$packageSalesUSD = $stmt->fetchColumn();

// Get POS sales (LBP) for today
$stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM pos_sales WHERE sale_date = ? AND currency = 'LBP' AND refunded = 0");
$stmt->execute([$today]);
$posSalesLBP = $stmt->fetchColumn();

// Get refunded amounts for today
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM package_sales WHERE sale_date = ? AND currency = 'USD' AND refunded = 1");
$stmt->execute([$today]);
$packageRefundsUSD = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM pos_sales WHERE sale_date = ? AND currency = 'LBP' AND refunded = 1");
$stmt->execute([$today]);
$posRefundsLBP = $stmt->fetchColumn();

// Get expenses for today
$stmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN currency = 'USD' THEN amount ELSE 0 END), 0) as usd_total,
                               COALESCE(SUM(CASE WHEN currency = 'LBP' THEN amount ELSE 0 END), 0) as lbp_total 
                        FROM expenses WHERE expense_date = ?");
$stmt->execute([$today]);
$expenses = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate net totals (sales - refunds - expenses)
$netUSD = $packageSalesUSD - $packageRefundsUSD - $expenses['usd_total'];
$netLBP = $posSalesLBP - $posRefundsLBP - $expenses['lbp_total'];

// Get latest sales and expenses details
$stmt = $conn->prepare("
    SELECT 'Package' as type, c.name as client_name, p.name as item_name, ps.amount, ps.currency, ps.created_at
    FROM package_sales ps
    JOIN clients c ON ps.client_id = c.id
    JOIN packages p ON ps.package_id = p.id
    WHERE ps.sale_date = ?
    UNION ALL
    SELECT 'POS' as type, IFNULL(c.name, 'Walk-in') as client_name, 
           GROUP_CONCAT(i.name SEPARATOR ', ') as item_name, 
           pos.total_amount as amount, pos.currency, pos.created_at
    FROM pos_sales pos
    LEFT JOIN clients c ON pos.client_id = c.id
    LEFT JOIN pos_sale_items psi ON pos.id = psi.sale_id
    LEFT JOIN items i ON psi.item_id = i.id
    WHERE pos.sale_date = ? AND pos.refunded = 0
    GROUP BY pos.id
    UNION ALL
    SELECT 'Expense' as type, 'System' as client_name, description as item_name, 
           -amount as amount, currency, created_at
    FROM expenses
    WHERE expense_date = ?
    UNION ALL
    SELECT 'Debt Payment' as type, c.name as client_name, 
           CONCAT('Debt Payment: ', d.description) as item_name,
           d.amount as amount, 'LBP' as currency, d.created_at
    FROM debts d
    JOIN clients c ON d.client_id = c.id
    WHERE d.paid = 1 AND DATE(d.created_at) = ?
    ORDER BY created_at DESC
    LIMIT 20
");
$stmt->execute([$today, $today, $today, $today]);
$latestTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Dashboard</h1>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>
        
        <div class="dashboard-stats">
            <div class="stat-card">
                <h3>Package Sales (USD)</h3>
                <div class="amount">$<?php echo number_format($packageSalesUSD, 2); ?></div>
                <small>Gross: $<?php echo number_format($packageSalesUSD, 2); ?> | Net: $<?php echo number_format($netUSD, 2); ?></small>
            </div>
            
            <div class="stat-card">
                <h3>POS Sales (LBP)</h3>
                <div class="amount"><?php echo number_format($posSalesLBP); ?> LBP</div>
                <small>Gross: <?php echo number_format($posSalesLBP); ?> | Net: <?php echo number_format($netLBP); ?> LBP</small>
            </div>
            
            <div class="stat-card expenses">
                <h3>Expenses</h3>
                <div class="expense-details">
                    <div>USD: $<?php echo number_format($expenses['usd_total'], 2); ?></div>
                    <div>LBP: <?php echo number_format($expenses['lbp_total']); ?> LBP</div>
                </div>
                <button onclick="showExpenseModal()" class="btn-small">Add Expense</button>
            </div>
            
            <div class="stat-card net-profit">
                <h3>Net Profit Today</h3>
                <div class="profit-details">
                    <div>USD: $<?php echo number_format($netUSD, 2); ?></div>
                    <div>LBP: <?php echo number_format($netLBP); ?> LBP</div>
                </div>
                <small><?php echo date('l, F j'); ?></small>
            </div>
        </div>
        
        <div class="latest-sales">
            <div class="section-header">
                <h2>Today's Sales</h2>
                <div class="button-group">
                    <button onclick="saveTodaysSales()" class="btn-save">Save Sales</button>
                    <button onclick="exportToExcel()" class="btn-export">Export to Excel</button>
                </div>
            </div>
            
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Client</th>
                        <th>Item/Package</th>
                        <th>Amount</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestTransactions as $transaction): ?>
                    <tr class="<?php echo $transaction['type'] == 'Expense' ? 'expense-row' : ''; ?>">
                        <td><span class="badge <?php echo $transaction['type'] == 'Debt Payment' ? 'debt' : strtolower(str_replace(' ', '', $transaction['type'])); ?>"><?php echo $transaction['type']; ?></span></td>
                        <td><?php echo htmlspecialchars($transaction['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                        <td>
                            <?php 
                            $amount = $transaction['amount'];
                            if ($transaction['currency'] == 'USD') {
                                echo ($amount < 0 ? '-$' : '$') . number_format(abs($amount), 2);
                            } else {
                                echo ($amount < 0 ? '-' : '') . number_format(abs($amount)) . ' LBP';
                            }
                            ?>
                        </td>
                        <td><?php echo date('h:i A', strtotime($transaction['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Expense Modal -->
    <div id="expenseModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Add Expense</h2>
            <form id="expenseForm">
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" name="amount" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Currency</label>
                    <select name="currency">
                        <option value="USD">USD</option>
                        <option value="LBP">LBP</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Add Expense</button>
            </form>
        </div>
    </div>
    
    <script src="/assets/js/dashboard.js"></script>
</body>
</html>

