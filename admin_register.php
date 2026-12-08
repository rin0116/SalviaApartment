<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $house_unit = $_POST['house_unit'];
    $user_type = 'owner';

    $stmt = $conn->prepare("INSERT INTO Users (full_name, email, password, user_type, house_unit) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $full_name, $email, $password, $user_type, $house_unit);

    if ($stmt->execute()) {
        echo "New owner registered successfully";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>
