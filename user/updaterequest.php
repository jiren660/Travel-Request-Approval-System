<?php
require_once "../classes/travel.php";
require_once "../classes/database.php";
require_once "../extras/layout.php";

if (session_status() === PHP_SESSION_NONE) session_start();

$travelObj = new Travel();
$dbObj = new Database();
$conn = $dbObj->connect();
$user_id = $_SESSION["user_id"] ?? 1;

// request ID
$request_id = $_GET["id"] ?? null;
if (!$request_id) {
    header("Location: viewrequest.php");
    exit;
}

// fetch request
$request = $travelObj->getRequestById($request_id);
if (!$request || $request["user_id"] != $user_id) die("Unauthorized access.");

// fetch expenses
$expenses = $travelObj->getExpensesByRequestId($request_id);

// fetch subjects and expense types
$subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$expTypes = $conn->query("SELECT id, name FROM expense_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$errors = ["subject_id" => "", "destination" => "", "purpose" => "", "start_date" => "", "end_date" => "", "expenses" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $destination = trim(htmlspecialchars($_POST['destination']));
    $purpose = trim(htmlspecialchars($_POST['purpose']));
    $start_date = trim($_POST['start_date']);
    $end_date = trim($_POST['end_date']);

    $expense_type_ids = $_POST["expense_type"] ?? [];
    $amounts = $_POST["amount"] ?? [];
    $new_expenses = [];
    $total = 0;

    for ($i = 0; $i < count($expense_type_ids); $i++) {
        $type_id = intval($expense_type_ids[$i]);
        $amt = floatval($amounts[$i]);
        if ($type_id > 0 && $amt > 0) {
            $new_expenses[] = ['expense_type_id' => $type_id, 'amount' => $amt];
            $total += $amt;
        }
    }

    // validations
    if ($subject_id <= 0) $errors["subject_id"] = "Subject required";
    if (empty($destination)) $errors["destination"] = "Destination required";
    if (empty($purpose)) $errors["purpose"] = "Purpose required";
    if (empty($start_date)) $errors["start_date"] = "Start date required";
    if (empty($end_date)) $errors["end_date"] = "End date required";
    if (empty($new_expenses)) $errors["expenses"] = "Add at least one expense";

    if (empty(array_filter($errors))) {
        $data = [
            'subject_id' => $subject_id,
            'destination' => $destination,
            'purpose' => $purpose,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'total_cost' => $total,
            'expenses' => $new_expenses
        ];

        if ($travelObj->updateRequest($request_id, $data)) {
            echo "<script>alert('Travel request updated successfully!'); window.location.href='viewrequest.php?status=updated';</script>";
            exit;
        } else {
            echo "<script>alert('Failed to update travel request!');</script>";
        }
    }
}

ob_start();
?>

