<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$admin = $db->fetchOne('SELECT full_name FROM users WHERE id = ?', 'i', Auth::id());
$admin_name = $admin ? $admin['full_name'] : 'Administrator';
$current_date = date('l, F j, Y');
$stats = [
    'owners' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE user_type='owner'")['c'] ?? 0),
    'pending_maintenance' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM maintenance_requests WHERE status <> 'Completed'")['c'] ?? 0),
    'pending_bookings' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM facility_bookings WHERE status='Pending'")['c'] ?? 0),
    'unread' => (new NotificationService())->unreadCount(Auth::id()),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
    <link rel="stylesheet" href="css/admin-pink.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;--bg:#eef4fb;--card:#fff;--text:#1f2937;--muted:#607082;--line:#dbe6f2;}
        *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex}
        .sidebar{width:260px;background:linear-gradient(180deg,var(--primary-dark),var(--primary));color:#fff;padding:24px 0;position:fixed;min-height:100vh;box-shadow:2px 0 14px rgba(13,71,161,.15)}
        .logo{padding:0 22px 18px;font-size:1.35rem;font-weight:700;border-bottom:1px solid rgba(255,255,255,.18);margin-bottom:14px}
        .sidebar a.nav-link{display:block;color:#fff;text-decoration:none;padding:12px 22px;font-weight:600}
        .sidebar a.nav-link:hover,.sidebar a.nav-link.active{background:rgba(255,255,255,.14)}
        main{margin-left:260px;width:calc(100% - 260px);padding:28px}
        .top{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:22px}
        .eyebrow{color:var(--primary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
        h1{margin:0;color:#123b6d;font-size:30px} .date{color:var(--muted);margin-top:6px}
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}
        .stat{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .stat .label{color:var(--muted);font-size:13px;font-weight:700} .stat .value{font-size:30px;color:var(--primary-dark);font-weight:700;margin-top:8px}
        .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .card h3{margin:0 0 8px;color:#123b6d;font-size:18px} .card p{margin:0 0 16px;color:var(--muted);line-height:1.55}
        .btn{display:inline-block;background:var(--primary);color:#fff;text-decoration:none;padding:10px 14px;border-radius:10px;font-weight:700;font-size:14px}
        .btn:hover{background:var(--primary-dark)}
        @media (max-width:1000px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.grid{grid-template-columns:1fr}}
        @media (max-width:760px){body{display:block}.sidebar{position:static;width:auto;min-height:auto}main{margin-left:0;width:auto;padding:18px}.stats{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">Salvia Admin</div>
        <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
        <?php require __DIR__ . '/app/Views/admin/sidebar.php'; ?>
    </aside>
    <main>
        <div class="top">
            <div>
                <div class="eyebrow">Administration</div>
                <h1>Hello, <?php echo Response::e($admin_name); ?></h1>
                <div class="date"><?php echo Response::e($current_date); ?></div>
            </div>
        </div>

        <section class="stats" aria-label="Dashboard statistics">
            <div class="stat"><div class="label">Owners</div><div class="value"><?php echo $stats['owners']; ?></div></div>
            <div class="stat"><div class="label">Open Maintenance</div><div class="value"><?php echo $stats['pending_maintenance']; ?></div></div>
            <div class="stat"><div class="label">Pending Reservations</div><div class="value"><?php echo $stats['pending_bookings']; ?></div></div>
            <div class="stat"><div class="label">Unread Notifications</div><div class="value"><?php echo $stats['unread']; ?></div></div>
        </section>

        <section class="grid">
            <div class="card"><h3>Parking Bookings</h3><p>Monitor visitor parking allocations and manage booking records.</p><a class="btn" href="parking_bookings.php">Open Parking</a></div>
            <div class="card"><h3>Maintenance Reports</h3><p>Review requests, assign staff, and track progress updates.</p><a class="btn" href="maintenance_reports.php">Open Maintenance</a></div>
            <div class="card"><h3>Facility Reservations</h3><p>Configure facilities and approve or reject owner reservation requests.</p><a class="btn" href="facility_reservations.php">Open Reservations</a></div>
            <div class="card"><h3>Owner Payments</h3><p>Track monthly payments, confirm receipts, and follow up on dues.</p><a class="btn" href="owner_payments.php">Open Payments</a></div>
            <div class="card"><h3>Owners & Staff</h3><p>Maintain account records and keep resident/staff information up to date.</p><a class="btn" href="owner_management.php">Manage Owners</a></div>
            <div class="card"><h3>Notices</h3><p>Publish community notices that notify owners and staff.</p><a class="btn" href="update_notices.php">Manage Notices</a></div>
        </section>
    </main>
</body>
</html>
