<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$service = new ParkingService();
$error = '';

$parking_space_id = isset($_GET['parking_space_id']) ? (int) $_GET['parking_space_id'] : 0;
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

if ($parking_space_id <= 0 || $start_date === '' || $end_date === '') {
    echo 'Parking space and date range are required.';
    exit;
}

try {
    $start_date = $service->normalizeDateTime($start_date);
    $end_date = $service->normalizeDateTime($end_date);
} catch (InvalidArgumentException $e) {
    echo Response::e($e->getMessage());
    exit;
}

$space = $db->fetchOne('SELECT floor FROM parking_spaces WHERE parking_space_id = ?', 'i', $parking_space_id);

if (!$space) {
    echo 'Parking space not found.';
    exit;
}

$floor = $space['floor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $visitor_name = Validator::required($_POST['visitor_name'] ?? '', 'Visitor name');
    $car_plate = Validator::required($_POST['car_plate'] ?? '', 'Car plate');
    $car_model = trim($_POST['car_model'] ?? '');
    $car_color = trim($_POST['car_color'] ?? '');

    if (!Validator::hasErrors()) {
        try {
            $service->createBooking(
                Auth::id(),
                $parking_space_id,
                $start_date,
                $end_date,
                $visitor_name,
                $car_plate,
                $car_model,
                $car_color
            );

            Response::flash('success', 'Parking booking confirmed successfully.');
            Response::redirect('owner_dashboard.php');
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = Validator::firstError();
    }
}

$formAction = 'booking_form.php?parking_space_id=' . urlencode($parking_space_id) . '&start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Form - Salvia Apartment Management System</title>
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
        .layout{display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start}
        .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(13,71,161,.06)}
        .card h2{margin:0 0 14px;color:#123b6d;font-size:18px}
        .summary{display:grid;gap:10px}
        .summary-row{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px dashed var(--line);font-size:14px}
        .summary-row:last-child{border-bottom:none}
        .summary-row span{color:var(--muted)} .summary-row strong{color:#123b6d;text-align:right}
        .badge{display:inline-flex;align-items:center;gap:6px;background:#e3f6e8;color:#1b6e37;border-radius:999px;padding:5px 11px;font-size:12px;font-weight:700;margin-bottom:12px}
        .error{background:#fdecea;color:#b3261e;border-left:4px solid #b3261e;border-radius:8px;padding:10px 13px;margin:0 0 16px;font-size:14px}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .form-group{margin-bottom:14px} .form-group.full{grid-column:1 / -1}
        label{display:block;font-size:13px;font-weight:700;color:#33475b;margin-bottom:6px}
        input[type=text]{width:100%;padding:11px 13px;border:1px solid #c9d9ea;border-radius:10px;font-size:14px;font-family:inherit}
        input[type=text]:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(21,101,192,.15)}
        .optional{color:var(--muted);font-weight:400;font-size:12px}
        .form-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:8px}
        .btn-submit{background:var(--primary);color:#fff;padding:12px 22px;border:none;border-radius:10px;font-weight:700;font-size:15px;cursor:pointer}
        .btn-submit:hover{background:var(--primary-dark)}
        .link{color:var(--primary);font-weight:700;text-decoration:none} .link:hover{text-decoration:underline}
        @media (max-width:820px){.layout{grid-template-columns:1fr}}
        @media (max-width:560px){.form-grid{grid-template-columns:1fr}.topbar-inner,.wrap{padding-left:16px;padding-right:16px}h1{font-size:24px}}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">Salvia Apartment<small>Visitor Parking</small></div>
            <div class="actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <a class="btn btn-light" href="select_datetime.php">Change Slot</a>
                <a class="btn btn-light" href="owner_dashboard.php">Dashboard</a>
            </div>
        </div>
    </header>

    <main class="wrap">
        <div class="eyebrow">Parking · Step 2 of 2</div>
        <h1>Booking Form</h1>
        <p class="sub">Enter your visitor and vehicle details to confirm the reservation.</p>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo Response::e($error); ?></div>
        <?php endif; ?>

        <div class="layout">
            <section class="card">
                <h2>Reservation Summary</h2>
                <div class="badge">Parking space available</div>
                <div class="summary">
                    <div class="summary-row"><span>Parking Space ID</span><strong><?php echo Response::e($parking_space_id); ?></strong></div>
                    <div class="summary-row"><span>Floor</span><strong><?php echo Response::e($floor); ?></strong></div>
                    <div class="summary-row"><span>Start</span><strong><?php echo Response::e($start_date); ?></strong></div>
                    <div class="summary-row"><span>End</span><strong><?php echo Response::e($end_date); ?></strong></div>
                </div>
            </section>

            <section class="card">
                <h2>Visitor Details</h2>
                <form id="bookingForm" action="<?php echo Response::e($formAction); ?>" method="POST">
                    <?php echo Csrf::field(); ?>

                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="visitor_name">Visitor Name</label>
                            <input type="text" id="visitor_name" name="visitor_name" required>
                        </div>
                        <div class="form-group">
                            <label for="car_plate">Car Plate</label>
                            <input type="text" id="car_plate" name="car_plate" required>
                        </div>
                        <div class="form-group">
                            <label for="car_model">Car Model <span class="optional">(optional)</span></label>
                            <input type="text" id="car_model" name="car_model">
                        </div>
                        <div class="form-group full">
                            <label for="car_color">Car Color <span class="optional">(optional)</span></label>
                            <input type="text" id="car_color" name="car_color">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-submit">Confirm Booking</button>
                        <a class="link" href="select_datetime.php">Back</a>
                    </div>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
