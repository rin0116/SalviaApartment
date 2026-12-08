<?php
session_start();

// Check if the user is logged in and is an owner
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'owner') {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Fetch owner's current information
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT full_name, email, house_unit FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($full_name, $email, $house_unit);
$stmt->fetch();
$stmt->close();

// Handle form submission for updating profile
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_full_name = $_POST['full_name'];
    $new_email = $_POST['email'];
    $new_password = $_POST['password'];

    // Update user's profile in the database
    if (!empty($new_password)) {
        // Update with the new password (hashed)
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?");
        $update_stmt->bind_param("sssi", $new_full_name, $new_email, $password_hash, $user_id);
    } else {
        // Update without changing the password
        $update_stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $new_full_name, $new_email, $user_id);
    }

    if ($update_stmt->execute()) {
        // Update session variables with new information
        $_SESSION['full_name'] = $new_full_name;
        $_SESSION['email'] = $new_email;

        // Redirect to owner dashboard after successful update
        header("Location: owner_dashboard.php");
        exit();
    } else {
        $update_error = "Failed to update profile. Please try again.";
    }

    $update_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Salvia Apartment Management System</title>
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
        }

        .form-container {
            background-color: #1f2833;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            width: 300px;
            max-width: 100%;
            text-align: center;
        }

        .form-container h2 {
            color: #1565c0; /* Updated theme color */
        }

        .form-container form {
            margin-top: 20px;
            text-align: left;
        }

        .form-container input[type="text"], .form-container input[type="email"], .form-container input[type="password"] {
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

        .error-message {
            color: #ff3333;
            margin-top: 10px;
        }

        .back-button {
            margin-top: 20px;
        }

        .back-button a {
            text-decoration: none;
            background-color: #1565c0; /* Updated theme color */
            color: #fff;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .back-button a:hover {
            background-color: #0d47a1; /* Darker shade of the theme color on hover */
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Edit Your Profile</h2>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <input type="text" name="full_name" placeholder="Full Name" value="<?php echo htmlspecialchars($full_name); ?>" required>
            <input type="email" name="email" placeholder="Email Address" value="<?php echo htmlspecialchars($email); ?>" required>
            <input type="text" name="house_unit" placeholder="House Unit" value="<?php echo htmlspecialchars($house_unit); ?>" disabled>
            <input type="password" name="password" placeholder="New Password">
            <input type="submit" value="Update Profile">
        </form>
        <?php
        if (isset($update_error)) {
            echo '<p class="error-message">' . $update_error . '</p>';
        }
        ?>
        <div class="back-button">
            <a href="owner_dashboard.php">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
