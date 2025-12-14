<?php
require_once "../classes/travel.php";
if (session_status() === PHP_SESSION_NONE) session_start();

header("Content-Type: application/json");

$travel = new Travel();
$input = json_decode(file_get_contents("php://input"), true);

$request_id = $input["request_id"] ?? null;
$reason = trim($input["reason"] ?? "");

if (!$request_id) {
    echo json_encode([
        "success" => false,
        "message" => "Missing request ID"
    ]);
    exit;
}

try {
    $conn = $travel->getConnection();

    // Optional: Ensure 'cancelled' exists in ENUM (case-insensitive)
    $sqlCheck = "SHOW COLUMNS FROM travel_request LIKE 'status'";
    $check = $conn->query($sqlCheck)->fetch(PDO::FETCH_ASSOC);
    if (!str_contains(strtolower($check['Type']), 'cancelled')) {
        $conn->exec("
            ALTER TABLE travel_request
            MODIFY COLUMN status ENUM('pending','approved','rejected','cancelled') 
            NOT NULL DEFAULT 'pending'
        ");
    }

    // Update travel request to cancelled
    $sql = "UPDATE travel_request 
            SET status = 'cancelled', remarks = :reason 
            WHERE request_id = :request_id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":reason", $reason);
    $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "No matching record found or already cancelled"
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
