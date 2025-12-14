<?php
require_once "../classes/Travel.php";
require_once "../classes/Database.php";

$travel = new Travel();
$conn = (new Database())->connect();

$today = date("Y-m-d");
$oneDayBefore = date("Y-m-d", strtotime("+1 day"));

// 1 DAY BEFORE REMINDER
$stmt = $conn->prepare("
    SELECT * FROM travel_request 
    WHERE start_date = :startDate 
    AND status = 'Approved'
");
$stmt->execute([':startDate' => $oneDayBefore]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($requests as $req) {
    $travel->notifyAdmin(
        "Reminder: Travel for {$req['destination']} starts tomorrow.",
        "admin/viewrequest.php?id=" . $req['request_id']
    );
}

// SAME DAY REMINDER
$stmt2 = $conn->prepare("
    SELECT * FROM travel_request 
    WHERE start_date = :today 
    AND status = 'Approved'
");
$stmt2->execute([':today' => $today]);
$requestsToday = $stmt2->fetchAll(PDO::FETCH_ASSOC);

foreach ($requestsToday as $req) {
    $travel->notifyAdmin(
        "Reminder: Travel for {$req['destination']} starts today.",
        "admin/viewrequest.php?id=" . $req['request_id']
    );
}
