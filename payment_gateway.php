<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$paymentService = new PaymentService($db);
$uploads = new UploadService();
$error_message = '';

Validator::reset();
$paymentId = Validator::int($_GET['payment_id'] ?? '', 'Payment');
$payment = $paymentId ? $paymentService->paymentForUser($paymentId, Auth::id()) : null;

if (!$payment) {
    Response::flash('error', 'Payment not found.');
    Response::redirect('payment_history.php');
}

if ($payment['status'] !== 'Pending') {
    Response::flash('error', 'This payment is no longer accepting receipts.');
    Response::redirect('payment_history.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    try {
        $receiptPath = $uploads->uploadImage($_FILES['receipt'] ?? [], 'uploads/receipts', 5000000);

        if ($receiptPath === null) {
            throw new InvalidArgumentException('Please choose a receipt image.');
        }

        $db->execute(
            "UPDATE payments SET receipt = ?, status = 'Pending' WHERE payment_id = ? AND user_id = ?",
            'sii',
            $receiptPath,
            $paymentId,
            Auth::id()
        );

        Response::redirect('thank_you.php');
    } catch (Throwable $e) {
        $error_message = $e instanceof InvalidArgumentException
            ? $e->getMessage()
            : 'The receipt could not be uploaded. Please try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway and Receipt Submission - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        body { background-color: #f4f4f4; 
            font-family: Arial, sans-serif; 
            background: url('img/receipt.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; text-align: center; }
        header { background-color: #0d47a1; color: white; padding: 10px 0; text-align: center; }
        header h1 { margin: 0; }
        .payment-instructions { background-color: #6fb6efe6; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-top: 20px; }
        .payment-instructions h2 { margin-top: 0; }
        .receipt-form { background-color: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-top: 20px; }
        .receipt-form h2 { margin-top: 0; }
        .receipt-form .error { color: red; }
    </style>
</head>
<body>
    <header>
        <h1>Payment Gateway and Receipt Submission</h1>
    </header>
    <div class="container">
        <div class="payment-instructions">
            <h2>Pay RM200</h2>
            <p>Scan the QR code below to complete your payment.</p>
            <img src="img/qr.jpg" width="500" height="500" alt="QR Code for Payment">
        </div>
        <div class="receipt-form">
            <h2>Upload Payment Receipt</h2>
            <?php if ($error_message !== ''): ?>
                <p class="error"><?php echo Response::e($error_message); ?></p>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" action="payment_gateway.php?payment_id=<?php echo Response::e($paymentId); ?>">
                <?php echo Csrf::field(); ?>
                <input type="file" name="receipt" accept="image/jpeg,image/png" required>
                <button type="submit">Submit Receipt</button>
            </form>
        </div>
    </div>
</body>
</html>
