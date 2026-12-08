<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('staff', 'login.php');

$db = Database::getInstance();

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
    <link rel="stylesheet" href="css/staff.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('img/apartment3.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            color:  #000000;
        }

        header {
            background-color: #886238;
            color: #fff;
            padding: 10px 0;
            text-align: center;
        }

        header h1 {
            margin: 0;
        }

        nav {
            background-color: #c1a98f;
            color: #fff;
            padding: 10px;
            text-align: center;
        }

        nav a {
            color: #fff;
            text-decoration: none; /* Remove underline */
            margin: 0 15px;
            transition: background-color 0.3s;
            padding: 5px 10px;
        }

        nav a:hover {
            background-color: #886238;
        }

        .content {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            flex-grow: 1;
            overflow-y: auto;
        }
        
        .content h2 {
            font-size: 2em;
            margin-bottom: 10px;
            color:  #ffffff
        }

        .box {
            background-color: #ffdeb9;
            border-radius: 10px;
            box-shadow: 20px 14px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 20px;
            width: 300px; /* Fixed width */
            height: 200px; /* Fixed height */
            text-align: left;
            transition: transform 0.3s, box-shadow 0.3s;
            color:  #000
        }

        .box:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 30px rgba(0, 0, 0, 0.1);
        }

        .box h3 {
            margin-top: 0;
        }

        .box p {
            margin: 0;
        }

        footer {
            background-color: #886238;
            color: #fff;
            text-align: center;
            padding: 10px 0;
            position: fixed;
            bottom: 0;
            width: 100%;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            display: flex;
			flex-direction: column;
            align-items: flex-start;
        }
        main {
            margin-left: 250px; /* Adjusted to accommodate sidebar */
            padding: 20px;
            width: 70%;
            background-color: #c1a98f;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-radius: 5px;
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table th, table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #000;
            background-color: #f3be83;
        }
        table th {
            background-color: #432e17;
            color: white;
        }
        footer p {
            margin: 0;
        }
        .print-button {
            margin-top: 20px;
            text-align: center;
        }
        .print-button button {
            padding: 10px 20px;
            background-color: #432e17;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .print-button button:hover {
            background-color: #0d47a1;
        }
        .date-filter {
            margin-bottom: 20px;
            text-align: center;
        }
        .date-filter input[type="date"] {
            padding: 8px 12px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        .date-filter button {
            padding: 8px 16px;
            margin-left: 10px;
            background-color: #432e17;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .date-filter button:hover {
            background-color: #0d47a1;
        }

        /* Print-specific styles */
        @media print {
            body * {
                visibility: hidden;
            }
            .printable-table, .printable-table * {
                visibility: visible;
            }
            .printable-table {
                position: absolute;
                left: 0;
                top: 0;
            }
            .print-button {
                display: none; /* Hide the print button in print view */
            }
        }
    </style>
</head>
<body>
<header>
        <h1>AMS Staff Page</h1>
    </header>
    <nav>
        <a href="staff_dashboard.php">Dashboard</a>
        <a href="parking_staff.php">View Parking Bookings</a>
        <a href="maintenance_staff.php">View Maintenance Reports</a>
        <a href="edit_profile_staff.php">Edit Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
    <main>
        <div class="container">
            <h2>All Parking Bookings</h2>

            <!-- Date filter form -->
            <div class="date-filter">
                <form method="post">
                    <label for="filter_date">Filter by Date:</label>
                    <input type="date" id="filter_date" name="filter_date" value="<?php echo Response::e($dateFilter); ?>">
                    <button type="submit">Filter</button>
                </form>
            </div>

            <?php if ($bookings): ?>
                <div class="printable-table">
                    <h3>Parking Bookings for Date: <?php echo Response::e($dateFilter); ?></h3>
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
            <?php else: ?>
                <h3>No parking bookings found for Date: <?php echo Response::e($dateFilter); ?></h3>
            <?php endif; ?>

            <!-- Print button -->
            <div class="print-button">
                <button onclick="window.print()">Print Table</button>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Salvia Apartments. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
