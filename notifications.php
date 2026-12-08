<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole(['owner', 'admin', 'staff'], 'login.php');

$service = new NotificationService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $action = $_POST['action'] ?? '';
    $notificationId = (int) ($_POST['notification_id'] ?? 0);

    try {
        if ($action === 'mark_read') {
            $updated = $service->markRead($notificationId, Auth::id());
            Response::flash('success', $updated > 0 ? 'Notification marked as read.' : 'That notification was already read or no longer exists.');
        } elseif ($action === 'mark_all_read') {
            $updated = $service->markAllRead(Auth::id());
            Response::flash('success', $updated > 0 ? 'All notifications marked as read.' : 'You have no unread notifications.');
        } else {
            throw new InvalidArgumentException('Select a valid notification action.');
        }
    } catch (Throwable $e) {
        Response::flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'The notification action could not be completed.');
    }

    Response::redirect('notifications.php');
}

$filter = trim((string) ($_GET['filter'] ?? 'all'));
$filter = $filter === 'unread' ? 'unread' : 'all';
$notifications = $service->forUser(Auth::id(), $filter === 'unread', 100);
$unreadCount = $service->unreadCount(Auth::id());
$flashes = Response::consumeFlashes();

$typeLabels = [
    'maintenance_created' => 'Maintenance',
    'maintenance_status' => 'Maintenance',
    'maintenance_assigned' => 'Maintenance',
    'maintenance_remark' => 'Maintenance',
    'maintenance_completed' => 'Maintenance',
    'facility_booking_created' => 'Facility',
    'facility_booking_approved' => 'Facility',
    'facility_booking_rejected' => 'Facility',
    'facility_booking_cancelled' => 'Facility',
    'notice_published' => 'Notice',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <h1>Notifications</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a class="active" href="notifications.php">Notifications</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash<?php echo $flash['type'] === 'error' ? ' error' : ''; ?>"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <div class="page-head">
            <div>
                <h2 class="page-title">Your notifications</h2>
                <p class="page-subtitle">Only notifications addressed to your account are shown here.</p>
            </div>
            <div class="head-actions">
                <span class="unread-pill"><?php echo (int) $unreadCount; ?> unread</span>
                <?php if ($unreadCount > 0): ?>
                    <form method="post" action="notifications.php" class="inline-action">
                        <?php echo Csrf::field(); ?>
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn-secondary">Mark all as read</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="filter-tabs">
            <a class="<?php echo $filter === 'all' ? 'active' : ''; ?>" href="notifications.php?filter=all">All</a>
            <a class="<?php echo $filter === 'unread' ? 'active' : ''; ?>" href="notifications.php?filter=unread">Unread (<?php echo (int) $unreadCount; ?>)</a>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="empty">
                <p><?php echo $filter === 'unread' ? 'You have no unread notifications.' : 'You do not have any notifications yet.'; ?></p>
            </div>
        <?php else: ?>
            <ol class="notification-list">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $isUnread = (int) $notification['is_read'] === 0;
                    $type = (string) $notification['type'];
                    $typeLabel = $typeLabels[$type] ?? 'Notification';
                    $createdAt = strtotime((string) $notification['created_at']);
                    ?>
                    <li class="notification-item<?php echo $isUnread ? ' unread' : ''; ?>">
                        <span class="notification-dot" aria-hidden="true"></span>
                        <div class="notification-body">
                            <div class="notification-head">
                                <h3><?php echo Response::e($notification['title']); ?></h3>
                                <span class="type-badge"><?php echo Response::e($typeLabel); ?></span>
                                <?php if ($isUnread): ?>
                                    <span class="status-badge unread-badge">Unread</span>
                                <?php else: ?>
                                    <span class="status-badge">Read</span>
                                <?php endif; ?>
                            </div>

                            <p class="notification-message"><?php echo nl2br(Response::e($notification['message'])); ?></p>

                            <div class="notification-meta">
                                <time datetime="<?php echo Response::e($notification['created_at']); ?>">
                                    <?php echo Response::e($createdAt ? date('M d, Y g:i A', $createdAt) : $notification['created_at']); ?>
                                </time>
                            </div>

                            <div class="notification-actions">
                                <?php if (!empty($notification['link'])): ?>
                                    <a class="btn-link" href="<?php echo Response::e($notification['link']); ?>">View related item</a>
                                <?php endif; ?>

                                <?php if ($isUnread): ?>
                                    <form method="post" action="notifications.php" class="inline-action">
                                        <?php echo Csrf::field(); ?>
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="notification_id" value="<?php echo (int) $notification['id']; ?>">
                                        <button type="submit" class="btn-link">Mark as read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </main>
</body>
</html>
