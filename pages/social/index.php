<?php
require_once __DIR__ . '/../../config/database.php';
checkLogin();

if (!hasPermission('social')) {
    die('Access denied');
}

$conn = getDBConnection();

// Get expired clients
$stmt = $conn->query("
    SELECT c.*, m.end_date 
    FROM clients c
    JOIN memberships m ON c.id = m.client_id
    WHERE m.status = 'expired'
");
$expiredClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active clients
$stmt = $conn->query("
    SELECT c.*, m.end_date 
    FROM clients c
    JOIN memberships m ON c.id = m.client_id
    WHERE m.status = 'active'
");
$activeClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all clients
$stmt = $conn->query("SELECT * FROM clients");
$allClients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Media - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Social Media Messaging</h1>
        </div>
        
        <div class="messaging-section">
            <h2>Send WhatsApp Messages</h2>
            
            <div class="message-form">
                <div class="form-group">
                    <label>Message Text</label>
                    <textarea id="message_text" rows="5" placeholder="Type your message here..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Target Clients</label>
                    <select id="target_group">
                        <option value="">Select Target Group</option>
                        <option value="expired">Expired Members (<?php echo count($expiredClients); ?>)</option>
                        <option value="active">Active Members (<?php echo count($activeClients); ?>)</option>
                        <option value="all">All Clients (<?php echo count($allClients); ?>)</option>
                    </select>
                </div>
                
                <button onclick="sendBulkMessages()" class="btn-primary">Send Messages</button>
            </div>
            
            <div id="sending_progress" style="display:none;">
                <h3>Sending Progress</h3>
                <div class="progress-bar">
                    <div id="progress_fill" class="progress-fill"></div>
                </div>
                <p id="progress_text">0 / 0</p>
            </div>
        </div>
        
        <!-- Target Groups Preview -->
        <div class="section">
            <h2>Target Groups</h2>
            
            <div class="tabs">
                <button class="tab-button active" onclick="showTab('expired')">Expired Members</button>
                <button class="tab-button" onclick="showTab('active')">Active Members</button>
                <button class="tab-button" onclick="showTab('all')">All Clients</button>
            </div>
            
            <div id="expired_tab" class="tab-content active">
                <h3>Expired Members</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Expired Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expiredClients as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['name']); ?></td>
                            <td><?php echo htmlspecialchars($client['phone']); ?></td>
                            <td><?php echo $client['end_date']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div id="active_tab" class="tab-content">
                <h3>Active Members</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Expires On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activeClients as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['name']); ?></td>
                            <td><?php echo htmlspecialchars($client['phone']); ?></td>
                            <td><?php echo $client['end_date']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div id="all_tab" class="tab-content">
                <h3>All Clients</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allClients as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['name']); ?></td>
                            <td><?php echo htmlspecialchars($client['phone']); ?></td>
                            <td><?php echo $client['status']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="/assets/js/social.js"></script>
</body>
</html>

