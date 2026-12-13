<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$current_datetime = date('Y-m-d\TH:i');

$bookings = $db->fetchAll(
    'SELECT id, visitor_name, car_plate, car_model, car_color, booking_date, start_date, end_date FROM visitor_bookings WHERE user_id = ? ORDER BY booking_date DESC',
    'i',
    Auth::id()
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Date and Time - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;--bg:#eef4fb;--card:#fff;--text:#1f2937;--muted:#607082;--line:#dbe6f2;}
        *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
        .topbar{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff;box-shadow:0 4px 18px rgba(13,71,161,.18)}
        .topbar-inner{max-width:1000px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .brand{font-size:1.25rem;font-weight:700} .brand small{display:block;font-size:12px;font-weight:400;opacity:.8;margin-top:3px}
        .actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .btn{display:inline-block;border-radius:10px;padding:10px 14px;text-decoration:none;font-weight:700;font-size:14px;border:none;cursor:pointer}
        .btn-light{background:rgba(255,255,255,.15);color:#fff} .btn-light:hover{background:rgba(255,255,255,.28)}
        .btn-primary{background:var(--primary);color:#fff} .btn-primary:hover{background:var(--primary-dark)}
        .wrap{max-width:1000px;margin:0 auto;padding:28px 24px 48px}
        .eyebrow{color:var(--primary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
        h1{margin:0 0 4px;color:#123b6d;font-size:28px} .sub{color:var(--muted);margin:0 0 20px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06);margin-bottom:18px}
        .card h2{margin:0 0 14px;color:#123b6d;font-size:19px}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        label{display:block;font-weight:700;font-size:13px;color:#33475b;margin-bottom:6px}
        input[type="datetime-local"]{width:100%;padding:11px 12px;border:1px solid #c9d9ea;border-radius:9px;font-size:14px;font-family:inherit}
        input[type="datetime-local"]:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(21,101,192,.15)}
        .form-actions{display:flex;align-items:center;gap:12px;margin-top:18px;flex-wrap:wrap}
        .btn-submit{background:var(--primary);color:#fff;padding:11px 20px;border:none;border-radius:10px;font-weight:700;font-size:14px;cursor:pointer}
        .btn-submit:hover{background:var(--primary-dark)}
        .link{color:var(--primary);font-weight:700;text-decoration:none} .link:hover{text-decoration:underline}
        .flash{background:#e3f6e8;color:#1b6e37;border-left:4px solid #1b6e37;border-radius:8px;padding:11px 15px;margin-bottom:14px}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{padding:10px 12px;text-align:left;border-bottom:1px solid var(--line);white-space:nowrap}
        th{background:#f2f7fd;color:#123b6d;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        tr:hover td{background:#f8fbff}
        .empty{background:#f8fbff;border:1px dashed #c9d9ea;border-radius:10px;padding:14px;color:var(--muted)}
        @media (max-width:700px){.form-grid{grid-template-columns:1fr}.topbar-inner,.wrap{padding-left:16px;padding-right:16px}h1{font-size:24px}}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Salvia Apartment<small>Visitor Parking</small></div>
            <div class="actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <a class="btn btn-light" href="owner_dashboard.php">Dashboard</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <?php foreach (Response::consumeFlashes() as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <div class="eyebrow">Parking</div>
        <h1>Select Date and Time</h1>
        <p class="sub">Choose a visitor parking window, then pick an available space.</p>

        <section class="card">
            <form action="check_availability.php" method="POST">
                <?php echo Csrf::field(); ?>
                <div class="form-grid">
                    <div>
                        <label for="start_date">Start Date and Time</label>
                        <input type="datetime-local" id="start_date" name="start_date" min="<?php echo Response::e($current_datetime); ?>" required>
                    </div>
                    <div>
                        <label for="end_date">End Date and Time</label>
                        <input type="datetime-local" id="end_date" name="end_date" min="<?php echo Response::e($current_datetime); ?>" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Check Availability</button>
                    <a class="link" href="owner_dashboard.php">Back to Dashboard</a>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Booking History</h2>
            <?php if ($bookings): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Visitor Name</th>
                                <th>Car Plate</th>
                                <th>Car Model</th>
                                <th>Car Color</th>
                                <th>Booking Date</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $row): ?>
                                <tr>
                                    <td><?php echo Response::e($row['id']); ?></td>
                                    <td><?php echo Response::e($row['visitor_name']); ?></td>
                                    <td><?php echo Response::e($row['car_plate']); ?></td>
                                    <td><?php echo Response::e($row['car_model']); ?></td>
                                    <td><?php echo Response::e($row['car_color']); ?></td>
                                    <td><?php echo Response::e($row['booking_date']); ?></td>
                                    <td><?php echo Response::e($row['start_date']); ?></td>
                                    <td><?php echo Response::e($row['end_date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">No bookings found.</div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
