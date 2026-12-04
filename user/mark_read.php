<?php
session_start();
require_once __DIR__ . "/../classes/database.php";
header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No user logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['notification_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing notification_id']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->connect();

    // ✅ Update only the clicked notification
    $stmt = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$data['notification_id'], $user_id]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
