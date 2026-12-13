<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::redirect('select_datetime.php');
}
Csrf::requireValid();

$db = Database::getInstance();
$service = new ParkingService();

Validator::reset();
$startInput = Validator::dateTime($_POST['start_date'] ?? '', 'Start date and time');
$endInput = Validator::dateTime($_POST['end_date'] ?? '', 'End date and time');

if (Validator::hasErrors()) {
    echo Response::e(Validator::firstError());
    exit;
}

try {
    $start_date = $service->normalizeDateTime($startInput);
    $end_date = $service->normalizeDateTime($endInput);
} catch (InvalidArgumentException $e) {
    echo Response::e($e->getMessage());
    exit;
}

if (strtotime($end_date) <= strtotime($start_date)) {
    echo 'End date and time must be after start date and time.';
    exit;
}

$spaces = $db->fetchAll('SELECT parking_space_id, floor FROM parking_spaces ORDER BY floor, parking_space_id');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Parking Spaces - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;--bg:#eef4fb;--card:#fff;--text:#1f2937;--muted:#607082;--line:#dbe6f2;}
        *{box-sizing:border-box} body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
        .topbar{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff;box-shadow:0 4px 18px rgba(13,71,161,.18)}
        .topbar-inner{max-width:900px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .brand{font-size:1.25rem;font-weight:700} .brand small{display:block;font-size:12px;font-weight:400;opacity:.8;margin-top:3px}
        .actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .btn{display:inline-block;border-radius:10px;padding:10px 14px;text-decoration:none;font-weight:700;font-size:14px;border:none;cursor:pointer}
        .btn-light{background:rgba(255,255,255,.15);color:#fff} .btn-light:hover{background:rgba(255,255,255,.28)}
        .wrap{max-width:900px;margin:0 auto;padding:28px 24px 48px}
        .eyebrow{color:var(--primary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
        h1{margin:0 0 4px;color:#123b6d;font-size:28px} .sub{color:var(--muted);margin:0 0 20px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .range{display:flex;gap:18px;flex-wrap:wrap;margin-bottom:18px;font-size:14px;color:#33475b}
        .range strong{color:#123b6d}
        .floor-title{margin:20px 0 10px;color:#123b6d;font-size:16px}
        .floor-group{display:flex;flex-wrap:wrap;gap:12px}
        .parking-space{width:96px;height:96px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700;cursor:pointer;border:2px solid transparent;transition:transform .15s,box-shadow .15s}
        .parking-space.available{background:#e3f6e8;color:#1b6e37;border-color:#8fd6a6}
        .parking-space.available:hover{transform:translateY(-3px);box-shadow:0 8px 18px rgba(27,110,55,.2)}
        .parking-space.booked{background:#fdecea;color:#b3261e;border-color:#f3b8b3;cursor:not-allowed}
        .legend{display:flex;gap:16px;flex-wrap:wrap;margin-top:18px;font-size:13px;color:var(--muted)}
        .legend span{display:inline-flex;align-items:center;gap:7px}
        .dot{width:12px;height:12px;border-radius:4px;display:inline-block}
        .dot.available{background:#8fd6a6}.dot.booked{background:#f3b8b3}
        @media (max-width:700px){.topbar-inner,.wrap{padding-left:16px;padding-right:16px}h1{font-size:24px}.parking-space{width:74px;height:74px}}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Salvia Apartment<small>Visitor Parking</small></div>
            <div class="actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <a class="btn btn-light" href="select_datetime.php">New Search</a>
                <a class="btn btn-light" href="owner_dashboard.php">Dashboard</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <div class="eyebrow">Parking Availability</div>
        <h1>Available Parking Spaces</h1>
        <p class="sub">Select a green space to continue with your visitor booking.</p>

        <section class="card">
            <div class="range">
                <div><strong>Start:</strong> <?php echo Response::e($start_date); ?></div>
                <div><strong>End:</strong> <?php echo Response::e($end_date); ?></div>
            </div>

            <?php
            $currentFloor = null;

            foreach ($spaces as $space) {
                $parking_space_id = $space['parking_space_id'];
                $floor = $space['floor'];
                $available = $service->isAvailable($parking_space_id, $start_date, $end_date);
                $class = $available ? 'available' : 'booked';

                if ($currentFloor !== $floor) {
                    if ($currentFloor !== null) {
                        echo '</div>';
                    }
                    $currentFloor = $floor;
                    echo '<h3 class="floor-title">Floor ' . Response::e($floor) . '</h3>';
                    echo '<div class="floor-group">';
                }

                echo '<div class="parking-space ' . $class . '" data-parking-id="' . Response::e($parking_space_id) . '" data-start-date="' . Response::e($start_date) . '" data-end-date="' . Response::e($end_date) . '">' . Response::e($parking_space_id) . '</div>';
            }

            if ($currentFloor !== null) {
                echo '</div>';
            }
            ?>

            <div class="legend">
                <span><i class="dot available"></i> Available</span>
                <span><i class="dot booked"></i> Booked</span>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const parkingSpaces = document.querySelectorAll('.parking-space');

            parkingSpaces.forEach(space => {
                space.addEventListener('click', function() {
                    if (this.classList.contains('available')) {
                        const parkingSpaceId = this.getAttribute('data-parking-id');
                        const startDate = this.getAttribute('data-start-date');
                        const endDate = this.getAttribute('data-end-date');
                        window.location.href = 'booking_form.php?parking_space_id=' + encodeURIComponent(parkingSpaceId) + '&start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate);
                    } else {
                        alert('This parking space is already booked. Please select another.');
                    }
                });
            });
        });
    </script>
</body>
</html>
