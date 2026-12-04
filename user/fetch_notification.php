<?php
session_start();
require_once __DIR__ . "/../classes/database.php";
header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];
$db = new Database();
$conn = $db->connect();

/* GET NOTIFICATIONS */
$stmt = $conn->prepare("
    SELECT id, message, link, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 15
");
$stmt->execute([$user_id]);
$notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* UNREAD COUNT */
$stmt2 = $conn->prepare("
    SELECT COUNT(*) FROM notifications
    WHERE user_id = ? AND is_read = 0
");
$stmt2->execute([$user_id]);
$unread = $stmt2->fetchColumn();

echo json_encode([
    "notifications" => $notifs,
    "unread" => (int)$unread
]);
