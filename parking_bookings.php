<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$service = new ParkingService();
$db = Database::getInstance();

try {
    if (isset($_POST['add_booking'])) {
        Csrf::requireValid();
        Validator::reset();

        $visitorName = Validator::required($_POST['visitor_name'] ?? '', 'Visitor name');
        $spaceId = Validator::int($_POST['parking_space_id'] ?? '', 'Parking space');
        $startDate = Validator::dateTime($_POST['start_date'] ?? '', 'Start date and time');
        $endDate = Validator::dateTime($_POST['end_date'] ?? '', 'End date and time');

        if (!Validator::hasErrors()) {
            $service->createBooking(Auth::id(), $spaceId, $startDate, $endDate, $visitorName, '', '', '');
            Response::flash('success', 'Parking booking added successfully.');
        } else {
            Response::flash('error', Validator::firstError());
        }

        Response::redirect('parking_bookings.php');
    }

    if (isset($_POST['cancel_booking'])) {
        Csrf::requireValid();
        $bookingId = (int) ($_POST['booking_id'] ?? 0);

        if ($bookingId > 0 && $service->cancelBooking($bookingId)) {
            Response::flash('success', 'Parking booking cancelled successfully.');
        } else {
            Response::flash('error', 'Booking not found.');
        }

        Response::redirect('parking_bookings.php');
    }
} catch (Throwable $e) {
    Response::flash('error', $e->getMessage());
    Response::redirect('parking_bookings.php');
}

