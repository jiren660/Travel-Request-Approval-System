<?php
session_start();
require_once __DIR__ . "/../classes/database.php";

if (!isset($_SESSION['user_id'])) exit;

$db = new Database();
$conn = $db->connect();

$stmt = $conn->prepare("
    UPDATE notifications 
    SET is_read = 1 
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
