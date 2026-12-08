<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$bookings = $db->fetchAll('SELECT id, visitor_name, parking_space_id, start_date, end_date FROM visitor_bookings ORDER BY start_date DESC');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Bookings - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/admin.css"> <!-- Replace with your CSS file -->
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
          background-color: #e9599a; 
            color: white; }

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
        <a href="parking_bookings.php" >Manage Bookings</a>
        <a href="logout.php">Logout</a>
    </div>

    <main>
    <div class="card">
            <h2>All Bookings</h2>

            <?php foreach (Response::consumeFlashes() as $flash): ?>
                <p><?php echo Response::e($flash['message']); ?></p>
            <?php endforeach; ?>

            <?php if ($bookings): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Visitor Name</th>
                            <th>Parking Space ID</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $row): ?>
                            <tr>
                                <td><?php echo Response::e($row['id']); ?></td>
                                <td><?php echo Response::e($row['visitor_name']); ?></td>
                                <td><?php echo Response::e($row['parking_space_id']); ?></td>
                                <td><?php echo Response::e($row['start_date']); ?></td>
                                <td><?php echo Response::e($row['end_date']); ?></td>
                                <td>
                                    <form method="post" action="delete_booking.php" onsubmit="return confirm('Delete this booking?');">
                                        <?php echo Csrf::field(); ?>
                                        <input type="hidden" name="booking_id" value="<?php echo Response::e($row['id']); ?>">
                                        <button type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No bookings found.</p>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Salvia Apartments. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>

