<?php
require_once '../config/database.php';
checkLogin();

$conn = getDBConnection();
$date = $_GET['date'] ?? date('Y-m-d');

// Get package sales for the date
$stmt = $conn->prepare("
    SELECT ps.amount, c.name as client_name, p.name as package_name
    FROM package_sales ps
    JOIN clients c ON ps.client_id = c.id
    JOIN packages p ON ps.package_id = p.id
    WHERE ps.sale_date = ?
    ORDER BY ps.created_at DESC
");
$stmt->execute([$date]);
$packageSales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get POS sales for the date
$stmt = $conn->prepare("
    SELECT pos.total_amount as amount, 
           IFNULL(c.name, 'Walk-in') as client_name,
           GROUP_CONCAT(CONCAT(i.name, ' x', psi.quantity) SEPARATOR ', ') as items
    FROM pos_sales pos
    LEFT JOIN clients c ON pos.client_id = c.id
    LEFT JOIN pos_sale_items psi ON pos.id = psi.sale_id
    LEFT JOIN items i ON psi.item_id = i.id
    WHERE pos.sale_date = ? AND pos.refunded = 0
    GROUP BY pos.id
    ORDER BY pos.created_at DESC
");
$stmt->execute([$date]);
$posSales = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'packages' => $packageSales,
    'pos' => $posSales
]);
?>

