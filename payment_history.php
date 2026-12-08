<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$paymentService = new PaymentService($db);
$error_message = '';
$success_message = '';
$flashes = Response::consumeFlashes();

$monthOptions = $paymentService->monthOptions();

foreach ($db->fetchAll(
    'SELECT DISTINCT payment_month FROM payments WHERE user_id = ? AND payment_month IS NOT NULL',
    'i',
    Auth::id()
) as $row) {
    $monthValue = (string) $row['payment_month'];

    if ($monthValue !== '') {
        $monthOptions[$monthValue] = $paymentService->monthLabel($monthValue);
    }
}

ksort($monthOptions);

$selectableMonths = $monthOptions;

foreach ($db->fetchAll(
    "SELECT DISTINCT payment_month FROM payments WHERE user_id = ? AND status IN ('Pending', 'Paid') AND payment_month IS NOT NULL",
    'i',
    Auth::id()
) as $row) {
    unset($selectableMonths[(string) $row['payment_month']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $selectedMonth = Validator::required($_POST['payment_month'] ?? '', 'Payment month');

    if (!array_key_exists($selectedMonth, $monthOptions)) {
        Validator::addError('Payment month', 'Select a valid payment month.');
    } elseif ($paymentService->hasPaymentForMonth(Auth::id(), $selectedMonth, ['Pending', 'Paid'])) {
        Validator::addError('Payment month', 'Payment for the selected month has already been made.');
    }

    if (!Validator::hasErrors()) {
        try {
            $paymentId = $paymentService->createPendingPayment(Auth::id(), $selectedMonth);
            Response::redirect('payment_gateway.php?payment_id=' . $paymentId);
        } catch (Throwable $e) {
            Validator::addError('Payment', 'The payment could not be initiated. Please try again.');
        }
    }

    $error_message = Validator::firstError();
}

$payments = $db->fetchAll(
    "SELECT payment_id, amount_paid, DATE_FORMAT(payment_date, '%M %d, %Y') AS payment_date, status, receipt, payment_month
     FROM payments
     WHERE user_id = ?
     ORDER BY payment_month DESC, payment_id DESC",
    'i',
    Auth::id()
);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/payment.css">
    <style>
         body {
            font-family: Arial, sans-serif;
            background: url('img/receipt.jpg') no-repeat center center fixed;
            background-size: cover;
        }
    </style>
    <script>
        function validateForm() {
            var monthSelect = document.getElementById('payment_month');
            var submitButton = document.getElementById('submit_button');
            if (monthSelect.value === "") {
                submitButton.disabled = true;
            } else {
                submitButton.disabled = false;
            }
        }
    </script>
</head>
<body>
    <header>
        <h1>Payment - Salvia Apartment Management System</h1>
        <nav>
            <ul>
                <li><a href="owner_dashboard.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>
    <div class="container">
        <div class="payment-form">
            <h2>Make a Payment</h2>
            <?php foreach ($flashes as $flash): ?>
                <p class="<?php echo Response::e($flash['type']); ?>"><?php echo Response::e($flash['message']); ?></p>
            <?php endforeach; ?>
            <?php if (!empty($error_message)): ?>
                <p class="error"><?php echo Response::e($error_message); ?></p>
            <?php elseif (!empty($success_message)): ?>
                <p class="success"><?php echo Response::e($success_message); ?></p>
            <?php endif; ?>
            <form method="post" action="payment_history.php">
                <?php echo Csrf::field(); ?>
                <label for="payment_month">Select Month:</label>
                <select name="payment_month" id="payment_month" required onchange="validateForm()">
                    <option value="">-- Select Month --</option>
                    <?php foreach ($selectableMonths as $value => $label): ?>
                        <option value="<?php echo Response::e($value); ?>"><?php echo Response::e($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <p>You are about to make a payment of RM200. Please confirm to proceed.</p>
                <button type="submit" id="submit_button" class="button" disabled>Make Payment</button>
            </form>
        </div>
        <div class="payment-history">
            <h2>Payment History</h2>
            <?php if (empty($payments)): ?>
                <p>No payments made yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Amount Paid</th>
                            <th>Payment Date</th>
                            <th>Status</th>
                            <th>Receipt</th>
                            <th>Payment Month</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payment['amount_paid']); ?></td>
                                <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                <td><?php echo htmlspecialchars($payment['status']); ?></td>
                                <td>
                                    <?php if ($payment['status'] === 'Paid'): ?>
                                        <a href="view_receipt.php?payment_id=<?php echo Response::e($payment['payment_id']); ?>">View Receipt</a>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($payment['payment_month']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
