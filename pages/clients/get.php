<?php
require_once __DIR__ . '/../../config/database.php';
checkLogin();

if (!hasPermission('clients')) {
    die('Access denied');
}

if (!isset($_GET['id'])) {
    die('Client ID required');
}

$conn = getDBConnection();
$client_id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    die('Client not found');
}

header('Content-Type: application/json');
echo json_encode($client);
?>

