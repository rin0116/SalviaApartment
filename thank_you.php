<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireLogin('login.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You - Payment Submitted</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        body { background-color: #f4f4f4; font-family: Arial, sans-serif; margin: 0; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; text-align: center; }
        header { background-color: #0d47a1; color: white; padding: 10px 0; text-align: center; }
        header h1 { margin: 0; }
        .thank-you-message { background-color: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-top: 20px; }
        .thank-you-message h2 { margin-top: 0; }
    </style>
</head>
<body>
    <header>
        <h1>Thank You</h1>
    </header>
    <div class="container">
        <div class="thank-you-message">
            <h2>Thank you for submitting your payment receipt.</h2>
            <p>An administrator will review your submission shortly.</p>
            <a href="owner_dashboard.php" class="button">Go to Owner Dashboard</a>
        </div>
    </div>
</body>
</html>
