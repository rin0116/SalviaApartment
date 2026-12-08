<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$owner = $db->fetchOne('SELECT full_name, house_unit FROM users WHERE id = ?', 'i', Auth::id());
$owner_name = $owner['full_name'] ?? '';
$house_unit = $owner['house_unit'] ?? '';
$news_notices = $db->fetchAll('SELECT title, content, created_at FROM news_notices ORDER BY created_at DESC LIMIT 3');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        body {
            background-color: #0b0c10;
            color: #c5c6c7;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-image: url('img/apartment.jpg'); 
            background-size: cover; 
            background-position: center; 
            background-repeat: no-repeat; 
            backdrop-filter: blur(2px);
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center; 
            flex-direction: column;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            width: 100%;
            align-items: center; 
        }

        .sidebar {
            width: 60%;
            background-color: #163f70bf;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .sidebar h3 {
            color: #ffffff; /* Updated theme color */
            text-align: center;
            margin-bottom: 20px;
        }

        .news-item {
            padding: 10px;
            background-color: #ffc05ec4;
            border-radius: 5px;
            margin-bottom: 10px;
            word-wrap: break-word; /* Ensure long text wraps inside the box */
        }

        .news-item h4 {
            color: #000000;
        }

        .news-item p {
            color: #000000;
            margin-top: 5px;
        }

        h2 {
            color: #1565c0; /* Updated theme color */
            text-align: center;
            margin-top: 20px;
        }

        .welcome-message {
            text-align: right; /* Align text to the right */
        }

        .welcome-message p {
            font-size: 1.2rem;
            margin: 0; /* Remove margin to ensure alignment */
            color: #ffcb79;
        }

        .dashboard-options {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .option {
            background: #163f70bf;
            padding: 20px;
            border-radius: 10px;
            margin: 10px;
            text-align: center;
            flex: 1;
            min-width: 250px;
            transition: transform 0.3s ease, background 0.3s ease;
        }

        .option:hover {
            transform: translateY(-10px);
            background: #1565c0;
        }

        .option h3 {
            margin-bottom: 10px;
            color: #c5c6c7;
        }

        .option p {
            margin-bottom: 10px;
            color: #c5c6c7;
        }

        .dashboard-options a {
            text-decoration: none;
            color: #1565c0; /* Updated theme color */
            background-color: #c5c6c7;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .dashboard-options a:hover {
            background-color: #1565c0; /* Updated theme color */
            color: #c5c6c7;
        }

        /* Additional style for edit button */
        .edit-profile-button {
            text-align: center;
            margin-top: 20px;
        }

        .edit-profile-button a {
            text-decoration: none;
            color: #fff; /* Text color for the button */
            background-color: #1565c0; /* Updated theme color */
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .edit-profile-button a:hover {
            background-color: #0d47a1; /* Darker shade of the theme color on hover */
        }

        /* Style for logout button */
        .logout-button a {
            text-decoration: none;
            color: #fff;
            background-color: #1565c0;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            display: inline-block;
        }

        .logout-button a:hover {
            background-color: #0d47a1;
        }
        #waveform {
    width: 100%;
    height: 200px;  /* Adjust height as needed */
}
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <h1>Salvia Apartment Management System</h1>
            <div class="welcome-message">
                <p>Welcome, <strong><?php echo htmlspecialchars($owner_name); ?></strong>!</p>
                <p>House Unit: <?php echo htmlspecialchars($house_unit); ?></p>
            </div>
            <div class="header-actions">
                <?php require __DIR__ . '/app/Views/notifications/bell.php'; ?>
                <div class="logout-button">
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main class="container">
        <?php foreach (Response::consumeFlashes() as $flash): ?>
            <div class="success-message"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <div class="sidebar">
            <h3>News & Notices</h3>
            <?php
            if (empty($news_notices)) {
                echo '<p>No news or notices available.</p>';
            } else {
                foreach ($news_notices as $item) {
                    $title = htmlspecialchars($item['title']);
                    $content = htmlspecialchars($item['content']);
                    $created_at = date('M d, Y', strtotime($item['created_at']));
                    echo '
                    <div class="news-item">
                        <h4>' . $title . '</h4>
                        <p>' . $content . '</p>
                        <p><em>Posted on ' . $created_at . '</em></p>
                    </div>';
                }
            }
            ?>
        </div>

        <div class="main-content">
            <div class="dashboard-options">
                <div class="option">
                    <h3>Book Parking for Visitor</h3>
                    <p>Reserve a parking space for your visitors.</p>
                    <a href="select_datetime.php">Book Now</a>
                </div>
                <div class="option">
                    <h3>Maintenance Requests</h3>
                    <p>Submit maintenance requests for issues and track their progress.</p>
                    <a href="maintenance_request.php">Submit Request</a>
                    <a href="maintenance_tracking.php">View Status</a>
                </div>
                <div class="option">
                    <h3>Facility Booking</h3>
                    <p>Reserve the hall, court or BBQ area and track approval.</p>
                    <a href="facilities.php">Book Facility</a>
                    <a href="my_facility_bookings.php">My Reservations</a>
                </div>
                <div class="option">
                    <h3>Payment</h3>
                    <p>Owners can pay through this page.</p>
                    <a href="payment_history.php">Pay Now</a>
                </div>
                <div class="option">
                    <h3>Edit Your Profile</h3>
                    <p>Here where you can change or edit your profile details.</p>
                    <a href="edit_profile.php">Edit Profile</a>
                </div>
            </div>
        </div>
    </main>

    <footer>
    </footer>
</body>
</html>
