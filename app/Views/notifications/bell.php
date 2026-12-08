<?php
$notificationServiceForBell = new NotificationService();
$notificationUnreadCount = $notificationServiceForBell->unreadCount(Auth::id());
$notificationCountLabel = $notificationUnreadCount > 99 ? '99+' : (string) $notificationUnreadCount;
?>
<a class="notification-bell" href="notifications.php" aria-label="Notifications, <?php echo (int) $notificationUnreadCount; ?> unread">
    <svg class="notification-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22zm7-6V11a7 7 0 1 0-14 0v5l-2 2v1h18v-1l-2-2z"></path>
    </svg>
    <span class="notification-label">Notifications</span>
    <?php if ($notificationUnreadCount > 0): ?>
        <span class="notification-count"><?php echo Response::e($notificationCountLabel); ?></span>
    <?php endif; ?>
</a>