<link rel="stylesheet" href="../css/addrequest.css">
<div class="form-container">
    <form method="POST" style="display:flex;gap:30px;">

        <!-- Left -->
        <div class="left-section">
            <label>Subject <span>*</span></label>
            <select name="subject_id" required>
                <option value="">Select Subject</option>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?= $sub['id'] ?>" <?= ($request['subject_id'] == $sub['id'] ? 'selected' : '') ?>><?= htmlspecialchars($sub['name']) ?></option>
                <?php endforeach; ?>
            </select>


            <style>
                .right-section label {
                    font-weight: 600;
                    margin-bottom: 6px;
                    display: block;
                    font-size: 14px;
                }

                .right-section label span {
                    color: red;
                    font-weight: bold;
                }

                .expense-row {
                    display: flex;
                    gap: 10px;
                    margin-bottom: 12px;
                }

                .expense-row select,
                .expense-row input[type="number"] {
                    padding: 10px;
                    border: 1px solid #ccc;
                    border-radius: 8px;
                    font-size: 14px;
                    width: 100%;
                    outline: none;
                    transition: .2s ease;
                }

                .expense-row select:focus,
                .expense-row input[type="number"]:focus {
                    border-color: #4A90E2;
                    box-shadow: 0 0 0 3px rgba(74, 144, 226, .15);
                }

                .remove-expense {
                    background: #e74c3c;
                    border: none;
                    color: white;
                    padding: 8px 10px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 13px;
                }

                .remove-expense:hover {
                    background: #c0392b;
                }

                .add-expense-btn {
                    margin-top: 8px;
                    background: #4A90E2;
                    color: #fff;
                    border: none;
                    padding: 8px 14px;
                    border-radius: 8px;
                    font-size: 13px;
                    cursor: pointer;
                }

                .add-expense-btn:hover {
                    background: #3273c7;
                }



                .left-section label {
                    font-weight: 600;
                    margin-bottom: 5px;
                    display: block;
                    font-size: 14px;
                }

                .left-section label span {
                    color: red;
                    font-weight: bold;
                }

                .left-section select {
                    width: 100%;
                    padding: 10px 12px;
                    border: 1px solid #d0d0d0;
                    border-radius: 8px;
                    font-size: 14px;
                    outline: none;
                    transition: 0.2s ease;
                    background: #fff;
                }

                .left-section select:focus {
                    border-color: #4A90E2;
                    box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.15);
                }
            </style>

            <div class="error"><?= $errors["subject_id"] ?></div>

            <label>Destination <span>*</span></label>
            <input type="text" name="destination" required value="<?= htmlspecialchars($request['destination']) ?>">
            <div class="error"><?= $errors["destination"] ?></div>

            <label>Purpose <span>*</span></label>
            <textarea name="purpose" required><?= htmlspecialchars($request['purpose']) ?></textarea>
            <div class="error"><?= $errors["purpose"] ?></div>

            <label>Start Date <span>*</span></label>
            <input type="date" name="start_date" id="start_date" required value="<?= htmlspecialchars($request['start_date']) ?>" min="<?= date('Y-m-d') ?>">
            <div class="error"><?= $errors["start_date"] ?></div>

            <label>End Date <span>*</span></label>
            <input type="date" name="end_date" id="end_date" required value="<?= htmlspecialchars($request['end_date']) ?>">
            <div class="error"><?= $errors["end_date"] ?></div>
        </div>

        <!-- Right -->
        <div class="right-section">
            <label>Breakdown of Expenses <span>*</span></label>
            <div id="expense-list">
                <?php foreach ($expenses as $exp): ?>
                    <div class="expense-row" style="display:flex;gap:10px;margin-bottom:10px;">
                        <select name="expense_type[]" required style="flex:2;">
                            <option value="">Select Type</option>
                            <?php foreach ($expTypes as $et): ?>
                                <option value="<?= $et['id'] ?>" <?= ($exp['expense_type_id'] == $et['id'] ? 'selected' : '') ?>><?= htmlspecialchars($et['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="amount[]" class="amount" placeholder="Amount" step="0.01" required style="flex:1;" value="<?= $exp['amount'] ?>">
                        <button type="button" class="remove-btn" style="color:red;font-size:18px;">×</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="error"><?= $errors["expenses"] ?></div>

            <button type="button" class="add-btn" id="add-expense">+ Add Expense</button>
            <div>Total Cost: ₱<span id="total-cost"><?= number_format($request["total_cost"], 2) ?></span></div>
            <input type="submit" value="Update Request">
        </div>

    </form>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const expenseList = document.getElementById("expense-list");
        const addBtn = document.getElementById("add-expense");
        const totalDisplay = document.getElementById("total-cost");

        function updateTotal() {
            let total = 0;
            document.querySelectorAll(".amount").forEach(input => {
                total += parseFloat(input.value) || 0;
            });
            totalDisplay.textContent = total.toLocaleString(undefined, {
                minimumFractionDigits: 2
            });
        }

        addBtn.addEventListener("click", () => {
            const div = document.createElement("div");
            div.className = "expense-row";
            div.style = "display:flex;gap:10px;margin-bottom:10px;";
            div.innerHTML = `
<select name="expense_type[]" required style="flex:2;">
<option value="">Select Type</option>
<?php foreach ($expTypes as $et): ?>
<option value="<?= $et['id'] ?>"><?= htmlspecialchars($et['name']) ?></option>
<?php endforeach; ?>
</select>
<input type="number" name="amount[]" class="amount" placeholder="Amount" step="0.01" required style="flex:1;">
<button type="button" class="remove-btn" style="color:red;font-size:18px;">×</button>
`;
            expenseList.appendChild(div);
        });

        expenseList.addEventListener("click", e => {
            if (e.target.classList.contains("remove-btn")) {
                e.target.parentElement.remove();
                updateTotal();
            }
        });

        expenseList.addEventListener("input", e => {
            if (e.target.classList.contains("amount")) updateTotal();
        });

        updateTotal();
    });
</script>

<?php
$content = ob_get_clean();
renderLayout("Update Travel Request", $content);
?>