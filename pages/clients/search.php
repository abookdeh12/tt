<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

if (!isset($_GET['term'])) {
    echo json_encode([]);
    exit;
}

$term = $_GET['term'];
$conn = getDBConnection();

// Get owner_id for filtering (null for admin sees all)
$owner_id = $_SESSION['owner_id'] ?? null;

if ($owner_id) {
    $stmt = $conn->prepare("
        SELECT c.id, c.name, c.family_name, c.phone,
               COALESCE(SUM(CASE WHEN d.paid = 0 THEN d.amount ELSE 0 END), 0) as total_debt
        FROM clients c
        LEFT JOIN debts d ON c.id = d.client_id
        WHERE c.owner_id = ? AND (c.name LIKE ? OR c.family_name LIKE ? OR c.phone LIKE ?)
        GROUP BY c.id, c.name, c.family_name, c.phone
        ORDER BY c.name 
        LIMIT 10
    ");
    $searchTerm = "%$term%";
    $stmt->execute([$owner_id, $searchTerm, $searchTerm, $searchTerm]);
} else {
    $stmt = $conn->prepare("
        SELECT c.id, c.name, c.family_name, c.phone,
               COALESCE(SUM(CASE WHEN d.paid = 0 THEN d.amount ELSE 0 END), 0) as total_debt
        FROM clients c
        LEFT JOIN debts d ON c.id = d.client_id
        WHERE c.name LIKE ? OR c.family_name LIKE ? OR c.phone LIKE ? 
        GROUP BY c.id, c.name, c.family_name, c.phone
        ORDER BY c.name 
        LIMIT 10
    ");
    $searchTerm = "%$term%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
}

$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($clients);
?>

