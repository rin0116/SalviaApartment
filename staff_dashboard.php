<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('staff', 'login.php');

$db = Database::getInstance();
$staff = $db->fetchOne('SELECT full_name FROM users WHERE id = ?', 'i', Auth::id());
$staff_name = $staff ? $staff['full_name'] : 'Staff';

$stats = [
    'parking_today' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM visitor_bookings WHERE DATE(start_date) = CURDATE()")['c'] ?? 0),
    'assigned_open' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM maintenance_requests WHERE assigned_staff_id = ? AND status <> 'Completed'", 'i', Auth::id())['c'] ?? 0),
    'pending_maintenance' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM maintenance_requests WHERE status = 'Pending'")['c'] ?? 0),
    'unread' => (new NotificationService())->unreadCount(Auth::id()),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;--bg:#eef4fb;--card:#fff;--text:#1f2937;--muted:#607082;--line:#dbe6f2;}
        *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
        .topbar{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff;box-shadow:0 4px 18px rgba(13,71,161,.18)}
        .topbar-inner{max-width:1050px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .brand{font-size:1.25rem;font-weight:700} .brand small{display:block;font-size:12px;font-weight:400;opacity:.8;margin-top:3px}
        .actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .btn{display:inline-block;border-radius:10px;padding:10px 14px;text-decoration:none;font-weight:700;font-size:14px;border:none;cursor:pointer}
        .btn-light{background:rgba(255,255,255,.15);color:#fff} .btn-light:hover{background:rgba(255,255,255,.28)}
        .btn-primary{background:var(--primary);color:#fff} .btn-primary:hover{background:var(--primary-dark)}
        .btn-secondary{background:#e8f1fb;color:var(--primary)} .btn-secondary:hover{background:#d7e8fb}
        .wrap{max-width:1050px;margin:0 auto;padding:28px 24px 48px}
        .welcome{margin-bottom:22px}
        .eyebrow{color:var(--primary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
        h1{margin:0;color:#123b6d;font-size:30px} .sub{color:var(--muted);margin-top:6px}
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}
        .stat{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .stat .label{color:var(--muted);font-size:13px;font-weight:700} .stat .value{font-size:30px;color:var(--primary-dark);font-weight:700;margin-top:8px}
        .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .card h3{margin:0 0 8px;color:#123b6d;font-size:18px} .card p{margin:0 0 16px;color:var(--muted);line-height:1.55}
        @media (max-width:900px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.grid{grid-template-columns:1fr}}
        @media (max-width:620px){.stats{grid-template-columns:1fr}.topbar-inner,.wrap{padding-left:16px;padding-right:16px}h1{font-size:26px}}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Salvia Apartment<small>Staff Portal</small></div>
            <div class="actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <a class="btn btn-light" href="edit_profile_staff.php">Profile</a>
                <a class="btn btn-light" href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <?php foreach (Response::consumeFlashes() as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <section class="welcome">
            <div class="eyebrow">Staff Dashboard</div>
            <h1>Hello, <?php echo Response::e($staff_name); ?></h1>
            <div class="sub"><?php echo Response::e(date('l, F j, Y')); ?></div>
        </section>

        <section class="stats" aria-label="Work summary">
            <div class="stat"><div class="label">Parking Visits Today</div><div class="value"><?php echo $stats['parking_today']; ?></div></div>
            <div class="stat"><div class="label">Assigned Open Requests</div><div class="value"><?php echo $stats['assigned_open']; ?></div></div>
            <div class="stat"><div class="label">Pending Maintenance</div><div class="value"><?php echo $stats['pending_maintenance']; ?></div></div>
            <div class="stat"><div class="label">Unread Notifications</div><div class="value"><?php echo $stats['unread']; ?></div></div>
        </section>

        <section class="grid">
            <div class="card">
                <h3>View Parking Bookings</h3>
                <p>Monitor visitor parking bookings and verify active allocations.</p>
                <a class="btn btn-primary" href="parking_staff.php">Open Parking</a>
            </div>
            <div class="card">
                <h3>View Maintenance Reports</h3>
                <p>Review maintenance reports submitted by residents and update their status.</p>
                <a class="btn btn-primary" href="maintenance_staff.php">Open Maintenance</a>
            </div>
        </section>
    </main>
</body>
</html>
