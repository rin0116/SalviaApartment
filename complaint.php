<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_POST['user_id'];
    $description = $_POST['description'];
    $status = 'pending';

    $stmt = $conn->prepare("INSERT INTO Complaints (user_id, description, status) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $description, $status);

    if ($stmt->execute()) {
        echo "Complaint reported successfully";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>
