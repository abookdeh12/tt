<?php
require_once __DIR__ . '/../../config/database.php';
checkLogin();

if (!hasPermission('clients')) {
    die('Access denied');
}

$conn = getDBConnection();

// Handle add client
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_client'])) {
    $name = $_POST['name'];
    $family_name = $_POST['family_name'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $referral = $_POST['referral'];
    $referral_other = isset($_POST['referral_other']) ? $_POST['referral_other'] : '';
    $note = $_POST['note'];
    
    $owner_id = $_SESSION['owner_id'] ?? null;
    
    // For multi-tenant system, ensure owner_id is set for non-admin users
    if ($_SESSION['role'] !== 'admin' && empty($owner_id)) {
        die('Invalid owner ID');
    }
    
    $stmt = $conn->prepare("INSERT INTO clients (name, family_name, phone, gender, referral, referral_other, note, owner_id) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $family_name, $phone, $gender, $referral, $referral_other, $note, $owner_id]);
}

// Get client statistics
$stmt = $conn->query("SELECT COUNT(*) FROM clients");
$totalClients = $stmt->fetchColumn();

// Count clients with expired memberships
$stmt = $conn->query("
    SELECT COUNT(DISTINCT c.id) 
    FROM clients c
    LEFT JOIN memberships m ON c.id = m.client_id
    WHERE m.end_date < CURDATE() OR m.status = 'expired' OR (m.id IS NULL)
");
$expiredClients = $stmt->fetchColumn();

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$searchQuery = '';
$searchParams = [];

if ($search) {
    $searchQuery = " WHERE name LIKE ? OR family_name LIKE ? OR phone LIKE ? OR referral LIKE ?";
    $searchTerm = "%$search%";
    $searchParams = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

// Get clients with membership info and check expiry
$query = "SELECT c.*, 
                 m.end_date, 
                 m.status as membership_status,
                 CASE 
                    WHEN m.status = 'active' AND m.end_date >= CURDATE() THEN 'active'
                    WHEN m.end_date < CURDATE() OR m.status = 'expired' THEN 'expired'
                    ELSE 'no_membership'
                 END as current_status
          FROM clients c
          LEFT JOIN memberships m ON c.id = m.client_id 
          $searchQuery
          ORDER BY c.id DESC";

$stmt = $conn->prepare($query);
$stmt->execute($searchParams);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - BDE Gym System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Clients</h1>
        </div>
        
        <div class="stats-row">
            <div class="stat-box">
                <h3>Total Clients</h3>
                <div class="number"><?php echo $totalClients; ?></div>
            </div>
            <div class="stat-box">
                <h3>Expired Total</h3>
                <div class="number expired"><?php echo $expiredClients; ?></div>
            </div>
        </div>
        
        <div class="actions-row">
            <button onclick="showAddClientModal()" class="btn-primary">Add Client</button>
            <div class="search-bar">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search by name, phone, or referral..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>
        
        <div class="clients-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Family</th>
                        <th>Phone</th>
                        <th>Gender</th>
                        <th>Referral</th>
                        <th>Note</th>
                        <th>Membership Ends</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $counter = 1;
                    foreach ($clients as $client): 
                    ?>
                    <tr>
                        <td><?php echo $counter++; ?></td>
                        <td><?php echo htmlspecialchars($client['name']); ?></td>
                        <td><?php echo htmlspecialchars($client['family_name']); ?></td>
                        <td><?php echo htmlspecialchars($client['phone']); ?></td>
                        <td><?php echo $client['gender']; ?></td>
                        <td><?php echo htmlspecialchars($client['referral']); ?></td>
                        <td><?php echo htmlspecialchars($client['note']); ?></td>
                        <td><?php echo $client['end_date'] ? date('Y-m-d', strtotime($client['end_date'])) : '-'; ?></td>
                        <td>
                            <?php 
                            if ($client['current_status'] == 'active') {
                                echo '<span class="badge active">Active</span>';
                            } elseif ($client['current_status'] == 'expired') {
                                echo '<span class="badge expired">Expired</span>';
                            } else {
                                echo '<span class="badge no-membership">No Membership</span>';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Client Modal -->
    <div id="addClientModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Add New Client</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Family Name</label>
                    <input type="text" name="family_name">
                </div>
                <div class="form-group">
                    <label>Phone *</label>
                    <input type="tel" name="phone" required>
                </div>
                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" required>
                        <option value="">Select</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>How did you hear about us?</label>
                    <div class="checkbox-group">
                        <label><input type="radio" name="referral" value="Instagram"> Instagram</label>
                        <label><input type="radio" name="referral" value="Facebook"> Facebook</label>
                        <label><input type="radio" name="referral" value="Friend"> Friend</label>
                        <label><input type="radio" name="referral" value="WOM"> Word of Mouth</label>
                        <label><input type="radio" name="referral" value="Board"> Board</label>
                        <label><input type="radio" name="referral" value="Other" onclick="showOtherField()"> Other</label>
                    </div>
                    <input type="text" name="referral_other" id="referral_other" placeholder="Please specify..." style="display:none; margin-top:10px;">
                </div>
                <div class="form-group">
                    <label>Note</label>
                    <textarea name="note"></textarea>
                </div>
                <button type="submit" name="add_client" class="btn-primary">Add Client</button>
            </form>
        </div>
    </div>
    
    <script src="/assets/js/clients.js"></script>
</body>
</html>

