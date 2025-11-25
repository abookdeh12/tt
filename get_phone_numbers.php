<?php
session_start();
require_once __DIR__ . '/config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

if (!hasPermission('social')) {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

if (!isset($_GET['group'])) {
    echo json_encode(['error' => 'Group parameter required']);
    exit;
}

$group = $_GET['group'];
$conn = getDBConnection();

// Get owner_id for filtering (null for admin sees all)
$owner_id = $_SESSION['owner_id'] ?? null;

$phones = [];

try {
    switch ($group) {
        case 'expired':
            if ($owner_id) {
                $stmt = $conn->prepare("
                    SELECT DISTINCT c.phone 
                    FROM clients c
                    LEFT JOIN memberships m ON c.id = m.client_id
                    WHERE c.owner_id = ? AND (m.end_date < CURDATE() OR m.status = 'expired' OR m.id IS NULL)
                    AND c.phone IS NOT NULL AND c.phone != ''
                ");
                $stmt->execute([$owner_id]);
            } else {
                $stmt = $conn->query("
                    SELECT DISTINCT c.phone 
                    FROM clients c
                    LEFT JOIN memberships m ON c.id = m.client_id
                    WHERE m.end_date < CURDATE() OR m.status = 'expired' OR m.id IS NULL
                    AND c.phone IS NOT NULL AND c.phone != ''
                ");
            }
            break;
            
        case 'active':
            if ($owner_id) {
                $stmt = $conn->prepare("
                    SELECT DISTINCT c.phone 
                    FROM clients c
                    JOIN memberships m ON c.id = m.client_id
                    WHERE c.owner_id = ? AND m.status = 'active' AND m.end_date >= CURDATE()
                    AND c.phone IS NOT NULL AND c.phone != ''
                ");
                $stmt->execute([$owner_id]);
            } else {
                $stmt = $conn->query("
                    SELECT DISTINCT c.phone 
                    FROM clients c
                    JOIN memberships m ON c.id = m.client_id
                    WHERE m.status = 'active' AND m.end_date >= CURDATE()
                    AND c.phone IS NOT NULL AND c.phone != ''
                ");
            }
            break;
            
        case 'all':
            if ($owner_id) {
                $stmt = $conn->prepare("
                    SELECT DISTINCT phone 
                    FROM clients 
                    WHERE owner_id = ? AND phone IS NOT NULL AND phone != ''
                ");
                $stmt->execute([$owner_id]);
            } else {
                $stmt = $conn->query("
                    SELECT DISTINCT phone 
                    FROM clients 
                    WHERE phone IS NOT NULL AND phone != ''
                ");
            }
            break;
            
        default:
            echo json_encode(['error' => 'Invalid group']);
            exit;
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $result) {
        // Clean phone number (remove non-digits except +)
        $phone = preg_replace('/[^0-9+]/', '', $result['phone']);
        if (!empty($phone)) {
            $phones[] = $phone;
        }
    }
    
    echo json_encode(['phones' => $phones, 'count' => count($phones)]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>

