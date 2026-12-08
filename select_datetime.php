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
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background-color: #0b0c10;
            color: #000000;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-image: url('img/apartment.jpg'); /* Replace with your image path */
            background-size: cover; /* Cover the entire viewport */
            background-position: center; /* Center the image */
            background-repeat: no-repeat; /* No repeating of the image */
        }

        .form-container {
            background-color: rgb(31 40 51);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            width: 1000px;
            max-width: 100%;
            text-align: center;
        }

        .form-container h2 {
            color: #c9e2ff; /* Updated theme color */
        }

        .form-container form {
            margin-top: 20px;
            text-align: left;
        }

        .form-container label {
            color: #c5c6c7;
        }

        .form-container input[type="datetime-local"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .form-container input[type="submit"] {
            background-color: #1565c0; /* Updated theme color */
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .form-container input[type="submit"]:hover {
            background-color: #0d47a1; /* Darker shade of the theme color on hover */
        }

        .booking-history {
            margin-top: 30px;
            text-align: left;
            background-color: #aabfed; /* White background */
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .booking-history h2 {
            color: #1565c0; /* Updated theme color */
        }

        .booking-history table {
            width: 100%;
            border-collapse: collapse;
        }

        .booking-history th, .booking-history td {
            padding: 10px;
            text-align: left;
            background-color: #ffffff; /* White background for table cells */
            border: 1px solid #000;
        }

        .booking-history th {
            background-color: #1565c0; /* Updated theme color */
            color: white;
        }

        .booking-history tr:nth-child(even) {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Select Date and Time</h2>

        <?php foreach (Response::consumeFlashes() as $flash): ?>
            <p><?php echo Response::e($flash['message']); ?></p>
        <?php endforeach; ?>

        <form action="check_availability.php" method="POST">
            <label for="start_date">Start Date and Time:</label>
            <input type="datetime-local" id="start_date" name="start_date" min="<?php echo Response::e($current_datetime); ?>" required>

            <label for="end_date">End Date and Time:</label>
            <input type="datetime-local" id="end_date" name="end_date" min="<?php echo Response::e($current_datetime); ?>" required>

            <input type="submit" value="Check Availability">
            <a href="owner_dashboard.php">Home</a>
        </form>

        <div class="booking-history">
            <h2>Booking History</h2>
            <?php if ($bookings): ?>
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
            <?php else: ?>
                <p>No bookings found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
