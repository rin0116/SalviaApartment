<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$owner = $db->fetchOne('SELECT full_name, house_unit FROM users WHERE id = ?', 'i', Auth::id());
$owner_name = $owner['full_name'] ?? '';
$house_unit = $owner['house_unit'] ?? '';
$news_notices = $db->fetchAll('SELECT title, content, created_at FROM news_notices ORDER BY created_at DESC LIMIT 3');
$notifications = new NotificationService();
$unread = $notifications->unreadCount(Auth::id());
$openRequests = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM maintenance_requests WHERE user_id = ? AND status <> 'Completed'", 'i', Auth::id())['c'] ?? 0);
$upcomingBookings = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM facility_bookings WHERE user_id = ? AND status IN ('Pending','Approved') AND booking_date >= CURDATE()", 'i', Auth::id())['c'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;--bg:#eef4fb;--card:#fff;--text:#1f2937;--muted:#607082;--line:#dbe6f2;}
        *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
        .topbar{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff;box-shadow:0 4px 18px rgba(13,71,161,.18)}
        .topbar-inner{max-width:1200px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .brand{font-size:1.25rem;font-weight:700} .brand small{display:block;font-size:12px;font-weight:400;opacity:.8;margin-top:3px}
        .actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .btn{display:inline-block;border-radius:10px;padding:10px 14px;text-decoration:none;font-weight:700;font-size:14px;border:none;cursor:pointer}
        .btn-light{background:rgba(255,255,255,.15);color:#fff} .btn-light:hover{background:rgba(255,255,255,.28)}
        .btn-primary{background:var(--primary);color:#fff} .btn-primary:hover{background:var(--primary-dark)}
        .btn-secondary{background:#e8f1fb;color:var(--primary)} .btn-secondary:hover{background:#d7e8fb}
        .wrap{max-width:1200px;margin:0 auto;padding:28px 24px 48px}
        .welcome{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;flex-wrap:wrap;margin-bottom:22px}
        .eyebrow{color:var(--primary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
        h1{margin:0;color:#123b6d;font-size:30px} .sub{color:var(--muted);margin-top:6px}
        .stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:22px}
        .stat{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .stat .label{color:var(--muted);font-size:13px;font-weight:700} .stat .value{font-size:30px;color:var(--primary-dark);font-weight:700;margin-top:8px}
        .layout{display:grid;grid-template-columns:1.35fr .65fr;gap:18px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06);margin-bottom:18px}
        .card h2,.card h3{margin:0 0 12px;color:#123b6d} .card h2{font-size:20px}
        .quick-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .quick{background:#f8fbff;border:1px solid var(--line);border-radius:12px;padding:16px}
        .quick h3{margin:0 0 6px;font-size:16px} .quick p{margin:0 0 12px;color:var(--muted);font-size:14px;line-height:1.5}
        .news{border-left:4px solid var(--primary);background:#f8fbff;border-radius:10px;padding:13px 14px;margin-bottom:10px}
        .news h4{margin:0 0 6px;color:#123b6d} .news p{margin:0;color:#33475b;line-height:1.5;font-size:14px} .news .meta{margin-top:7px;color:var(--muted);font-size:12px}
        .empty{background:#f8fbff;border:1px dashed #c9d9ea;border-radius:10px;padding:14px;color:var(--muted)}
        @media (max-width:900px){.layout{grid-template-columns:1fr}.stats{grid-template-columns:1fr 1fr}}
        @media (max-width:620px){.stats,.quick-grid{grid-template-columns:1fr}.topbar-inner,.wrap{padding-left:16px;padding-right:16px}h1{font-size:26px}}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Salvia Apartment<small>Owner Portal</small></div>
            <div class="actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <a class="btn btn-light" href="edit_profile.php">Profile</a>
                <a class="btn btn-light" href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <?php foreach (Response::consumeFlashes() as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <section class="welcome">
            <div>
                <div class="eyebrow">Owner Dashboard</div>
                <h1>Welcome, <?php echo Response::e($owner_name); ?></h1>
                <div class="sub">House Unit: <?php echo Response::e($house_unit); ?> · <?php echo Response::e(date('l, F j, Y')); ?></div>
            </div>
        </section>

        <section class="stats" aria-label="Account summary">
            <div class="stat"><div class="label">Unread Notifications</div><div class="value"><?php echo (int) $unread; ?></div></div>
            <div class="stat"><div class="label">Open Maintenance</div><div class="value"><?php echo $openRequests; ?></div></div>
            <div class="stat"><div class="label">Upcoming Facility Bookings</div><div class="value"><?php echo $upcomingBookings; ?></div></div>
        </section>

        <div class="layout">
            <div>
                <section class="card">
                    <h2>Quick Actions</h2>
                    <div class="quick-grid">
                        <div class="quick"><h3>Visitor Parking</h3><p>Reserve a parking space for your visitors.</p><a class="btn btn-primary" href="select_datetime.php">Book Parking</a></div>
                        <div class="quick"><h3>Maintenance</h3><p>Submit a request or follow its progress timeline.</p><a class="btn btn-secondary" href="maintenance_request.php">New Request</a></div>
                        <div class="quick"><h3>Facilities</h3><p>Browse shared facilities and reserve a time slot.</p><a class="btn btn-secondary" href="facilities.php">Browse Facilities</a></div>
                        <div class="quick"><h3>My Reservations</h3><p>Review or cancel eligible facility reservations.</p><a class="btn btn-secondary" href="my_facility_bookings.php">View Reservations</a></div>
                    </div>
                </section>

                <section class="card">
                    <h2>Recent Notices</h2>
                    <?php if (empty($news_notices)): ?>
                        <div class="empty">No news or notices available.</div>
                    <?php else: ?>
                        <?php foreach ($news_notices as $item): ?>
                            <article class="news">
                                <h4><?php echo Response::e($item['title']); ?></h4>
                                <p><?php echo nl2br(Response::e($item['content'])); ?></p>
                                <div class="meta">Posted <?php echo Response::e(date('M d, Y', strtotime($item['created_at']))); ?></div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </div>

            <aside>
                <section class="card">
                    <h2>Account</h2>
                    <p class="sub">Manage your profile, payments, and maintenance history.</p>
                    <div style="display:grid;gap:10px;margin-top:14px;">
                        <a class="btn btn-secondary" href="maintenance_tracking.php">Maintenance Tracking</a>
                        <a class="btn btn-secondary" href="payment_history.php">Payment History</a>
                        <a class="btn btn-secondary" href="notifications.php">Notifications <?php echo $unread > 0 ? '(' . (int) $unread . ')' : ''; ?></a>
                    </div>
                </section>
            </aside>
        </div>
    </main>
</body>
</html>
