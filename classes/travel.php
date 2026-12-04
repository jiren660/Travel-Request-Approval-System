<?php
require_once "database.php";

class Travel {
    public $request_id = "";
    public $user_id = "";
    public $subject_id = "";
    public $purpose = "";
    public $destination = "";
    public $start_date = "";
    public $end_date = "";
    public $total_cost = 0.00;
    public $status = "pending";
    public $handled_by = null;
    public $handled_at = null;

    protected $db;

    public function __construct() {
        $this->db = new Database();
    }

    // GET DATABASE CONNECTION
    public function getConnection() {
        return $this->db->connect();
    }

    // ADD NEW REQUEST
    public function addRequest($expenses = []) {
        $conn = $this->db->connect();

        // CHECK REQUIRED FIELDS
        if (
            empty($this->subject_id) ||
            empty($this->destination) ||
            empty($this->purpose) ||
            empty($this->start_date) ||
            empty($this->end_date)
        ) {
            throw new Exception("All fields are required.");
        }

        // VALIDATE DATES
        $today = date('Y-m-d');
        if (strtotime($this->start_date) < strtotime($today)) {
            throw new Exception("Start date cannot be in the past.");
        }
        if (strtotime($this->end_date) < strtotime($this->start_date)) {
            throw new Exception("End date cannot be before start date.");
        }

        // INSERT REQUEST
        $sql = "INSERT INTO travel_request 
                (user_id, subject_id, destination, purpose, start_date, end_date, total_cost, status, created_at)
                VALUES 
                (:user_id, :subject_id, :destination, :purpose, :start_date, :end_date, :total_cost, :status, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(":subject_id", $this->subject_id, PDO::PARAM_INT);
        $stmt->bindParam(":destination", $this->destination);
        $stmt->bindParam(":purpose", $this->purpose);
        $stmt->bindParam(":start_date", $this->start_date);
        $stmt->bindParam(":end_date", $this->end_date);
        $stmt->bindParam(":total_cost", $this->total_cost);
        $stmt->bindParam(":status", $this->status);

        if ($stmt->execute()) {
            $request_id = $conn->lastInsertId();

            // ADD EXPENSES IF ANY
            if (!empty($expenses)) {
                foreach ($expenses as $exp) {
                    $type = $exp["expense_type_id"] ?? null;
                    $amount = $exp["amount"] ?? 0;
                    if ($type && $amount > 0) {
                        $this->addExpense($conn, $request_id, $type, $amount);
                    }
                }
            }
            return true;
        }
        return false;
    }

    // ADD EXPENSE RECORD
    public function addExpense($conn, $request_id, $expense_type_id, $amount) {
        $sql = "INSERT INTO travel_expense (request_id, expense_type_id, amount) 
                VALUES (:request_id, :expense_type_id, :amount)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);
        $stmt->bindParam(":expense_type_id", $expense_type_id, PDO::PARAM_INT);
        $stmt->bindParam(":amount", $amount);
        return $stmt->execute();
    }

    // GET SINGLE REQUEST
    public function getRequestById($id) {
        $conn = $this->db->connect();
      $sql = "SELECT tr.*, 
               u.username AS requester_username,
               u.email AS requester_email, 
               u.first_name AS requester_first_name,
               u.last_name AS requester_last_name,
               d.name AS department_name,
               h.first_name AS handled_first_name,
               h.last_name AS handled_last_name,
               s.name AS subject_name
        FROM travel_request tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN users h ON tr.handled_by = h.id
        LEFT JOIN departments d ON u.department_id = d.id
        LEFT JOIN subjects s ON tr.subject_id = s.id
        WHERE tr.request_id = :id";


        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        $request = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($request) {
            $request['expenses'] = $this->getExpenses($id);
        }
        return $request;
    }

