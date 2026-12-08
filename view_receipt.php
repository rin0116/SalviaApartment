<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireLogin('login.php');

if (!Auth::is(['admin', 'owner'])) {
    Response::redirect(Auth::type() === 'admin' ? 'admin_dashboard.php' : 'owner_dashboard.php');
}

$db = Database::getInstance();
$paymentService = new PaymentService($db);
$flashes = Response::consumeFlashes();

Validator::reset();
$paymentId = Validator::int($_REQUEST['payment_id'] ?? '', 'Payment');
$home = Auth::type() === 'admin' ? 'admin_payments.php' : 'payment_history.php';

$payment = null;

if (!Validator::hasErrors()) {
    if (Auth::type() === 'admin') {
        $payment = $db->fetchOne(
            'SELECT p.*, u.full_name, u.email FROM payments p JOIN users u ON p.user_id = u.id WHERE p.payment_id = ?',
            'i',
            $paymentId
        );
    } else {
        $payment = $db->fetchOne(
            'SELECT p.*, u.full_name, u.email FROM payments p JOIN users u ON p.user_id = u.id WHERE p.payment_id = ? AND p.user_id = ?',
            'ii',
            $paymentId,
            Auth::id()
        );
    }
}

if (!$payment) {
    Response::flash('error', 'Payment not found.');
    Response::redirect($home);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Payment Receipt - SALVIA MANAGEMENT SYSTEM 2.0</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        body { background-color: #f4f4f4; font-family: Arial, sans-serif; margin: 0; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        header { background-color: #0d47a1; color: white; padding: 10px 0; text-align: center; }
        header h1 { margin: 0; }
        .receipt-details { background-color: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; }
        table th, table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        table th { background-color: #0d47a1; color: white; }
        .flash { margin-top: 15px; padding: 10px; border-radius: 4px; background: #f5e5ab; }
    </style>
</head>
<body>
    <header>
        <h1>View Payment Receipt</h1>
    </header>
    <div class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <div class="receipt-details">
            <h2>Payment Receipt Details</h2>
            <table>
                <tr><th>Payment ID</th><td><?php echo Response::e($payment['payment_id']); ?></td></tr>
                <tr><th>Owner</th><td><?php echo Response::e($payment['full_name']); ?></td></tr>
                <tr><th>Email</th><td><?php echo Response::e($payment['email']); ?></td></tr>
                <tr><th>Amount Paid (RM)</th><td><?php echo Response::e(number_format((float) $payment['amount_paid'], 2)); ?></td></tr>
                <tr><th>Payment Date</th><td><?php echo Response::e($payment['payment_date']); ?></td></tr>
                <tr><th>Payment Month</th><td><?php echo Response::e($paymentService->monthLabel($payment['payment_month'])); ?></td></tr>
                <tr><th>Status</th><td><?php echo Response::e($payment['status']); ?></td></tr>
                <tr>
                    <th>Receipt Image</th>
                    <td>
                        <?php if (!empty($payment['receipt'])): ?>
                            <a href="<?php echo Response::e($payment['receipt']); ?>" target="_blank" rel="noopener">View Uploaded Receipt</a>
                        <?php else: ?>
                            No receipt uploaded
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
