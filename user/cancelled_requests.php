<?php
require_once "../extras/layout.php";
require_once "../classes/travel.php";

// Redirect if not logged in
if (empty($_SESSION['user_id']) || empty($_SESSION['user_role'])) {
    header("Location: ../main/login.php");
    exit();
}

// Only allow users
if ($_SESSION['user_role'] !== 'user') {
    header("Location: ../admin/admin.php");
    exit();
}

$travelObj = new Travel();
$user_id = $_SESSION["user_id"];
$status = 'cancelled';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'date_latest';

// Fetch cancelled requests
$requests = $travelObj->getRequestsByStatus($user_id, $status);

// --- Search Filter ---
if (!empty($search)) {
    $searchLower = strtolower($search);
    $requests = array_filter($requests, function($req) use ($searchLower) {
        return str_contains(strtolower($req['subject']), $searchLower)
            || str_contains(strtolower($req['destination']), $searchLower)
            || str_contains(strtolower($req['purpose']), $searchLower);
    });
}

// --- Sorting ---
switch($sort) {
    case 'date_latest':
        usort($requests, fn($a, $b) => strtotime($b['start_date']) <=> strtotime($a['start_date']));
        break;
    case 'date_oldest':
        usort($requests, fn($a, $b) => strtotime($a['start_date']) <=> strtotime($b['start_date']));
        break;
    case 'cost_high':
        usort($requests, fn($a, $b) => $b['total_cost'] <=> $a['total_cost']);
        break;
    case 'cost_low':
        usort($requests, fn($a, $b) => $a['total_cost'] <=> $b['total_cost']);
        break;
}

ob_start();
?>

<link rel="stylesheet" href="../css/requests.css">

<div class="content">

    <!-- TOP BAR -->
    <form method="GET" class="topbar">
        <div class="searching">
            <input
                type="text"
                name="search"
                value="<?= htmlspecialchars($search) ?>"
                placeholder="Search cancelled requests..."
                class="search-input"
            >
            <select name="sort" class="sort-select">
                <option value="date_latest" <?= $sort=='date_latest'?'selected':'' ?>>Travel Date (Latest)</option>
                <option value="date_oldest" <?= $sort=='date_oldest'?'selected':'' ?>>Travel Date (Oldest)</option>
                <option value="cost_high" <?= $sort=='cost_high'?'selected':'' ?>>Total Cost (High → Low)</option>
                <option value="cost_low" <?= $sort=='cost_low'?'selected':'' ?>>Total Cost (Low → High)</option>
            </select>
            <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
            <button type="submit" class="apply-btn">Apply</button>
        </div>
    </form>

    <!-- REQUEST LIST -->
    <div class="requests-list">
        <?php if (empty($requests)): ?>
            <p class="no-requests">No cancelled requests found.</p>
        <?php else: ?>
            <?php foreach ($requests as $req): ?>
                <a href="viewrequest.php?id=<?= $req['request_id'] ?>" class="request-row">
                    <div class="request-info">
                        <div class="left-info">
                            <h2 class="subject"><?= htmlspecialchars($req['subject_name'] ?? 'No Subject') ?></h2>
                            <span class="destination"><?= htmlspecialchars($req['destination']) ?></span>
                            <small class="date">
                                Travel Start: <?= date('M d, Y', strtotime($req['start_date'])) ?>
                            </small>
                            <small class="date">
                                Travel End: <?= date('M d, Y', strtotime($req['end_date'])) ?>
                            </small>
                            <small class="date">
                                Total Cost: ₱<?= number_format($req['total_cost'], 2) ?>
                            </small>
                        </div>
                    </div>
                    <div class="status-badge cancelled">CANCELLED</div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.left-info {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}
.subject { margin: 0 0 4px 0; }
.destination, .date {
    font-size: 0.9rem;
    color: #555;
}
.status-badge.cancelled {
    padding: 6px 16px;
    border-radius: 9999px;
    color: white;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    background-color: #797979;
}
</style>

<?php
$content = ob_get_clean();
renderLayout("Cancelled Requests", $content);
?>
