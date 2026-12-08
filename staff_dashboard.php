<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('staff', 'login.php');

$db = Database::getInstance();
$staff = $db->fetchOne('SELECT full_name FROM users WHERE id = ?', 'i', Auth::id());
$staff_name = $staff ? $staff['full_name'] : 'Staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/staff.css">
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('img/apartment3.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            color:  #ffffff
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
    </style>
</head>
<body>
    <header>
        <h1>AMS Staff Page</h1>
    </header>
    <nav>
        <a href="staff_dashboard.php">Dashboard</a>
        <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
        <a href="parking_staff.php">View Parking Bookings</a>
        <a href="maintenance_staff.php">View Maintenance Reports</a>
        <a href="edit_profile_staff.php">Edit Profile</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="content">
        <h2>Hello, <?php echo htmlspecialchars($staff_name); ?>!</h2>
        <p>Welcome to the Salvia Apartment Management System staff dashboard.</p>

        <div class="box">
            <h3>View Parking Bookings</h3>
            <p>Monitor and view parking bookings made by residents and visitors.</p>
        </div>

        <div class="box">
            <h3>View Maintenance Reports</h3>
            <p>Review maintenance reports submitted by residents and update their status as necessary.</p>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Salvia Apartment Management System</p>
    </footer>
</body>
</html>
