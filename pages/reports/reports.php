<?php
require_once __DIR__ . '/../../config/database.php';
checkLogin();

if (!hasPermission('reports')) {
    die('Access denied');
}

$conn = getDBConnection();

// Get date filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get all clients
$stmt = $conn->prepare("
    SELECT c.*, m.start_date, m.end_date, m.status as membership_status
    FROM clients c
    LEFT JOIN memberships m ON c.id = m.client_id AND m.status = 'active'
    WHERE c.created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date . ' 23:59:59']);
$allClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active clients
$stmt = $conn->prepare("
    SELECT c.*, m.start_date, m.end_date
    FROM clients c
    JOIN memberships m ON c.id = m.client_id
    WHERE m.status = 'active' AND m.start_date BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$activeClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get expired clients
$stmt = $conn->prepare("
    SELECT c.*, m.start_date, m.end_date
    FROM clients c
    JOIN memberships m ON c.id = m.client_id
    WHERE m.status = 'expired' AND m.end_date BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$expiredClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get new members
$stmt = $conn->prepare("
    SELECT c.*, m.start_date, m.end_date
    FROM clients c
    LEFT JOIN memberships m ON c.id = m.client_id
    WHERE c.created_at BETWEEN ? AND ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$start_date, $end_date . ' 23:59:59']);
$newMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily revenue
$stmt = $conn->prepare("
    SELECT 
        DATE(sale_date) as date,
        SUM(CASE WHEN currency = 'USD' THEN amount ELSE 0 END) as usd_total,
        SUM(CASE WHEN currency = 'LBP' THEN amount ELSE 0 END) as lbp_total
    FROM (
        SELECT sale_date, amount, currency FROM package_sales
        WHERE sale_date BETWEEN ? AND ?
        UNION ALL
        SELECT sale_date, total_amount as amount, currency FROM pos_sales
        WHERE sale_date BETWEEN ? AND ? AND refunded = 0
    ) as combined_sales
    GROUP BY DATE(sale_date)
    ORDER BY date DESC
");
$stmt->execute([$start_date, $end_date, $start_date, $end_date]);
$dailyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Reports</h1>
            <form method="GET" class="date-filter">
                <label>From:</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                <label>To:</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                <button type="submit">Filter</button>
            </form>
        </div>
        
        <!-- All Clients Report -->
        <div class="report-section">
            <div class="section-header">
                <h2>All Clients (<?php echo count($allClients); ?>)</h2>
                <button onclick="exportToExcel('allClients')" class="btn-export">Export to Excel</button>
            </div>
            <div class="search-bar">
                <input type="text" id="searchAllClients" placeholder="Search..." onkeyup="searchTable('allClients')">
            </div>
            <table class="data-table" id="allClientsTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Referral</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allClients as $client): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($client['name'] . ' ' . $client['family_name']); ?></td>
                        <td><?php echo htmlspecialchars($client['phone']); ?></td>
                        <td><?php echo htmlspecialchars($client['referral']); ?></td>
                        <td><?php echo $client['start_date'] ?: '-'; ?></td>
                        <td><?php echo $client['end_date'] ?: '-'; ?></td>
                        <td><?php echo $client['membership_status'] ?: 'Pending'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Active Clients Report -->
        <div class="report-section">
            <div class="section-header">
                <h2>Active Clients (<?php echo count($activeClients); ?>)</h2>
                <button onclick="exportToExcel('activeClients')" class="btn-export">Export to Excel</button>
            </div>
            <div class="search-bar">
                <input type="text" id="searchActiveClients" placeholder="Search..." onkeyup="searchTable('activeClients')">
            </div>
            <table class="data-table" id="activeClientsTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Referral</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeClients as $client): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($client['name'] . ' ' . $client['family_name']); ?></td>
                        <td><?php echo htmlspecialchars($client['phone']); ?></td>
                        <td><?php echo htmlspecialchars($client['referral']); ?></td>
                        <td><?php echo $client['start_date']; ?></td>
                        <td><?php echo $client['end_date']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Expired Clients Report -->
        <div class="report-section">
            <div class="section-header">
                <h2>Expired Clients (<?php echo count($expiredClients); ?>)</h2>
                <button onclick="exportToExcel('expiredClients')" class="btn-export">Export to Excel</button>
            </div>
            <div class="search-bar">
                <input type="text" id="searchExpiredClients" placeholder="Search..." onkeyup="searchTable('expiredClients')">
            </div>
            <table class="data-table" id="expiredClientsTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Referral</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expiredClients as $client): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($client['name'] . ' ' . $client['family_name']); ?></td>
                        <td><?php echo htmlspecialchars($client['phone']); ?></td>
                        <td><?php echo htmlspecialchars($client['referral']); ?></td>
                        <td><?php echo $client['start_date']; ?></td>
                        <td><?php echo $client['end_date']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- New Members Report -->
        <div class="report-section">
            <div class="section-header">
                <h2>New Members (<?php echo count($newMembers); ?>)</h2>
                <button onclick="exportToExcel('newMembers')" class="btn-export">Export to Excel</button>
            </div>
            <table class="data-table" id="newMembersTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Date</th>
                        <th>Referral</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($newMembers as $member): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($member['name'] . ' ' . $member['family_name']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($member['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($member['referral']); ?></td>
                        <td><?php echo $member['start_date'] ?: '-'; ?></td>
                        <td><?php echo $member['end_date'] ?: '-'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Daily Revenue Report -->
        <div class="report-section">
            <div class="section-header">
                <h2>Daily Revenue</h2>
                <button onclick="exportToExcel('dailyRevenue')" class="btn-export">Export to Excel</button>
            </div>
            <table class="data-table" id="dailyRevenueTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>USD Total</th>
                        <th>LBP Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyRevenue as $revenue): ?>
                    <tr>
                        <td><?php echo $revenue['date']; ?></td>
                        <td>$<?php echo number_format($revenue['usd_total'], 2); ?></td>
                        <td><?php echo number_format($revenue['lbp_total']); ?> LBP</td>
                        <td>
                            <button onclick="viewDayDetails('<?php echo $revenue['date']; ?>')" class="btn-small">View Details</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="/assets/js/reports.js"></script>
</body>
</html>

