<?php
require_once "../extras/layout.php";
require_once "../classes/travel.php";

$travelObj = new Travel();
$user_id = $_SESSION["user_id"] ?? 1;

$status = $_GET['status'] ?? 'pending';
$search = $_GET['search'] ?? '';

// Default sorting = latest request date
$sort = $_GET['sort'] ?? 'request_latest';

// Get requests from database
$requests = $travelObj->getRequestsByStatus($user_id, $status);

/* =======================
   SEARCH FILTER
======================= */
if (!empty($search)) {
    $searchLower = strtolower($search);
    $requests = array_filter($requests, function($req) use ($searchLower) {
        return str_contains(strtolower($req['subject_name'] ?? ''), $searchLower) ||
               str_contains(strtolower($req['destination']), $searchLower) ||
               str_contains(strtolower($req['purpose']), $searchLower);
    });
}

/* =======================
   SORTING LOGIC
======================= */
switch($sort) {
    case 'request_latest':
        usort($requests, fn($a, $b) => strtotime($b['created_at']) <=> strtotime($a['created_at']));
        break;

    case 'request_oldest':
        usort($requests, fn($a, $b) => strtotime($a['created_at']) <=> strtotime($b['created_at']));
        break;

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

/* =======================
   KEEP PARAMS ON TAB SWITCH
======================= */
function buildQuery($status, $search, $sort) {
    $params = [];
    if (!empty($search)) $params[] = "search=" . urlencode($search);
    if (!empty($sort))   $params[] = "sort=" . urlencode($sort);
    $params[] = "status=$status";
    return "?" . implode("&", $params);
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
                placeholder="Search requests..."
                class="search-input"
            >

            <select name="sort" class="sort-select">
                <option value="request_latest" <?= $sort=='request_latest'?'selected':'' ?>>Request Date (Latest)</option>
                <option value="request_oldest" <?= $sort=='request_oldest'?'selected':'' ?>>Request Date (Oldest)</option>
                <option value="date_latest" <?= $sort=='date_latest'?'selected':'' ?>>Travel Date (Latest)</option>
                <option value="date_oldest" <?= $sort=='date_oldest'?'selected':'' ?>>Travel Date (Oldest)</option>
                <option value="cost_high" <?= $sort=='cost_high'?'selected':'' ?>>Total Cost (High → Low)</option>
                <option value="cost_low" <?= $sort=='cost_low'?'selected':'' ?>>Total Cost (Low → High)</option>
            </select>

            <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
            <button type="submit" class="apply-btn">Apply</button>
        </div>

        <!-- STATUS TABS -->
        <div class="status-tabs">
            <a href="<?= buildQuery('pending', $search, $sort) ?>" class="<?= $status=='pending'?'active':'' ?>">Pending</a>
            <a href="<?= buildQuery('approved', $search, $sort) ?>" class="<?= $status=='approved'?'active':'' ?>">Approved</a>
            <a href="<?= buildQuery('rejected', $search, $sort) ?>" class="<?= $status=='rejected'?'active':'' ?>">Rejected</a>
        </div>
    </form>

    <!-- REQUEST LIST -->
    <div class="requests-list">
        <?php if (empty($requests)): ?>
            <p class="no-requests">No <?= ucfirst($status) ?> requests found.</p>
        <?php else: ?>
            <?php foreach ($requests as $index => $req): ?>

                <?php
                $backPage = ($status === 'pending') ? 'requests.php'
                          : ($status === 'approved' ? 'approved_requests.php'
                          : 'rejected_requests.php');

                $prevId = $index > 0 ? $requests[$index - 1]['request_id'] : null;
                $nextId = $index < count($requests) - 1 ? $requests[$index + 1]['request_id'] : null;
                ?>

                <a href="viewrequest.php?id=<?= $req['request_id'] ?>&from=<?= urlencode($backPage) ?>&prev=<?= $prevId ?>&next=<?= $nextId ?>"
                   class="request-row">

                    <div class="request-info">
                        <div class="left-info">
                            <h2 class="subject"><?= htmlspecialchars($req['subject_name'] ?? 'No Subject') ?></h2>
                            <span class="destination"><?= htmlspecialchars($req['destination']) ?></span>
                            <small class="date">
                                Request Date: <?= date('M d, Y', strtotime($req['created_at'])) ?>
                            </small>
                            <small class="date">
                                Travel Start: <?= date('M d, Y', strtotime($req['start_date'])) ?>
                            </small>
                            <small class="date">
                                Total Cost: ₱<?= number_format($req['total_cost'], 2) ?>
                            </small>
                        </div>
                    </div>

                    <div class="status-badge <?= strtolower($status) ?>">
                        <?= strtoupper($status) ?>
                    </div>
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
.subject {
    margin: 0 0 4px 0;
}
.destination, .date {
    font-size: 0.9rem;
    color: #555;
}
</style>

<?php
$content = ob_get_clean();
renderLayout("Requests", $content);
?>
