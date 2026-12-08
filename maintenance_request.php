<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$uploads = new UploadService();
$service = new MaintenanceService();
$error = '';
$success = '';

$user = $db->fetchOne('SELECT full_name, house_unit FROM users WHERE id = ?', 'i', Auth::id());

if (!$user) {
    Auth::logout();
    Response::redirect('login.php');
}

$full_name = $user['full_name'];
$house_unit = $user['house_unit'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $description = Validator::required($_POST['description'] ?? '', 'Description');
    $priority = Validator::in($_POST['priority'] ?? '', ['Low', 'Medium', 'High'], 'Priority');

    if (!Validator::hasErrors()) {
        try {
            $imagePath = $uploads->uploadImage($_FILES['image'] ?? []);
            $service->createRequest(Auth::id(), $house_unit, $description, $priority, 'Pending', $imagePath, Auth::id(), 'owner');
            $success = 'Maintenance request submitted successfully. You can follow its progress from My Requests.';
        } catch (Throwable $e) {
            $error = $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : 'The request could not be submitted. Please try again.';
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
    <title>Submit Maintenance Request - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background-color: #0b0c10;
            color: #00317d;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-image: url('img/apartment.jpg'); /* Replace with your image path */
            background-size: cover; /* Cover the entire viewport */
            background-position: center; /* Center the image */
            background-repeat: no-repeat; /* No repeating of the image */
        }
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        header, footer {
            text-align: center;
            background: #00317d; /* Semi-transparent background */
            padding: 20px 0;
            width: 100%;
        }

        header h1, footer p {
            margin: 0;
            color: #ffffff;
        }

        header nav ul {
            list-style: none;
            padding: 0;
        }

        header nav ul li {
            display: inline;
            margin: 0 10px;
        }

        header nav ul li a {
            color: #ffffff;
            text-decoration: none;
            font-weight: bold;
        }

        main {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            width: 100%;
        }

        h2 {
            color: #00317d;
            text-align: center;
            margin-top: 20px;
        }

        form {
            width: 100%;
            max-width: 600px;
            background: rgb(188 217 255 / 90%);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #000000;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 5px;
            background: #2c2c2c;
            color: #f0f0f0;
        }

        .form-group textarea {
            height: 100px;
            resize: none; /* Disable resizing */
        }

        .form-group input[type="submit"] {
            background: #0d47a1;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
            color: #f0f0f0;
        }

        .form-group input[type="submit"]:hover {
            background: #1565c0;
        }

        .message {
            text-align: center;
            margin-top: 20px;
            color: #f0f0f0;
        }

        .success {
            color: #4caf50;
        }

        .error {
            color: #f44336;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Maintenance Request</h1>
            <nav>
                <ul>
                    <li><a href="owner_dashboard.php">Dashboard</a></li>
                    <li><a href="maintenance_tracking.php">My Requests</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <form method="POST" action="maintenance_request.php" enctype="multipart/form-data">
            <?php echo Csrf::field(); ?>
            <h2>Submit Maintenance Request</h2>
            <p>Please fill out the form below to submit a maintenance request.</p>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" required></textarea>
            </div>
            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" required>
                    <option value="Low">Low</option>
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                </select>
            </div>
            <div class="form-group">
                <label for="image">Upload Picture (Optional)</label>
                <input type="file" id="image" name="image" accept="image/*">
            </div>
            <div class="form-group">
                <input type="submit" value="Submit Request">
            </div>
        </form>

        <?php if ($success !== ''): ?>
            <div class="message success">
                <p><?php echo Response::e($success); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <p><?php echo Response::e($error); ?></p>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Salvia Apartment Management System</p>
        </div>
    </footer>
</body>
</html>