$bookings = $db->fetchAll('SELECT id, visitor_name, parking_space_id, start_date, end_date FROM visitor_bookings ORDER BY start_date DESC');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Parking Bookings - Salvia Apartment Management System</title>
    <style>
        :root{--pink:#e9599a;--pink-dark:#c2185b;--pink-deep:#ad1457;--pink-bg:#fdf1f6;--pink-line:#f3c3d8;--pink-soft:#fce4ef;--cream:#f5e5ab;--ink:#3d2430;--muted:#96607a;}
        *{box-sizing:border-box}
        body{margin:0;font-family:Arial,sans-serif;background:var(--pink-bg);color:var(--ink);min-height:100vh;display:flex}
        .sidebar{width:250px;flex:0 0 250px;background:linear-gradient(180deg,var(--pink-dark),var(--pink));color:#fff;position:fixed;top:0;bottom:0;left:0;display:flex;flex-direction:column;padding:22px 0;overflow-y:auto;box-shadow:2px 0 18px rgba(194,24,91,.22)}
        .sidebar .logo{text-align:center;font-size:1.25rem;font-weight:700;padding:0 14px 18px;margin-bottom:10px;border-bottom:1px solid rgba(255,255,255,.25)}
        .sidebar a{color:#fff;text-decoration:none;padding:12px 22px;display:block;font-weight:600;font-size:.92rem;border-left:4px solid transparent;transition:background .2s}
        .sidebar a:hover{background:rgba(255,255,255,.18)}
        .sidebar a.active{background:rgba(255,255,255,.24);border-left-color:#fff}
        .main{margin-left:250px;width:calc(100% - 250px);padding:28px 32px 60px}
        .page-head{margin-bottom:22px}
        .eyebrow{color:var(--pink);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px}
        h1{margin:0 0 6px;color:var(--pink-dark);font-size:30px}
        .sub{color:var(--muted);margin:0}
        .flash{background:var(--pink-soft);color:var(--pink-deep);border-left:4px solid var(--pink);border-radius:9px;padding:12px 15px;margin-bottom:14px;font-weight:600}
        .flash.error{background:#fdecea;color:#b3261e;border-left-color:#b3261e}
        .card{background:#fff;border:1px solid var(--pink-line);border-radius:16px;box-shadow:0 8px 24px rgba(194,24,91,.10);padding:26px;max-width:820px}
        .card h2{margin:0 0 6px;color:var(--pink-dark);font-size:20px}
        .card .hint{color:var(--muted);margin:0 0 20px;font-size:14px}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .form-group{margin-bottom:4px}
        .form-group.full{grid-column:1 / -1}
        label{display:block;font-size:13px;font-weight:700;color:#7a2348;margin-bottom:6px}
        input[type=text],input[type=number],input[type=datetime-local]{width:100%;padding:11px 13px;border:1px solid #e9a9c6;border-radius:10px;font-size:14px;font-family:inherit;background:#fff}
        input:focus{outline:none;border-color:var(--pink);box-shadow:0 0 0 3px rgba(233,89,154,.18)}
        .actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:20px}
        .btn{display:inline-block;background:var(--pink);color:#fff;border:none;border-radius:10px;padding:12px 20px;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none}
        .btn:hover{background:var(--pink-dark)}
        .btn-ghost{background:var(--pink-soft);color:var(--pink-deep);border:1px solid var(--pink-line)}
        .btn-ghost:hover{background:#fbd6e6}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{padding:11px 12px;text-align:left;border-bottom:1px solid var(--pink-line);white-space:nowrap}
        th{background:var(--cream);color:#7a2348;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        tr:hover td{background:#fff5f9}
        .empty-row td{text-align:center;color:var(--muted);padding:18px}
        .btn-sm{padding:8px 13px;font-size:13px;border-radius:8px}
        .card-wide{max-width:100%}
        @media (max-width:900px){.sidebar{position:static;width:auto;flex:0 0 auto;flex-direction:row;flex-wrap:wrap;padding:10px}.sidebar .logo{width:100%;border:none;margin:0;padding:8px}.sidebar a{padding:10px 14px;border-left:none;border-radius:8px}body{display:block}.main{margin-left:0;width:auto;padding:20px 16px 48px}.form-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">AMS Admin</div>
        <?php require __DIR__ . '/app/Views/admin/sidebar.php'; ?>
    </aside>

    <main class="main">
        <?php foreach (Response::consumeFlashes() as $flash): ?>
            <div class="flash <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>">
                <?php echo Response::e($flash['message']); ?>
            </div>
        <?php endforeach; ?>

        <div class="page-head">
            <div class="eyebrow">Administration · Parking</div>
            <h1>Parking Bookings</h1>
            <p class="sub">Create a new visitor parking booking and review all existing bookings.</p>
        </div>

        <section class="card">
            <h2>Add New Parking Booking</h2>
            <p class="hint">Enter the visitor and vehicle window. Overlaps are rejected automatically.</p>

            <form action="parking_bookings.php" method="POST">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="add_booking" value="1">

                <div class="form-grid">
                    <div class="form-group full">
                        <label for="visitor_name">Visitor Name</label>
                        <input type="text" id="visitor_name" name="visitor_name" required>
                    </div>
                    <div class="form-group">
                        <label for="parking_space_id">Parking Space ID</label>
                        <input type="number" id="parking_space_id" name="parking_space_id" required>
                    </div>
                    <div class="form-group">
                        <label for="start_date">Start Date and Time</label>
                        <input type="datetime-local" id="start_date" name="start_date" required>
                    </div>
                    <div class="form-group full">
                        <label for="end_date">End Date and Time</label>
                        <input type="datetime-local" id="end_date" name="end_date" required>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn">Add Parking Booking</button>
                    <a href="all_bookings.php" class="btn btn-ghost">View All Bookings</a>
                </div>
            </form>
        </section>

        <section class="card card-wide" style="margin-top:22px">
            <h2>Current Parking Bookings</h2>
            <p class="hint">Cancel a booking to free its slot for new visitors.</p>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Visitor</th>
                            <th>Space</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($bookings): ?>
                            <?php foreach ($bookings as $row): ?>
                                <tr>
                                    <td><?php echo Response::e($row['id']); ?></td>
                                    <td><?php echo Response::e($row['visitor_name']); ?></td>
                                    <td><?php echo Response::e($row['parking_space_id']); ?></td>
                                    <td><?php echo Response::e($row['start_date']); ?></td>
                                    <td><?php echo Response::e($row['end_date']); ?></td>
                                    <td>
                                        <form method="post" action="parking_bookings.php" onsubmit="return confirm('Cancel this booking?');">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="cancel_booking" value="1">
                                            <input type="hidden" name="booking_id" value="<?php echo Response::e($row['id']); ?>">
                                            <button type="submit" class="btn btn-sm">Cancel Booking</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="6">No parking bookings found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
