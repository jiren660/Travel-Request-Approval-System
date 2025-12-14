<?php
session_start();

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../main/login.php");
    exit;
}

// Logout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../main/login.php");
    exit;
}

require_once "../classes/travel.php";
$travelObj = new Travel();

// Charts Data
$reqCounts = $travelObj->getRequestsCountPerMonth(); // [ ['month'=>1,'total_requests'=>n], ... ]
$statusCountsRaw = $travelObj->getStatusCounts();   // [ ['status'=>'Pending','total'=>3], ... ]

// filter out empty / null statuses (so no blank slice)
$statusCounts = [];
foreach ($statusCountsRaw as $s) {
    $st = isset($s['status']) ? trim($s['status']) : '';
    if ($st === '') continue; // skip empty status
    $statusCounts[] = ['status' => $st, 'total' => intval($s['total'])];
}

// Expense filters (GET)
$selectedYear = intval($_GET['year'] ?? date('Y'));
$selectedMonth = $_GET['month'] ?? '';
$selectedMonth = ($selectedMonth === '') ? '' : intval($selectedMonth);
$sortExpense = $_GET['sort_expense'] ?? '';

// get approved expenses (this function should return rows that include request_id, destination, total_cost, created_at)
$expenses = $travelObj->getApprovedExpenses($selectedYear, $selectedMonth, $sortExpense);

// Username
$username = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');

// prepare chart data (JS friendly)
$months = [];
$monthVals = [];
$monthMap = array_fill(1, 12, 0);
if (!empty($reqCounts) && is_array($reqCounts)) {
    foreach ($reqCounts as $r) {
        $m = intval($r['month']);
        if ($m >= 1 && $m <= 12) $monthMap[$m] = intval($r['total_requests']);
    }
}
for ($i = 1; $i <= 12; $i++) {
    $months[] = date('M', mktime(0, 0, 0, $i, 1));
    $monthVals[] = $monthMap[$i];
}

