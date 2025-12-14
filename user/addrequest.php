<?php
require_once "../classes/Database.php";
require_once "../extras/layout.php";


$travelObj = new Database(); // We'll use PDO directly here

$user_id = $_SESSION["user_id"] ?? 1;

// initialize form values
$request = [
    "subject_id" => "",
    "destination" => "",
    "purpose" => "",
    "start_date" => "",
    "end_date" => "",
    "expenses" => [],
    "total_cost" => ""
];

// initialize error messages
$errors = [
    "subject_id" => "",
    "destination" => "",
    "purpose" => "",
    "start_date" => "",
    "end_date" => "",
    "expenses" => "",
];

// fetch subjects for dropdown
$conn = $travelObj->connect();
$subjectsStmt = $conn->query("SELECT id, name FROM subjects ORDER BY name");
$subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);


function notifyAdmins($conn, $userId, $requestId) {
    // Get admin role ID
    $adminRoleId = $conn->query("SELECT id FROM roles WHERE name='admin'")->fetchColumn();
    if (!$adminRoleId) return;

    // Get all admins
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE role_id = :role_id");
    $stmt->execute([':role_id' => $adminRoleId]);
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get current user info
    $stmtUser = $conn->prepare("SELECT username FROM users WHERE id = :uid");
    $stmtUser->execute([':uid' => $userId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
    if (!$user) return;

    // Insert notifications
    $stmtInsert = $conn->prepare("
        INSERT INTO notifications (user_id, message, link, is_read, created_at)
        VALUES (:user_id, :message, :link, 0, NOW())
    ");

    foreach ($admins as $admin) {
        if (!$admin['id']) continue;
        $stmtInsert->execute([
            ':user_id' => $admin['id'],
            ':message' => "New travel request submitted by {$user['username']}.",
            ':link' => "/normaltravel/travel/admin/viewrequest.php?id={$requestId}"
        ]);
    }
}

// // Step 2: Notify admin
// $request_id = $conn->lastInsertId();

// // Notify all admins
// notifyAdmins($conn, $user_id, $request_id);



if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $request["subject_id"] = $_POST["subject_id"] ?? "";
    $request["destination"] = trim($_POST["destination"] ?? "");
    $request["purpose"] = trim($_POST["purpose"] ?? "");
    $request["start_date"] = $_POST["start_date"] ?? "";
    $request["end_date"] = $_POST["end_date"] ?? "";

    $expense_types = $_POST["expense_type"] ?? [];
    $amounts = $_POST["amount"] ?? [];
    $expenses = [];
    $total = 0;

    for ($i = 0; $i < count($expense_types); $i++) {
        $type_id = intval($expense_types[$i]);
        $amt = floatval($amounts[$i]);
        if ($type_id > 0 && $amt > 0) {
            $expenses[] = ["expense_type_id" => $type_id, "amount" => $amt];
            $total += $amt;
        }
    }

    $request["expenses"] = $expenses;
    $request["total_cost"] = $total;

    // VALIDATIONS
    if (empty($request["subject_id"])) $errors["subject_id"] = "Subject is required.";
    if (empty($request["destination"])) $errors["destination"] = "Destination is required.";
    if (empty($request["purpose"])) $errors["purpose"] = "Purpose is required.";
    if (empty($request["start_date"])) $errors["start_date"] = "Start date is required.";
    if (empty($request["end_date"])) $errors["end_date"] = "End date is required.";
    if (empty($request["expenses"])) $errors["expenses"] = "Add at least one expense.";

    $today = date('Y-m-d');
    if (!empty($request["start_date"]) && $request["start_date"] < $today) {
        $errors["start_date"] = "Start date cannot be in the past.";
    }
    if (!empty($request["end_date"]) && $request["end_date"] < $request["start_date"]) {
        $errors["end_date"] = "End date cannot be before start date.";
    }

    // INSERT if no errors
    if (empty(array_filter($errors))) {
        try {
            $conn->beginTransaction();

            // Insert main request
            $stmt = $conn->prepare("
                INSERT INTO travel_request 
                (user_id, subject_id, destination, purpose, start_date, end_date, total_cost) 
                VALUES (:user_id, :subject_id, :destination, :purpose, :start_date, :end_date, :total_cost)
            ");
            $stmt->execute([
                ":user_id" => $user_id,
                ":subject_id" => $request["subject_id"],
                ":destination" => $request["destination"],
                ":purpose" => $request["purpose"],
                ":start_date" => $request["start_date"],
                ":end_date" => $request["end_date"],
                ":total_cost" => $request["total_cost"]
            ]);
            $request_id = $conn->lastInsertId();


          // Step 1: Get user info
$stmtUser = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$userInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);



            // Insert expenses
            $expStmt = $conn->prepare("
                INSERT INTO travel_expense (request_id, expense_type_id, amount) 
                VALUES (:request_id, :expense_type_id, :amount)
            ");
            foreach ($expenses as $exp) {
                $expStmt->execute([
                    ":request_id" => $request_id,
                    ":expense_type_id" => $exp["expense_type_id"],
                    ":amount" => $exp["amount"]
                ]);
            }

            notifyAdmins($conn, $user_id, $request_id);


            $conn->commit();
            header("Location: viewrequest.php");
            exit;
            

        } catch (PDOException $e) {
            $conn->rollBack();
            echo "Failed to save travel request: " . $e->getMessage();
        }
    }
}

ob_start();
?>

<link rel="stylesheet" href="../css/addrequest.css">
<div class="form-container">
  <form method="POST" style="display:flex; width:100%; gap:30px;">

 
    
    <!-- left side -->
    <div class="left-section">
      <h1>New Travel Request</h1>

     <div style="margin-bottom: 15px;">
    <label for="subject_id">Subject <span style="color:red">*</span></label>
    <select name="subject_id" id="subject_id" required 
            style="width:100%; padding:6px 10px; border-radius:6px; border:1px solid #ccc; margin-top:5px;">
        <option value="">Select Subject</option>
        <?php foreach ($subjects as $sub): ?>
            <option value="<?= $sub['id'] ?>" <?= ($request["subject_id"] == $sub['id'] ? "selected" : "") ?>>
                <?= htmlspecialchars($sub['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>


      <div class="error"><?= $errors["subject_id"] ?></div>

      <label>Destination <span>*</span></label>
      <input type="text" name="destination" required value="<?= htmlspecialchars($request['destination']) ?>">
      <div class="error"><?= $errors["destination"] ?></div>

      <label>Purpose <span>*</span></label>
      <textarea name="purpose" required><?= htmlspecialchars($request['purpose']) ?></textarea>
      <div class="error"><?= $errors["purpose"] ?></div>

      <label>Start Date <span>*</span></label>
      <input type="date" name="start_date" id="start_date" required 
             value="<?= htmlspecialchars($request['start_date']) ?>" min="<?= date('Y-m-d'); ?>">
      <div class="error"><?= $errors["start_date"] ?></div>

      <label>End Date <span>*</span></label>
      <input type="date" name="end_date" id="end_date" required 
             value="<?= htmlspecialchars($request['end_date']) ?>">
      <div class="error"><?= $errors["end_date"] ?></div>
    </div>

    <!-- right side -->
    <div class="right-section">
  <h1 style="visibility:hidden;">Expenses</h1>
  <label>Breakdown of Expenses <span>*</span></label>
  <div id="expense-list">
    <div class="expense-row" style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
      <select name="expense_type[]" required style="padding:6px 10px; border-radius:6px; border:1px solid #ccc; flex:2;">
          <option value="">Select Type</option>
          <?php
          $expTypes = $conn->query("SELECT id, name FROM expense_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
          foreach ($expTypes as $et): ?>
              <option value="<?= $et['id'] ?>"><?= htmlspecialchars($et['name']) ?></option>
          <?php endforeach; ?>
      </select>
          <input type="number" name="amount[]" class="amount" placeholder="Amount" step="0.01" required>
        </div>
      </div>
      <div class="error"><?= $errors["expenses"] ?></div>

      <button type="button" class="add-btn" id="add-expense">+ Add Expense</button>

      <div class="total">
        Total Cost: ₱<span id="total-cost">0.00</span>
      </div>

      <input type="submit" value="Submit Request">
      
    </div>
  </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const expenseList = document.getElementById("expense-list");
  const addBtn = document.getElementById("add-expense");
  const totalDisplay = document.getElementById("total-cost");
  const startDate = document.getElementById("start_date");
  const endDate = document.getElementById("end_date");

  startDate.addEventListener("change", () => {
    endDate.min = startDate.value;
    if (endDate.value && endDate.value < startDate.value) endDate.value = "";
  });

  function updateTotal() {
    let total = 0;
    document.querySelectorAll(".amount").forEach(input => { total += parseFloat(input.value) || 0; });
    totalDisplay.textContent = total.toLocaleString(undefined, { minimumFractionDigits: 2 });
  }

  addBtn.addEventListener("click", () => {
    const div = document.createElement("div");
    div.className = "expense-row";
    div.innerHTML = `
      <select name="expense_type[]" required>
          <option value="">Select Type</option>
          <?php foreach ($expTypes as $et): ?>
            <option value="<?= $et['id'] ?>"><?= htmlspecialchars($et['name']) ?></option>
          <?php endforeach; ?>
      </select>
      <input type="number" name="amount[]" class="amount" placeholder="Amount" step="0.01" required>
    `;
    expenseList.appendChild(div);
  });

  expenseList.addEventListener("input", e => { if(e.target.classList.contains("amount")) updateTotal(); });
});
</script>

<?php
$content = ob_get_clean();
renderLayout("Add Travel Request", $content);
?>
