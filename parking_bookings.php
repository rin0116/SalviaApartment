<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$service = new ParkingService();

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Parking Bookings - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/parkingadmin.css">
    <style>
    body {
            font-family: Arial, sans-serif;
            background: url('img/apartment2.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            display: flex;
            height: 100vh;
            color: #e9599a;
            backdrop-filter: blur(4px);

        }
        

        .sidebar {
            width: 250px;
            background-color: #e9599a;
            color: #fff;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100%;
            padding-top: 20px;
        }

        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            transition: background-color 0.3s;
        }

        .sidebar a:hover {
            background-color: #f5e5ab;
        }

        .sidebar .logo {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.5em;
            font-weight: bold;
        }

        main {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
            background-color: #ebe0ba00;

        }

        header {
            background-color: #0d47a1;
            color: #fff;
            padding: 10px 0;
            text-align: center;
            margin-bottom: 20px;
        }

        header h1 {
            margin: 0;
        }

        .content {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .content h2 {
            font-size: 2em;
            margin-bottom: 10px;
            color: #ffe37f;
        }

        .box {
            background-color: #f5e5ab;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 20px;
            width: 50%;
            text-align: left;
        }

        .box h3 {
            margin-top: 0;
            color: #e9599a;
        }

        .box p {
            margin: 0;
        }

        footer {
            background-color: #333;
            color: #fff;
            text-align: center;
            padding: 10px 0;
            position: fixed;
            bottom: 0;
            width: calc(100% - 250px);
            left: 250px;
        }

        .button-container {
            margin-top: 20px;
            text-align: center;
        }

        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #e9599a;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .button:hover {
            background-color: #0056b3;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        table th, table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        footer {
            background-color: #333;
            color: #fff;
            text-align: center;
            padding: 10px 0;
            position: fixed;
            bottom: 0;
            width: calc(100% - 250px);
            left: 250px;
        }
    </style>
</head>
<body>
<div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Manage Notices</a>
        <a href="staff_management.php">Manage Staff</a>
        <a href="logout.php">Logout</a>
    </div>

    <main>
        <div class="content">
            <?php foreach (Response::consumeFlashes() as $flash): ?>
                <div class="box <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>">
                    <?php echo Response::e($flash['message']); ?>
                </div>
            <?php endforeach; ?>

            <h2>Add New Parking Booking</h2>
            <form action="parking_bookings.php" method="POST">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="add_booking" value="1">

                <label for="visitor_name">Visitor Name:</label>
                <input type="text" id="visitor_name" name="visitor_name" required>

                <label for="parking_space_id">Parking Space ID:</label>
                <input type="number" id="parking_space_id" name="parking_space_id" required>

                <label for="start_date">Start Date and Time:</label>
                <input type="datetime-local" id="start_date" name="start_date" required>

                <label for="end_date">End Date and Time:</label>
                <input type="datetime-local" id="end_date" name="end_date" required>

                <button type="submit">Add Parking Booking</button>
            </form>


            <a href="all_bookings.php" class="button">View All Bookings</a>
        </div>
    </main>
</body>
</html>

