<?php
session_start();
require_once "../classes/travel.php";

$travel = new Travel();

$request_id = $_GET['id'] ?? null;
if (!$request_id) die("Invalid Request ID.");

// Fetch the request
$request = $travel->getRequestById($request_id);
if (!$request) die("Request not found.");

// Fetch expenses for this request, joined with expense type
$expenses = $travel->getExpenses($request_id);

// Calculate total expense
$total_expense = 0;
foreach ($expenses as $exp) {
    $total_expense += floatval($exp['amount']);
}

// Helper function to safely get array keys
function safe($array, $key, $default = '—') {
    return isset($array[$key]) ? $array[$key] : $default;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Travel Request Form</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; color: #333; line-height: 1.5; }
        .header { text-align: center; margin-bottom: 30px; }
        .header img { max-width: 80px; margin-bottom: 10px; }
        .header h1 { margin: 0; font-size: 24px; font-weight: bold; }
        .header p { margin: 2px 0; font-size: 14px; }
        .section { margin-bottom: 25px; }
        .section h4 { font-size: 16px; font-weight: bold; border-bottom: 1px solid #999; padding-bottom: 5px; margin-bottom: 15px; }
        .info p { margin: 3px 0; }
        .label { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #999; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .total-row { font-weight: bold; }
        .footer { text-align: center; font-size: 12px; color: #666; margin-top: 40px; border-top: 1px solid #ccc; padding-top: 5px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>

<!-- Print button -->
<button onclick="window.print()" class="btn btn-primary no-print mb-3">Print</button>

<!-- Header -->
<div class="header">
    <img src="../assets/wmsulogo.png" alt="WMSU Logo">
    <h1>Western Mindanao State University</h1>
    <p>Normal Road, Baliwasan, Zamboanga City</p>
    <p>Tel. No.: (062) 991-2121 | Email: info@wmsu.edu.ph</p>
    <p><strong>TRAVEL REQUEST FORM</strong></p>
</div>

<!-- Requester Info -->
<div class="section">
    <h4>Requester Information</h4>
    <div class="info">
        <p><span class="label">Requested By:</span> <?= safe($request, 'requester_first_name') . " " . safe($request, 'requester_last_name') ?></p>
        <p><span class="label">Department:</span> <?= safe($request, 'department_name') ?></p>
        <p><span class="label">Email:</span> <?= safe($request, 'requester_email') ?></p>
    </div>
</div>

<!-- Travel Details -->
<div class="section">
    <h4>Travel Details</h4>
    <div class="info">
        <p><span class="label">Subject:</span> <?= safe($request, 'subject_name') ?></p>
        <p><span class="label">Destination:</span> <?= safe($request, 'destination') ?></p>
        <p><span class="label">Purpose:</span> <?= safe($request, 'purpose') ?></p>
        <p><span class="label">Start Date:</span> <?= safe($request, 'start_date') !== '—' ? date("F d, Y", strtotime($request['start_date'])) : '—' ?></p>
        <p><span class="label">End Date:</span> <?= safe($request, 'end_date') !== '—' ? date("F d, Y", strtotime($request['end_date'])) : '—' ?></p>
        <p><span class="label">Status:</span> <?= safe($request, 'status') ?></p>
    </div>
</div>

<!-- Approval Info -->
<?php if (isset($request['handled_by']) && !empty($request['handled_by'])): ?>
<div class="section">
    <h4>Approval Information</h4>
    <div class="info">
        <p><span class="label">Handled By:</span> <?= safe($request, 'handled_first_name') . " " . safe($request, 'handled_last_name') ?></p>
        <p><span class="label">Handled At:</span> <?= isset($request['handled_at']) ? date("F d, Y h:i A", strtotime($request['handled_at'])) : '—' ?></p>
        <p><span class="label">Approved Budget:</span> ₱<?= number_format(floatval(safe($request, 'approved_budget', 0)), 2) ?></p>
        <p><span class="label">Remarks:</span> <?= safe($request, 'remarks') ?></p>
    </div>
</div>
<?php endif; ?>

<!-- Expenses Table -->
<div class="section">
    <h4>Breakdown of Costs</h4>
    <?php if (!empty($expenses)): ?>
    <table>
        <thead>
            <tr>
                <th>Expense Type</th>
                <th>Amount (₱)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($expenses as $exp): ?>
            <tr>
                <td><?= safe($exp, 'expense_type_name') ?></td>
                <td>₱<?= number_format(floatval(safe($exp, 'amount', 0)), 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td>Total</td>
                <td>₱<?= number_format($total_expense, 2) ?></td>
            </tr>
        </tbody>
    </table>
    <?php else: ?>
        <p>No expenses recorded for this request.</p>
    <?php endif; ?>
</div>

<!-- Footer -->
<div class="footer">
   All Rights Reserved | Western Mindanao State University 2025
</div>

<script>
  window.onload = function() {
      window.print();
  }
</script>
</body>
</html>
