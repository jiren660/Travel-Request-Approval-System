<?php
require_once __DIR__ . '/../classes/database.php';

if (!isset($_SESSION['user_id'])) {
    echo "<!-- No user logged in -->";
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

// FETCH NOTIFICATIONS
try {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt2 = $conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0");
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
        width: 320px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        z-index: 9999;
        max-height: 360px;
        overflow-y: auto;
    }

    #notifDropdown.show {
        display: block;
    }

    .notif-item {
        padding: 12px;
        border-bottom: 1px solid #f3f4f6;
        cursor: pointer;
        background: white;
    }

    .notif-item:hover {
        background: #f9fafb;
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

    /* Group headers */
    .notif-group {
        font-weight: 600;
        padding: 8px 12px;
        background: #f3f4f6;
        border-bottom: 1px solid #e5e7eb;
    }

    #markAllBtn {
        background: none;
        border: none;
        color: #2563eb;
        font-size: 12px;
        cursor: pointer;
    }

    #notifDropdownHeader {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 12px;
        border-bottom: 1px solid #eee;
    }
</style>

<div id="notifContainer">
    <img id="notifIcon" src="../assets/notification.png" alt="Notifications" />

    <?php if ($unread > 0): ?>
        <span class="unread-badge" id="notifCount"><?= $unread ?></span>
    <?php endif; ?>

    <div id="notifDropdown">
        <div id="notifDropdownHeader">
            <strong>Notifications</strong>
            <button id="markAllBtn">Mark all</button>
        </div>
        <div id="notifList">
            <?php if (empty($notifications)): ?>
                <div class="no-notif">No notifications</div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="notif-item <?= $n['is_read'] == 0 ? 'notif-unread' : '' ?>"
                        data-id="<?= $n['id'] ?>"
                        data-link="<?= htmlspecialchars($n['link']) ?>"
                        data-date="<?= $n['created_at'] ?>">
                        <?= htmlspecialchars($n['message']) ?><br>
                        <small style="color:#777;"><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    (function() {
        const icon = document.getElementById('notifIcon');
        const dropdown = document.getElementById('notifDropdown');
        const countBadge = document.getElementById('notifCount');
        const notifList = document.getElementById('notifList');
        const markAllBtn = document.getElementById('markAllBtn');

        icon.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdown.classList.toggle('show');
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && e.target !== icon) {
                dropdown.classList.remove('show');
            }
        });

        /* GROUP NOTIFICATIONS BY DATE */
        function groupNotifications() {
            const items = [...notifList.querySelectorAll('.notif-item')];
            if (!items.length) return;

            const today = new Date().toDateString();
            const yesterday = new Date(Date.now() - 86400000).toDateString();

            const groups = {
                Today: [],
                Yesterday: [],
                Older: []
            };

            items.forEach(item => {
                const d = new Date(item.dataset.date).toDateString();
                if (d === today) groups.Today.push(item);
                else if (d === yesterday) groups.Yesterday.push(item);
                else groups.Older.push(item);
            });

            notifList.innerHTML = '';
            for (const key in groups) {
                if (!groups[key].length) continue;
                const header = document.createElement('div');
                header.className = 'notif-group';
                header.innerText = key;
                notifList.appendChild(header);
                groups[key].forEach(n => notifList.appendChild(n));
            }
        }

        /* CLICK NOTIFICATION */
        function attachClickEvents() {
            document.querySelectorAll('.notif-item').forEach(item => {
                item.onclick = async () => {
                    const id = item.dataset.id;
                    const link = item.dataset.link;
                    try {
                        await fetch('../mark_read.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                notification_id: id
                            })
                        });
                        item.classList.remove('notif-unread');
                        if (countBadge) {
                            let c = parseInt(countBadge.innerText);
                            c = Math.max(0, c - 1);
                            if (c === 0) countBadge.remove();
                            else countBadge.innerText = c;
                        }
                    } catch (err) {
                        console.error("Mark read failed", err);
                    }
                    window.location.href = link;
                };
            });
        }

        attachClickEvents();
        groupNotifications();

        /* MARK ALL AS READ */
        markAllBtn?.addEventListener('click', async () => {
            try {
                await fetch('../mark_all_read.php', {
                    method: 'POST'
                });
                document.querySelectorAll('.notif-item').forEach(n => n.classList.remove('notif-unread'));
                countBadge?.remove();
            } catch (e) {
                console.error("Mark all failed", e);
            }
        });

        /* REAL-TIME POLLING */
        setInterval(async () => {
            try {
                const res = await fetch('../fetch_notifications.php');
                const data = await res.json();
                if (!data) return;

                notifList.innerHTML = '';
                data.notifications.forEach(n => {
                    const div = document.createElement('div');
                    div.className = 'notif-item ' + (n.is_read == 0 ? 'notif-unread' : '');
                    div.dataset.id = n.id;
                    div.dataset.link = n.link;
                    div.dataset.date = n.created_at;
                    div.innerHTML = `${n.message}<br><small style="color:#777">${n.created_at}</small>`;
                    notifList.appendChild(div);
                });

                // Update badge
                if (data.unread > 0) {
                    if (countBadge) {
                        countBadge.innerText = data.unread;
                        countBadge.style.display = 'inline';
                    } else {
                        const badge = document.createElement('span');
                        badge.className = 'unread-badge';
                        badge.id = 'notifCount';
                        badge.innerText = data.unread;
                        icon.parentNode.appendChild(badge);
                    }
                } else {
                    countBadge?.remove();
                }

                attachClickEvents();
                groupNotifications();

            } catch (e) {
                console.error("Polling error", e);
            }
        }, 5000);

    })();
</script>