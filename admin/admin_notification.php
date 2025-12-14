<?php
require_once __DIR__ . '/../classes/database.php';

if (!isset($_SESSION['user_id'])) {
    echo "<!-- No admin logged in -->";
    return;
}

$user_id = $_SESSION['user_id'];

try {
    $db = new Database();
    $conn = $db->connect();
} catch (Exception $e) {
    error_log("Notification DB connect error: " . $e->getMessage());
    echo "<!-- DB connection failed -->";
    return;
}

// FETCH LATEST 10 NOTIFICATIONS
try {
    $stmt = $conn->prepare("
        SELECT * 
        FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt2 = $conn->prepare("
        SELECT COUNT(*) AS cnt 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt2->execute([$user_id]);
    $unreadRow = $stmt2->fetch(PDO::FETCH_ASSOC);
    $unread = $unreadRow ? intval($unreadRow['cnt']) : 0;
} catch (Exception $e) {
    error_log("Notification query error: " . $e->getMessage());
    $notifications = [];
    $unread = 0;
}
?>

<style>
    #notifContainer {
        position: relative;
        display: inline-block;
        margin-right: 12px;
    }

    #notifDropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 42px;
        width: 340px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        z-index: 9999;
        max-height: 400px;
        overflow-y: auto;
    }

    #notifDropdown.show {
        display: block;
    }

    #notifDropdownHeader {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border-bottom: 1px solid #e5e7eb;
        background-color: #f9fafb;
        font-weight: 600;
    }

    #markAllBtn {
        background: none;
        border: none;
        color: #2563eb;
        font-size: 12px;
        cursor: pointer;
    }

    .notif-item {
        padding: 12px 16px;
        border-bottom: 1px solid #f3f4f6;
        cursor: pointer;
        background: white;
        transition: background 0.2s;
    }

    .notif-item:hover {
        background: #f3f4f6;
    }

    .notif-unread {
        background: #fffaf0;
        font-weight: 600;
    }

    .no-notif {
        padding: 14px;
        color: #6b7280;
        text-align: center;
    }

    .unread-badge {
        position: absolute;
        top: -6px;
        right: -6px;
        background: #ef4444;
        color: white;
        font-size: 11px;
        padding: 3px 7px;
        border-radius: 999px;
    }

    #notifIcon {
        margin-top: 5px;
        width: 45px;
        height: 30px;
        cursor: pointer;
    }
</style>

<div id="notifContainer">
    <img id="notifIcon" src="../assets/notification.png" alt="Notifications" />

    <?php if ($unread > 0): ?>
        <span class="unread-badge" id="notifCount"><?= $unread ?></span>
    <?php endif; ?>

    <div id="notifDropdown">
        <div id="notifDropdownHeader">
            <span>Notifications</span>
            <button id="markAllBtn">Mark all</button>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="no-notif">No notifications</div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="notif-item <?= $n['is_read'] == 0 ? 'notif-unread' : '' ?>"
                    data-id="<?= $n['id'] ?>"
                    data-link="<?= htmlspecialchars($n['link']) ?>">

                    <?= htmlspecialchars($n['message']) ?><br>
                    <small style="color:#777;"><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    (function() {
        const icon = document.getElementById('notifIcon');
        const dropdown = document.getElementById('notifDropdown');
        const countBadge = document.getElementById('notifCount');

        icon.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdown.classList.toggle('show');
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && e.target !== icon) {
                dropdown.classList.remove('show');
            }
        });

        document.querySelectorAll('#notifDropdown .notif-item').forEach(item => {
            item.addEventListener('click', async () => {
                const notifId = item.dataset.id;
                const link = item.dataset.link;

                try {
                    await fetch('../mark_read.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            notification_id: notifId
                        })
                    });

                    item.classList.remove('notif-unread');

                    if (countBadge) {
                        let val = parseInt(countBadge.innerText);
                        val = Math.max(0, val - 1);
                        if (val === 0) countBadge.remove();
                        else countBadge.innerText = val;
                    }

                } catch (err) {
                    console.error("Mark read failed", err);
                }

                window.location.href = link;
            });
        });
    })();
</script>