// status chart arrays
$statusLabels = array_map(fn($x) => $x['status'], $statusCounts);
$statusVals = array_map(fn($x) => intval($x['total']), $statusCounts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Admin Dashboard - Travel Request Approval System</title>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link rel="stylesheet" href="../css/home.css">
<style>
  *{box-sizing:border-box;font-family:"Poppins",sans-serif}
  body{margin:0;background:#f5f5f5;min-height:100vh;display:flex}
  .sidebar{width:80px;background:#800000;color:#fff;display:flex;flex-direction:column;align-items:center;gap:10px;padding-top:14px;transition:width .25s}
  .sidebar.expanded{width:220px;align-items:flex-start;padding-left:18px}
  .sidebar .icon{width:100%;display:flex;align-items:center;gap:8px;padding:14px;border-radius:8px;cursor:pointer}
  .sidebar img{width:32px;filter:brightness(0) invert(1)}
  .main{flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden}
  header{height:64px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;padding:0 20px}
  header h1{color:#800000;font-size:18px;margin:0}
  .profile-wrapper{position:relative}
  /* content: charts are visible in first viewport; table sits below and scrolls */
  .content{
    padding:20px;
    overflow:auto;
    height:calc(100vh - 64px);
    scroll-behavior:smooth;
  }
  .charts-area {
    display:flex;
    gap:20px;
    align-items:stretch;
    margin-bottom:20px;
    margin-top:450px;
  }
  .left-chart { flex:1; }
  .right-chart { width:360px; }

  .card{background:#fff;border-radius:12px;padding:16px;box-shadow:0 6px 18px rgba(0,0,0,0.04)}
  .card h3{margin:0 0 12px 0;color:#111}

  table{width:100%;border-collapse:collapse}
  table th, table td{padding:12px;border-bottom:1px solid #eee;text-align:left;font-size:14px}
  .filters{display:flex;gap:12px;align-items:center;margin-bottom:12px;flex-wrap:wrap}
  select,input{padding:8px;border-radius:8px;border:1px solid #ddd}
  .apply-btn{background:#800000;color:#fff;padding:8px 12px;border:none;border-radius:8px;cursor:pointer}
  .total-row{text-align:right;margin-top:8px;font-weight:700}

  /* Canvas sizing */
  .card canvas { width:100% !important; height:260px !important; }

  /* Expense area is intentionally below charts; give it a top margin so charts remain visible */
  #expensesSection { margin-top: 10px; }

  /* Clickable rows */
  .click-row { cursor:pointer; }
  .click-row:hover { background:#fff7f7; }

  #barChart, #pieChart { max-height: 260px; }


  /* Sidebar */
.sidebar {
  width: 80px;
  background: #800000;
  color: #fff;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding-top: 14px;
  transition: width 0.25s;
}
.sidebar.expanded { width: 220px; align-items: flex-start; padding-left: 18px; }
.sidebar .icon { width: 100%; display: flex; align-items: center; gap: 8px; padding: 14px; border-radius: 8px; cursor: pointer; }
.sidebar .icon img.sidebar-icon { height: 35px; width: 35px; margin-left: 10px; }

/* Header */
.header {
  height: 64px;
  background: #fff;
  border-bottom: 1px solid #eee;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 20px;
}
.header h1 { font-size: 18px; color: #800000; margin:0; }

/* Header right / profile */
.header-right { display: flex; align-items: center; gap: 12px; }
.user-info { display: flex; align-items: center; gap: 12px; }
.user-text { text-align: right; }
.signed-in { font-size: 12px; color: #666; }
.username { font-weight: 700; color: #111; }
.profile-img { width: 40px; height: 40px; border-radius: 50%; cursor: pointer; }

/* Dropdown menu */
.dropdown-menu {
  display: none;
  position: absolute;
  right: 0;
  top: 64px;
  background: #fff;
  border: 1px solid #ddd;
  border-radius: 8px;
  box-shadow: 0 6px 16px rgba(0,0,0,0.08);
  min-width: 200px;
  flex-direction: column;
  z-index: 1000;
}
.dropdown-menu a,
.dropdown-menu button {
  display: block;
  width: 100%;
  padding: 10px 12px;
  text-decoration: none;
  color: #333;
  text-align: left;
  background: none;
  border: none;
  cursor: pointer;
  font-size: 14px;
}
.dropdown-menu a:hover,
.dropdown-menu button:hover { background: #f5f5f5; }
.profile-wrapper.active .dropdown-menu { display: flex; flex-direction: column; }
</style>
</head>
<body>
<div class="sidebar" id="sidebar">
  <div class="icon" id="menuBtn">
    <img src="../assets/yumburger.png" alt="menu" class="sidebar-icon">
    <span class="text">Menu</span>
  </div>
  <a class="icon" href="admin.php">
    <img src="../assets/home1.png" alt="home" class="sidebar-icon">
    <span class="text">Home</span>
  </a>
  <a class="icon" href="admin-requests.php">
    <img src="../assets/view.png" alt="requests" class="sidebar-icon">
    <span class="text">Requests</span>
  </a>
  <a class="icon" href="dashboard.php">
    <img src="../assets/dashboard.png" alt="Dashboard" class="sidebar-icon">
    <span class="text">Dashboard</span>
  </a>
</div>

<div class="main">
  <header class="header">
    <h1>Admin | Travel Request Approval System</h1>
    <div class="header-right">
      <div class="user-info">
        <div class="user-text">
          <div class="signed-in">Signed in as</div>
          <div class="username"><?= $username ?></div>
        </div>
        <div class="profile-wrapper">
          <img id="profileBtn" src="../assets/user.png" alt="profile" class="profile-img">
          <div id="dropdownMenu" class="dropdown-menu">
            <a href="profile.php">View Profile</a>
            <a href="cancelled_requests.php">Cancelled Requests</a>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == 1): ?>
    <a href="manage_admin.php">Manage Admins</a>
<?php endif; ?>

            <form method="POST">
              <button name="logout">Logout</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </header>



  <div class="content" id="mainContent">
    <h2 style="text-align:center;margin:6px 0 18px 0;color:#111">Dashboard Overview</h2>

    <!-- Charts: top of page (visible on first view) -->
    <div class="charts-area">
      <div class="left-chart card">
        <h3>Requests Per Month (<?= date('Y') ?>)</h3>
        <canvas id="barChart"></canvas>
      </div>

      <div class="right-chart card">
        <h3>Status Breakdown</h3>
        <canvas id="pieChart"></canvas>

        <div style="margin-top:12px;">
          <?php if (empty($statusCounts)): ?>
            <div style="color:#666">No requests yet.</div>
          <?php else: foreach ($statusCounts as $s): ?>
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px dashed #f0f0f0">
              <div style="font-weight:600"><?= htmlspecialchars($s['status']) ?></div>
              <div style="color:#222;font-weight:700"><?= intval($s['total']) ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>

    <!-- Approved Expenses section is below charts; user will scroll to it -->
    <div id="expensesSection" class="card">
      <h3>Approved Travel Expenses</h3>

      <form method="GET" class="filters" id="expenseFilterForm">
        <label>
          Year
          <select name="year">
            <?php for ($y = 2023; $y <= date('Y'); $y++): ?>
              <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
          </select>
        </label>

        <label>
          Month
          <select name="month">
            <option value="">All</option>
            <?php for ($m=1;$m<=12;$m++): ?>
              <option value="<?= $m ?>" <?= ($selectedMonth== $m)?'selected':'' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
            <?php endfor; ?>
          </select>
        </label>

        <label>
          Sort
          <select name="sort_expense">
            <option value="">By date (newest)</option>
            <option value="high" <?= $sortExpense=='high' ? 'selected' : '' ?>>Amount: high → low</option>
            <option value="low"  <?= $sortExpense=='low'  ? 'selected' : '' ?>>Amount: low → high</option>
          </select>
        </label>

        <button type="submit" class="apply-btn">Apply</button>
      </form>

      <div id="expenseTableWrapper" style="height:360px; overflow:auto; margin-top:10px; border:1px solid #eee; border-radius:8px;">
        <table>
          <thead>
  <tr>
    <th>Subject</th>
    <th>Destination</th>
    <th>Total Cost (₱)</th>
    <th>Date</th>
  </tr>
</thead>
<tbody>
  <?php $total = 0; if (empty($expenses)): ?>
    <tr><td colspan="4" style="text-align:center;color:#666;padding:18px">No approved travels found.</td></tr>
  <?php else: foreach ($expenses as $exp): 
      // defensive checks
      $rid = $exp['request_id'] ?? ($exp['requestId'] ?? null);
      $subject = $exp['subject'] ?? '—';
      $destination = $exp['destination'] ?? '—';
      $total_cost = floatval($exp['total_cost'] ?? ($exp['amount'] ?? 0));
      $created_at = $exp['created_at'] ?? ($exp['expense_date'] ?? null);
      $total += $total_cost;
  ?>
    <tr class="click-row" data-id="<?= htmlspecialchars($rid) ?>">
            <td><?= htmlspecialchars($subject) ?></td>
      <td><?= htmlspecialchars($destination) ?></td>
      <td>₱<?= number_format($total_cost, 2) ?></td>
      <td><?= $created_at ? date('M d, Y', strtotime($created_at)) : '—' ?></td>
    </tr>
  <?php endforeach; endif; ?>
</tbody>

        </table>
      </div>

<div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px;">
    <!-- Print button on LEFT -->
    <a href="print_expenses.php?year=<?= $selectedYear ?>&month=<?= $selectedMonth ?>&sort_expense=<?= $sortExpense ?>" 
       target="_blank"
       style="display:flex; align-items:center; gap:6px; background:white; color:#2563eb; border:1px solid #2563eb; padding:8px 15px; border-radius:6px; text-decoration:none;">
       <i class="fa fa-print"></i>Print
    </a>

    <!-- Total on RIGHT -->
    <div style="font-weight:bold; font-size:16px;">
        Total: ₱<?= number_format($total,2) ?>
    </div>
</div>

    
  </div> <!-- content -->
</div> <!-- main -->

<script>
  // Sidebar / profile toggle
  const menuBtn = document.getElementById('menuBtn');
  const sidebar = document.getElementById('sidebar');
  const profileBtn = document.getElementById('profileBtn');
  const dropdownMenu = document.getElementById('dropdownMenu');

  menuBtn?.addEventListener('click', ()=> sidebar.classList.toggle('expanded'));
  profileBtn?.addEventListener('click', (e)=> { e.stopPropagation(); dropdownMenu.style.display = dropdownMenu.style.display === 'block' ? 'none' : 'block'; });
  document.addEventListener('click', (e)=> { if (!profileBtn.contains(e.target) && !dropdownMenu.contains(e.target)) dropdownMenu.style.display = 'none'; });

  // Chart data from PHP
  const monthLabels = <?= json_encode($months, JSON_HEX_TAG); ?>;
  const monthValues = <?= json_encode($monthVals, JSON_HEX_TAG); ?>;
  const statusLabels = <?= json_encode($statusLabels, JSON_HEX_TAG); ?>;
  const statusValues = <?= json_encode($statusVals, JSON_HEX_TAG); ?>;

  // create bar chart
  const ctxBar = document.getElementById('barChart').getContext('2d');
  const barChart = new Chart(ctxBar, {
    type: 'bar',
    data: {
      labels: monthLabels,
      datasets: [{
        label: 'Requests',
        data: monthValues,
        backgroundColor: 'rgba(128,0,0,0.8)',
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: { beginAtZero: true, ticks: { stepSize: 1 } }
      },
      plugins: { legend: { display: false } }
    }
  });

  // create pie/doughnut chart
  const ctxPie = document.getElementById('pieChart').getContext('2d');
  const colors = ['#f39c12','#2ecc71','#e74c3c','#95a5a6','#95a5a6','#9b59b6'];
  const pieChart = new Chart(ctxPie, {
    type: 'doughnut',
    data: {
      labels: statusLabels,
      datasets: [{
        data: statusValues,
        backgroundColor: colors.slice(0, statusLabels.length)
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' } }
    }
  });

  // Clickable expense rows -> navigate to viewrequest.php?id=...
  document.querySelectorAll('.click-row').forEach(r => {
    r.addEventListener('click', () => {
      const id = r.dataset.id;
      if (!id) return;
      // preserve scroll positions before navigating
      sessionStorage.setItem('mainScroll', document.getElementById('mainContent').scrollTop || window.scrollY || 0);
      const expenseWrapper = document.getElementById('expenseTableWrapper');
      if (expenseWrapper) sessionStorage.setItem('expenseScroll', expenseWrapper.scrollTop);
      window.location.href = `viewrequest.php?id=${encodeURIComponent(id)}`;
    });
  });

  // Restore scroll positions (main content + expense table)
  window.addEventListener('load', () => {
    const mainContent = document.getElementById('mainContent');
    const expenseWrapper = document.getElementById('expenseTableWrapper');

    // if we returned after a filter submit, we want to keep user where they were
    const savedMain = sessionStorage.getItem('mainScroll');
    if (savedMain !== null && mainContent) {
      // give the browser a tick to render charts first
      setTimeout(() => mainContent.scrollTop = parseInt(savedMain, 10) || 0, 50);
    }

    const savedExpense = sessionStorage.getItem('expenseScroll');
    if (savedExpense !== null && expenseWrapper) {
      setTimeout(() => expenseWrapper.scrollTop = parseInt(savedExpense, 10) || 0, 50);
    }
  });

  // Save scroll positions when user scrolls the main content or expense table
  const mainContentEl = document.getElementById('mainContent');
  const expenseWrapperEl = document.getElementById('expenseTableWrapper');
  if (mainContentEl) {
    mainContentEl.addEventListener('scroll', () => {
      sessionStorage.setItem('mainScroll', mainContentEl.scrollTop);
    });
  }
  if (expenseWrapperEl) {
    expenseWrapperEl.addEventListener('scroll', () => {
      sessionStorage.setItem('expenseScroll', expenseWrapperEl.scrollTop);
    });
  }

  // When user submits the filters form, save scroll position so page doesn't jump to top after reload
  const filterForm = document.getElementById('expenseFilterForm');
  if (filterForm) {
    filterForm.addEventListener('submit', (e) => {
      // Save current content scroll and expense scroll before submit
      const mc = document.getElementById('mainContent');
      if (mc) sessionStorage.setItem('mainScroll', mc.scrollTop);
      const ew = document.getElementById('expenseTableWrapper');
      if (ew) sessionStorage.setItem('expenseScroll', ew.scrollTop);
      // allow the form to submit normally
    });
  }
</script>

</body>
</html>
