<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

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
    <link rel="stylesheet" href="css/style.css">
    <style>
         body {
            background-color: #0b0c10;
            color: #c5c6c7;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-image: url('img/parking.jpg'); /* Replace with your image path */
            background-size: cover; /* Cover the entire viewport */
            background-position: center; /* Center the image */
            background-repeat: no-repeat; /* No repeating of the image */
        
        }

        .container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: #1f2833;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .container h2 {
            color: #1565c0; /* Updated theme color */
        }

        .floor-title {
            margin-top: 20px;
            color: #66fcf1;
        }

        .parking-space {
            display: inline-block;
            width: 100px;
            height: 100px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin: 10px;
            text-align: center;
            line-height: 100px;
            font-size: 18px;
            cursor: pointer;
        }

        .parking-space.booked {
            background-color: #ff3333; /* Red background for booked spaces */
            color: white;
        }

        .parking-space.available {
            background-color: #33cc33; /* Green background for available spaces */
            color: white;
        }

        .parking-space.selected {
            background-color: #007bff; /* Blue background for selected space */
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Available Parking Spaces</h2>
        <p>Selected Date and Time Range:</p>
        <p>Start Date and Time: <?php echo Response::e($start_date); ?></p>
        <p>End Date and Time: <?php echo Response::e($end_date); ?></p>

        <div class="parking-spaces">
            <?php
            $currentFloor = null;

            foreach ($spaces as $space) {
                $parking_space_id = $space['parking_space_id'];
                $floor = $space['floor'];
                $available = $service->isAvailable($parking_space_id, $start_date, $end_date);
                $class = $available ? 'available' : 'booked';
                $selectable = $available ? 'selectable' : '';

                if ($currentFloor !== $floor) {
                    if ($currentFloor !== null) {
                        echo '</div>';
                    }
                    $currentFloor = $floor;
                    echo '<h3 class="floor-title">Floor ' . Response::e($floor) . '</h3>';
                    echo '<div class="floor-group">';
                }

                echo '<div class="parking-space ' . $class . ' ' . $selectable . '" data-parking-id="' . Response::e($parking_space_id) . '" data-start-date="' . Response::e($start_date) . '" data-end-date="' . Response::e($end_date) . '">' . Response::e($parking_space_id) . '</div>';
            }

            if ($currentFloor !== null) {
                echo '</div>';
            }
            ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const parkingSpaces = document.querySelectorAll('.parking-space');

            parkingSpaces.forEach(space => {
                // Add click event listener to each parking space
                space.addEventListener('click', function() {
                    if (this.classList.contains('available')) {
                        // Redirect to booking form with selected parking space ID and dates
                        const parkingSpaceId = this.getAttribute('data-parking-id');
                        const startDate = this.getAttribute('data-start-date');
                        const endDate = this.getAttribute('data-end-date');
                        window.location.href = 'booking_form.php?parking_space_id=' + encodeURIComponent(parkingSpaceId) + '&start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate);
                    } else {
                        // Inform the user that the space is already booked
                        alert('This parking space is already booked. Please select another.');
                    }
                });
            });
        });
    </script>
</body>
</html>
