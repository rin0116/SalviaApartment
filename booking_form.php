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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Form - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background-color: #f0f0f0;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #1565c0; /* Updated theme color */
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input[type=text], input[type=number] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        textarea {
            width: 100%;
            height: 100px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        button[type=submit] {
            background-color: #1565c0;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button[type=submit]:hover {
            background-color: #0d47a1;
        }

        .error-message {
            color: #ff3333;
            font-size: 14px;
            margin-top: 5px;
        }

        .success-message {
            color: #33cc33;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Booking Form</h2>

        <?php if ($error !== ''): ?>
            <p class="error-message"><?php echo Response::e($error); ?></p>
        <?php endif; ?>

        <p>Selected Parking Space ID: <?php echo Response::e($parking_space_id); ?></p>
        <p>Floor: <?php echo Response::e($floor); ?></p>
        <p>Start Date and Time: <?php echo Response::e($start_date); ?></p>
        <p>End Date and Time: <?php echo Response::e($end_date); ?></p>

        <form id="bookingForm" action="<?php echo Response::e('booking_form.php?parking_space_id=' . urlencode($parking_space_id) . '&start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date)); ?>" method="POST">
            <?php echo Csrf::field(); ?>

            <label for="visitor_name">Visitor Name:</label>
            <input type="text" id="visitor_name" name="visitor_name" required>

            <label for="car_plate">Car Plate:</label>
            <input type="text" id="car_plate" name="car_plate" required>

            <label for="car_model">Car Model (optional):</label>
            <input type="text" id="car_model" name="car_model">

            <label for="car_color">Car Color (optional):</label>
            <input type="text" id="car_color" name="car_color">

            <button type="submit">Confirm Booking</button>
        </form>
    </div>
</body>
</html>
