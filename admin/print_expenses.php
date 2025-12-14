<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../main/login.php");
    exit;
}

require_once "../classes/travel.php";
$travelObj = new Travel();

// Filter GET
$selectedYear = intval($_GET['year'] ?? date('Y'));
$selectedMonth = $_GET['month'] ?? '';
$selectedMonth = ($selectedMonth === '') ? '' : intval($selectedMonth);
$sortExpense = $_GET['sort_expense'] ?? '';

// Get approved expenses
$expenses = $travelObj->getApprovedExpenses($selectedYear, $selectedMonth, $sortExpense);

$total = 0;
foreach ($expenses as $exp) {
    $total += floatval($exp['total_cost'] ?? 0);
}

// Page title
$monthText = ($selectedMonth === '') ? 'All Months' : date('F', mktime(0,0,0,$selectedMonth,1));
$title = "Approved Travel Expenses - $monthText $selectedYear";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<title><?= htmlspecialchars($title) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
<style>
    body { font-family: Arial, sans-serif; margin: 40px; color: #333; line-height: 1.5; }
    
    /* Header */
    .header { text-align: center; margin-bottom: 30px; }
    .header img { max-width: 80px; margin-bottom: 10px; }
    .header h1 { margin: 0; font-size: 24px; font-weight: bold; }
    .header p { margin: 2px 0; font-size: 14px; }

    /* Table styling */
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    th, td { border: 1px solid #999; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }

    .total-row { font-weight: bold; text-align: right; margin-top: 10px; }

    /* Footer */
    .footer { text-align: center; font-size: 12px; color: #666; margin-top: 40px; border-top: 1px solid #ccc; padding-top: 5px; }

    @media print {
        .no-print { display: none; }
    }
</style>
</head>
<body>

<!-- Print button -->
<button onclick="window.print()" class="btn btn-primary no-print mb-3">
    Print
</button>

<!-- Header -->
<div class="header">
    <img src="../assets/wmsulogo.png" alt="WMSU Logo">
    <h1>Western Mindanao State University</h1>
    <p>Normal Road, Baliwasan, Zamboanga City</p>
    <p>Tel. No.: (062) 991-2121 | Email: info@wmsu.edu.ph</p>
    <p><strong><?= htmlspecialchars($title) ?></strong></p>
</div>

<!-- Expenses Table -->
<div class="section">
    <?php if (!empty($expenses)): ?>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Subject</th>
                <th>Destination</th>
                <th>Total Cost (₱)</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($expenses as $exp): 
            $subject = $exp['subject'] ?? '—';
            $destination = $exp['destination'] ?? '—';
            $total_cost = floatval($exp['total_cost'] ?? 0);
            $created_at = $exp['created_at'] ?? ($exp['expense_date'] ?? null);
        ?>
            <tr>
                <td><?= htmlspecialchars($subject) ?></td>
                <td><?= htmlspecialchars($destination) ?></td>
                <td>₱<?= number_format($total_cost, 2) ?></td>
                <td><?= $created_at ? date('M d, Y', strtotime($created_at)) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="total-row">Total: ₱<?= number_format($total,2) ?></div>
    <?php else: ?>
        <p>No approved travels found for this period.</p>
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
