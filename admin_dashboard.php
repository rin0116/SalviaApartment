<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$admin = $db->fetchOne('SELECT full_name FROM users WHERE id = ?', 'i', Auth::id());
$admin_name = $admin ? $admin['full_name'] : 'Administrator';
$current_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/parkingadmin.css">
    <link rel="stylesheet" href="css/notifications.css">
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

        .content .date {
            font-size: 1.2em;
            color: #ffc641;
            margin-bottom: 20px;
        }

        .box {
            background-color: #f1e5b8e8;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 20px;
            width: 50%;
            text-align: center;
            transition: transform 0.3s ease, background-color 0.3s ease; /* Added transition for animation */
        }

        .box:hover {
            transform: translateY(-10px); /* Animation effect on hover */
            background-color: #ffe37f;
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
    </style>
</head>
<body>
<div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="maintenance_reports.php">View Maintenance Reports</a>
        <a href="manage_facilities.php">Manage Facilities</a>
        <a href="facility_reservations.php">Facility Reservations</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Manage Notices</a>
        <a href="staff_management.php">Manage Staff</a>
        <a href="logout.php">Logout</a>
    </div>

    <main>
        <div class="content">
            <h2>Hello, <?php echo htmlspecialchars($admin_name); ?>!</h2>
            <div class="date">Today Date is: <?php echo $current_date; ?></div>
            <div class="box">
                <h3>View and Manage Parking Bookings</h3>
                <p>Monitor and manage all parking bookings. Ensure that parking spaces are allocated efficiently and handle any issues that arise.</p>
            </div>

            <div class="box">
                <h3>Manage Facility Reservations</h3>
                <p>Configure bookable facilities and review owner reservation requests. Approve or reject pending bookings and keep shared spaces available.</p>
            </div>

            <div class="box">
                <h3>View and Process Owner Payments</h3>
                <p>Oversee owner payments, track payment statuses, and ensure timely collection of fees. Address any discrepancies or payment issues.</p>
            </div>

            <div class="box">
                <h3>View and Address Maintenance Reports</h3>
                <p>Review maintenance reports submitted by residents. Coordinate with maintenance staff to address and resolve issues promptly.</p>
            </div>

            <div class="box">
                <h3>Manage Owner Information</h3>
                <p>Maintain and update owner information. Ensure that all records are accurate and up-to-date, including contact details and unit assignments.</p>
            </div>

            <div class="box">
                <h3>Update and Publish Notices</h3>
                <p>Create, update, and publish notices for residents. Keep the community informed about important events, updates, and announcements.</p>
            </div>
        </div>
    </main>
</body>
</html>
