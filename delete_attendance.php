<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

$conn = getDBConnection();

$data = json_decode(file_get_contents('php://input'), true);
$attendance_id = $data['attendance_id'];

$stmt = $conn->prepare("DELETE FROM attendance WHERE id = ?");
$success = $stmt->execute([$attendance_id]);

header('Content-Type: application/json');
echo json_encode(['success' => $success]);
?>