    // GET EXPENSES BY REQUEST ID
    public function getExpenses($request_id) {
        $conn = $this->db->connect();
        $sql = "SELECT te.*, et.name AS expense_type_name
                FROM travel_expense te
                JOIN expense_types et ON te.expense_type_id = et.id
                WHERE te.request_id = :request_id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // VIEW ALL REQUESTS (ADMIN)
    public function viewAllRequests() {
        $conn = $this->db->connect();
        $sql = "SELECT 
                    tr.*, 
                    u.first_name AS requester_first_name, 
                    u.last_name AS requester_last_name,
                    h.first_name AS handled_first_name, 
                    h.last_name AS handled_last_name
                FROM travel_request tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN users h ON tr.handled_by = h.id
                ORDER BY 
                    CASE tr.status 
                        WHEN 'pending' THEN 1
                        WHEN 'approved' THEN 2
                        WHEN 'rejected' THEN 3
                        WHEN 'cancelled' THEN 4
                    END,
                    tr.request_id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // GET REQUESTS BY STATUS (ADMIN)
    public function getAllRequestsByStatus($status) {
    $conn = $this->db->connect();
    $sql = "SELECT tr.*,
                   u.username AS username,
                   CONCAT(u.first_name, ' ', u.last_name) AS user_name,
                   s.name AS subject_name
            FROM travel_request tr
            JOIN users u ON tr.user_id = u.id
            JOIN subjects s ON tr.subject_id = s.id
            WHERE tr.status = :status
            ORDER BY tr.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":status", $status);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function cancelRequest($requestId, $remarks, $adminId) {
    $conn = $this->db->connect();
    $sql = "UPDATE travel_request 
            SET status = 'Cancelled', remarks = :remarks, handled_by = :adminId, updated_at = NOW() 
            WHERE request_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":remarks", $remarks);
    $stmt->bindParam(":adminId", $adminId);
    $stmt->bindParam(":id", $requestId);
    return $stmt->execute();
}



    public function getExpensesByRequestId($request_id) {
    require_once __DIR__ . "/database.php"; // make sure path is correct
    $db = new Database();
    $conn = $db->connect(); // get PDO connection

    $stmt = $conn->prepare("
        SELECT te.id, te.expense_type_id, te.amount, et.name AS expense_type_name
        FROM travel_expense te
        JOIN expense_types et ON te.expense_type_id = et.id
        WHERE te.request_id = :request_id
        ORDER BY te.id
    ");
    $stmt->execute([':request_id' => $request_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    // APPROVE REQUEST (ADMIN ONLY)
    public function approveRequest($request_id, $approved_budget = null, $remarks = null, $handled_by = null) {
        $conn = $this->db->connect();

        if (empty($handled_by)) {
            throw new Exception("Missing handler ID for approval action.");
        }

        // CHECK IF USER IS ADMIN
        $stmt = $conn->prepare("SELECT role_id FROM users WHERE id = :uid");
        $stmt->bindParam(":uid", $handled_by, PDO::PARAM_INT);
        $stmt->execute();
        $role = $stmt->fetchColumn();
        if ($role != 1) {
            throw new Exception("Only admins can approve requests.");
        }

        $sql = "UPDATE travel_request 
                SET status = 'approved', 
                    approved_budget = :approved_budget, 
                    remarks = :remarks,
                    handled_by = :handled_by,
                    handled_at = NOW()
                WHERE request_id = :request_id";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(":approved_budget", $approved_budget !== null ? $approved_budget : null, $approved_budget !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(":remarks", $remarks !== null ? $remarks : null, $remarks !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindParam(":handled_by", $handled_by, PDO::PARAM_INT);
        $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // REJECT REQUEST (ADMIN ONLY)
    public function rejectRequest($request_id, $remarks = null, $handled_by = null) {
        $conn = $this->db->connect();

        if (empty($handled_by)) {
            throw new Exception("Missing handler ID for rejection action.");
        }

        // CHECK IF USER IS ADMIN
        $stmt = $conn->prepare("SELECT role_id FROM users WHERE id = :uid");
        $stmt->bindParam(":uid", $handled_by, PDO::PARAM_INT);
        $stmt->execute();
        $role = $stmt->fetchColumn();
        if ($role != 1) {
            throw new Exception("Only admins can reject requests.");
        }

        $sql = "UPDATE travel_request 
                SET status = 'rejected', 
                    remarks = :remarks,
                    handled_by = :handled_by,
                    handled_at = NOW()
                WHERE request_id = :request_id";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(":remarks", $remarks !== null ? $remarks : null, $remarks !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindParam(":handled_by", $handled_by, PDO::PARAM_INT);
        $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // UPDATE REQUEST (USER CAN EDIT IF PENDING)
public function updateRequest($request_id, $data = []) {
    $conn = $this->db->connect();
    $conn->beginTransaction();

    try {
        $subject_id = $data['subject_id'] ?? 0;
        $destination = $data['destination'] ?? '';
        $purpose = $data['purpose'] ?? '';
        $start_date = $data['start_date'] ?? '';
        $end_date = $data['end_date'] ?? '';
        $total_cost = $data['total_cost'] ?? 0;
        $expenses = $data['expenses'] ?? [];

        // Update main travel request
        $sql = "UPDATE travel_request 
                SET subject_id = :subject_id, 
                    destination = :destination, 
                    purpose = :purpose, 
                    start_date = :start_date, 
                    end_date = :end_date, 
                    total_cost = :total_cost
                WHERE request_id = :request_id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":subject_id", $subject_id, PDO::PARAM_INT);
        $stmt->bindParam(":destination", $destination);
        $stmt->bindParam(":purpose", $purpose);
        $stmt->bindParam(":start_date", $start_date);
        $stmt->bindParam(":end_date", $end_date);
        $stmt->bindParam(":total_cost", $total_cost);
        $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);
        $stmt->execute();

        // Delete old expenses
        $del = $conn->prepare("DELETE FROM travel_expense WHERE request_id = :request_id");
        $del->bindParam(":request_id", $request_id, PDO::PARAM_INT);
        $del->execute();

        // Insert new expenses
        if (!empty($expenses)) {
            $ins = $conn->prepare("INSERT INTO travel_expense (request_id, expense_type_id, amount) VALUES (:request_id, :expense_type_id, :amount)");
            foreach ($expenses as $exp) {
                if (isset($exp['expense_type_id'], $exp['amount'])) {
                    $ins->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                    $ins->bindParam(":expense_type_id", $exp['expense_type_id'], PDO::PARAM_INT);
                    $ins->bindParam(":amount", $exp['amount']);
                    $ins->execute();
                }
            }
        }

        $conn->commit();
        return true;

    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Failed to update travel request: " . $e->getMessage());
        return false;
    }
}


    // DELETE PENDING REQUEST
    public function deleteRequest($request_id) {
        $conn = $this->db->connect();
        $sql = "DELETE FROM travel_request WHERE request_id = :request_id AND status = 'pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":request_id", $request_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // GET USER REQUESTS
    public function getUserRequests($user_id) {
        $conn = $this->db->connect();
        $sql = "SELECT * FROM travel_request WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($requests as &$r) {
            $r["expenses"] = $this->getExpenses($r["request_id"]);
        }
        return $requests;
    }

    // GET REQUEST IDS
    public function getAllRequestIds() {
        $conn = $this->db->connect();
        $sql = "SELECT request_id FROM travel_request ORDER BY request_id ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // GET REQUEST IDS BY STATUS
    public function getAllRequestIdsByStatus($status) {
        $conn = $this->db->connect();
        $sql = "SELECT request_id FROM travel_request WHERE LOWER(status) = LOWER(:status) ORDER BY request_id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(":status", $status, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // GET REQUESTS BY STATUS (USER)
   public function getRequestsByStatus($user_id, $status) {
    $conn = $this->db->connect();
    $sql = "SELECT tr.*, s.name AS subject_name
            FROM travel_request tr
            LEFT JOIN subjects s ON tr.subject_id = s.id
            WHERE tr.user_id = :user_id 
              AND LOWER(tr.status) = LOWER(:status)
            ORDER BY tr.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
    $stmt->bindParam(":status", $status, PDO::PARAM_STR);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($requests as &$r) {
        $r["expenses"] = $this->getExpenses($r["request_id"]);
    }
    return $requests;
}


    // COUNT REQUESTS PER MONTH
    public function getRequestsCountPerMonth($year = null) {
        $conn = $this->db->connect();
        if ($year === null) $year = date('Y');

        $sql = "SELECT MONTH(created_at) AS month, COUNT(*) AS total_requests
                FROM travel_request
                WHERE YEAR(created_at) = :year
                GROUP BY MONTH(created_at)
                ORDER BY MONTH(created_at)";
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':year', $year, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // COUNT REQUESTS BY STATUS
    public function getStatusCounts() {
        $conn = $this->db->connect();
        $sql = "SELECT status, COUNT(*) AS total
                FROM travel_request
                GROUP BY status";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
// APPROVED EXPENSES WITH SORT AND SUBJECT NAME
public function getApprovedExpenses($year, $month = null, $sort = null) {
    $conn = $this->db->connect(); 
    $sql = "SELECT tr.request_id, s.name AS subject, tr.destination, tr.total_cost, tr.created_at
            FROM travel_request tr
            JOIN subjects s ON tr.subject_id = s.id
            WHERE tr.status = 'approved'
            AND YEAR(tr.created_at) = :year";

    if (!empty($month)) {
        $sql .= " AND MONTH(tr.created_at) = :month";
    }

    if ($sort === 'high') {
        $sql .= " ORDER BY tr.total_cost DESC";
    } elseif ($sort === 'low') {
        $sql .= " ORDER BY tr.total_cost ASC";
    } else {
        $sql .= " ORDER BY tr.created_at DESC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':year', $year, PDO::PARAM_INT);
    if (!empty($month)) $stmt->bindValue(':month', $month, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    // ADD NOTIFICATION
    public function addNotification($user_id, $message, $link = null) {
        $conn = $this->db->connect();
        $sql = "INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        return $stmt->execute([$user_id, $message, $link]);
    }

    // GET NOTIFICATIONS
    public function getNotifications($user_id) {
        $conn = $this->db->connect();
        $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // MARK NOTIFICATION AS READ
    public function markAsRead($notif_id) {
        $conn = $this->db->connect();
        $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        return $stmt->execute([$notif_id]);
    }
function notifyAdmins($conn, $userId, $requestId) {
    // 1. Get admin role ID
    $adminRoleId = $conn->query("SELECT id FROM roles WHERE name='admin'")->fetchColumn();
    if (!$adminRoleId) return;

    // 2. Get all admins
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE role_id = :role_id");
    $stmt->execute([':role_id' => $adminRoleId]);
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Get current user info
    $stmtUser = $conn->prepare("SELECT username FROM users WHERE id = :uid");
    $stmtUser->execute([':uid' => $userId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
    if (!$user) return;

    // 4. Insert notifications
    $stmtInsert = $conn->prepare("
        INSERT INTO notifications (user_id, message, link, is_read, created_at)
        VALUES (:user_id, :message, :link, 0, NOW())
    ");

    foreach ($admins as $admin) {
        if (!$admin['id']) continue; // skip invalid ids
        $stmtInsert->execute([
            ':user_id' => $admin['id'],
            ':message' => "New travel request submitted by {$user['username']}.",
            ':link' => "/normaltravel/travel/admin/viewrequest.php?id={$requestId}"
        ]);
    }
}



}
?>
