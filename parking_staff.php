<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('staff', 'login.php');

$db = Database::getInstance();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
}

Validator::reset();
$dateFilter = Validator::date($_POST['filter_date'] ?? date('Y-m-d'), 'Filter date');

if (Validator::hasErrors()) {
    $dateFilter = date('Y-m-d');
}

$bookings = $db->fetchAll(
    'SELECT vb.id, vb.parking_space_id, vb.start_date, vb.end_date, vb.visitor_name, u.full_name AS owner_full_name, vb.car_plate, vb.car_model
     FROM visitor_bookings vb
     LEFT JOIN users u ON vb.user_id = u.id
     WHERE DATE(vb.start_date) <= ? AND DATE(vb.end_date) >= ?
     ORDER BY vb.start_date DESC',
    'ss',
    $dateFilter,
    $dateFilter
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Parking Bookings - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;--bg:#eef4fb;--card:#fff;--text:#1f2937;--muted:#607082;--line:#dbe6f2;}
        *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
        .topbar{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff;box-shadow:0 4px 18px rgba(13,71,161,.18)}
        .topbar-inner{max-width:1150px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .brand{font-size:1.25rem;font-weight:700} .brand small{display:block;font-size:12px;font-weight:400;opacity:.8;margin-top:3px}
        .actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .btn{display:inline-block;border-radius:10px;padding:10px 14px;text-decoration:none;font-weight:700;font-size:14px;border:none;cursor:pointer}
        .btn-light{background:rgba(255,255,255,.15);color:#fff} .btn-light:hover{background:rgba(255,255,255,.28)}
        .btn-primary{background:var(--primary);color:#fff} .btn-primary:hover{background:var(--primary-dark)}
        .wrap{max-width:1150px;margin:0 auto;padding:28px 24px 48px}
        .eyebrow{color:var(--primary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
        h1{margin:0 0 4px;color:#123b6d;font-size:28px} .sub{color:var(--muted);margin:0 0 20px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .toolbar{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:18px}
        .toolbar label{display:block;font-weight:700;font-size:13px;color:#33475b;margin-bottom:6px}
        input[type="date"]{padding:10px 12px;border:1px solid #c9d9ea;border-radius:9px;font-size:14px;font-family:inherit}
        input[type="date"]:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(21,101,192,.15)}
        .btn-submit{background:var(--primary);color:#fff;padding:10px 18px;border:none;border-radius:9px;font-weight:700;font-size:14px;cursor:pointer}
        .btn-submit:hover{background:var(--primary-dark)}
        .table-wrap{overflow-x:auto;margin-top:15px}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{padding:11px 12px;text-align:left;border-bottom:1px solid var(--line);white-space:nowrap}
        th{background:#f2f7fd;color:#123b6d;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        tr:hover td{background:#f8fbff}
        .section-title{margin:0 0 6px;color:#123b6d;font-size:16px}
        .empty{background:#f8fbff;border:1px dashed #c9d9ea;border-radius:10px;padding:16px;color:var(--muted);margin-top:15px}
        .print-button{margin-top:18px}
        .print-button button{background:#e8f1fb;color:var(--primary);border:none;padding:10px 16px;border-radius:9px;font-weight:700;cursor:pointer}
        .print-button button:hover{background:#d7e8fb}
        @media print{body *{visibility:hidden}.printable-table,.printable-table *{visibility:visible}.printable-table{position:absolute;left:0;top:0}.topbar,.toolbar,.print-button,.no-print{display:none}}
        @media (max-width:700px){.topbar-inner,.wrap{padding-left:16px;padding-right:16px}h1{font-size:24px}}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Salvia Apartment<small>Staff Portal</small></div>
            <div class="actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <a class="btn btn-light" href="staff_dashboard.php">Dashboard</a>
                <a class="btn btn-light" href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <div class="eyebrow">Staff · Parking</div>
        <h1>All Parking Bookings</h1>
        <p class="sub">Filter visitor parking records by date and print the daily schedule.</p>

        <section class="card">
            <div class="toolbar no-print">
                <form method="post" style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;">
                    <?php echo Csrf::field(); ?>
                    <div>
                        <label for="filter_date">Filter by Date</label>
                        <input type="date" id="filter_date" name="filter_date" value="<?php echo Response::e($dateFilter); ?>">
                    </div>
                    <button type="submit" class="btn-submit">Filter</button>
                </form>
            </div>

            <?php if ($bookings): ?>
                <div class="printable-table">
                    <h2 class="section-title">Parking Bookings for <?php echo Response::e($dateFilter); ?></h2>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Parking Space Lot</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Visitor Name</th>
                                    <th>Owner Name</th>
                                    <th>Car Plate</th>
                                    <th>Car Model</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $row): ?>
                                    <tr>
                                        <td><?php echo Response::e($row['id']); ?></td>
                                        <td><?php echo Response::e($row['parking_space_id']); ?></td>
                                        <td><?php echo Response::e($row['start_date']); ?></td>
                                        <td><?php echo Response::e($row['end_date']); ?></td>
                                        <td><?php echo Response::e($row['visitor_name']); ?></td>
                                        <td><?php echo Response::e($row['owner_full_name'] ?? '-'); ?></td>
                                        <td><?php echo Response::e($row['car_plate']); ?></td>
                                        <td><?php echo Response::e($row['car_model']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty">No parking bookings found for <?php echo Response::e($dateFilter); ?>.</div>
            <?php endif; ?>

            <div class="print-button no-print">
                <button onclick="window.print()">Print Table</button>
            </div>
        </section>
    </main>
</body>
</html>
