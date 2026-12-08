<?php
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/fpdf/fpdf.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$paymentService = new PaymentService($db);
$mail = new MailService();

$monthOptions = $paymentService->monthOptions();

foreach ($db->fetchAll("SELECT DISTINCT payment_month FROM payments WHERE payment_month IS NOT NULL") as $row) {
    $monthOptions[$row['payment_month']] = $paymentService->monthLabel($row['payment_month']);
}

ksort($monthOptions);

$defaultMonth = array_key_last($monthOptions);
$filterMonth = isset($_GET['filter_month']) ? (string) $_GET['filter_month'] : $defaultMonth;

if (!array_key_exists($filterMonth, $monthOptions)) {
    $filterMonth = $defaultMonth;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $action = Validator::in($_POST['action'] ?? '', ['send_reminder', 'generate_receipt'], 'Action');
    $postMonth = Validator::required($_POST['filter_month'] ?? $filterMonth, 'Payment month');

    if (!array_key_exists($postMonth, $monthOptions)) {
        Validator::addError('Payment month', 'Select a valid payment month.');
    }

    if (!Validator::hasErrors() && $action === 'send_reminder') {
        $ownerId = Validator::int($_POST['owner_id'] ?? '', 'Owner');
        $owner = $ownerId ? $db->fetchOne(
            "SELECT id, full_name, email FROM users WHERE id = ? AND user_type = 'owner'",
            'i',
            $ownerId
        ) : null;

        if (!$owner) {
            Validator::addError('Owner', 'Owner not found.');
        } else {
            try {
                $mail->send(
                    $owner['email'],
                    $owner['full_name'],
                    'Payment Reminder',
                    'Dear ' . Response::e($owner['full_name']) . ',<br><br>This is a reminder that your payment for '
                        . Response::e($paymentService->monthLabel($postMonth)) . ' is due.<br><br>Thank you.'
                );

                Response::flash('success', 'Reminder email sent successfully to ' . $owner['full_name'] . '.');
                Response::redirect('owner_payments.php?filter_month=' . urlencode($postMonth));
            } catch (Throwable $e) {
                Validator::addError('Email', 'The reminder could not be sent. Check mail configuration and try again.');
            }
        }
    }

    if (!Validator::hasErrors() && $action === 'generate_receipt') {
        $paymentId = Validator::int($_POST['payment_id'] ?? '', 'Payment');
        $payment = $paymentId ? $db->fetchOne(
            "SELECT p.payment_id, p.amount_paid, p.payment_date, p.payment_month, u.full_name, u.email
             FROM payments p JOIN users u ON p.user_id = u.id
             WHERE p.payment_id = ? AND p.status = 'Paid'",
            'i',
            $paymentId
        ) : null;

        if (!$payment) {
            Validator::addError('Payment', 'Paid payment not found.');
        } else {
            $pdfPath = __DIR__ . '/tmp/receipt-' . $paymentId . '-' . bin2hex(random_bytes(6)) . '.pdf';

            try {
                $pdf = new FPDF();
                $pdf->AddPage();
                $pdf->SetFont('Arial', 'B', 20);
                $pdf->Cell(0, 10, 'SALVIA MANAGEMENT SYSTEM 2.0', 0, 1, 'C');
                $pdf->Cell(0, 10, 'Payment Receipt', 0, 1, 'C');
                $pdf->Ln(10);
                $pdf->SetFont('Arial', '', 12);
                $pdf->Cell(0, 10, 'Payment ID: ' . $payment['payment_id'], 0, 1);
                $pdf->Cell(0, 10, 'Owner: ' . strip_tags((string) $payment['full_name']), 0, 1);
                $pdf->Cell(0, 10, 'Email: ' . strip_tags((string) $payment['email']), 0, 1);
                $pdf->Cell(0, 10, 'Month: ' . strip_tags((string) $paymentService->monthLabel($payment['payment_month'])), 0, 1);
                $pdf->Cell(0, 10, 'Amount: RM ' . number_format((float) $payment['amount_paid'], 2), 0, 1);
                $pdf->Cell(0, 10, 'Payment Date: ' . strip_tags((string) $payment['payment_date']), 0, 1);
                $pdf->SetY(-30);
                $pdf->SetFont('Arial', 'I', 10);
                $pdf->Cell(0, 10, 'Thank you for your payment.', 0, 1, 'C');
                $pdf->Rect(10, 10, 190, 275);
                $pdf->Output('F', $pdfPath);

                $mail->send(
                    $payment['email'],
                    $payment['full_name'],
                    'Payment Receipt',
                    'Dear ' . Response::e($payment['full_name']) . ',<br><br>Please find attached your payment receipt for '
                        . Response::e($paymentService->monthLabel($payment['payment_month'])) . '.<br><br>Thank you.',
                    $pdfPath
                );

                Response::flash('success', 'Receipt has been generated and sent to ' . $payment['email'] . '.');
                Response::redirect('owner_payments.php?filter_month=' . urlencode($postMonth));
            } catch (Throwable $e) {
                Validator::addError('Email', 'The receipt could not be sent. Check mail configuration and try again.');
            } finally {
                if (is_file($pdfPath)) {
                    unlink($pdfPath);
                }
            }
        }
    }

    Response::flash('error', Validator::firstError());
    Response::redirect('owner_payments.php?filter_month=' . urlencode($postMonth));
}

$ownersNotPaid = $db->fetchAll(
    "SELECT u.id AS owner_id, u.full_name, u.email
     FROM users u
     LEFT JOIN payments p ON u.id = p.user_id AND p.payment_month = ? AND p.status = 'Paid'
     WHERE u.user_type = 'owner' AND p.payment_id IS NULL
     ORDER BY u.full_name",
    's',
    $filterMonth
);

$ownersPaid = $db->fetchAll(
    "SELECT p.payment_id, u.full_name, u.email, p.amount_paid, p.payment_date
     FROM payments p
     JOIN users u ON p.user_id = u.id
     WHERE p.payment_month = ? AND p.status = 'Paid'
     ORDER BY u.full_name",
    's',
    $filterMonth
);

$flashes = Response::consumeFlashes();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Payments - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('img/apartment2.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            display: flex;
            height: 100vh;
            color: #e9599a;
            backdrop-filter: blur(4px); 
        }

        .container {
            max-width: 800px; 
            margin: 0 auto;
            padding: 20px; 
        }

        header { 
            background-color: #0d47a1; 
            color: white; 
            padding: 10px 0; 
            text-align: center; 
        }

        header h1 { 
            margin: 0; 
        }

        .owner-payments { 
            background-color: #fff; 
            padding: 20px; 
            border-radius: 5px; 
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); 
            margin-top: 20px; 
        }

        .owner-payments h2 { 
            margin-top: 0; 
        }

        table { 
            width: 100%;
            border-collapse: collapse; 
        }

        table th, table td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
        }

        table th { 
            background-color: #e9599a; 
            color: white; 
        }
        
        .sidebar {
            width: 250px;
            background-color: #e9599a;
            color: #fff;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100%;
            padding-top: 20px;
        }

        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            transition: background-color 0.3s;
        }

        .sidebar a:hover {
            background-color: #f5e5ab;
        }

        .sidebar .logo {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.5em;
            font-weight: bold;
        }

        main {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
            background-color: #ebe0ba00;
        }

        header {
            background-color: #0d47a1;
            color: #fff;
            padding: 10px 0;
            text-align: center;
            margin-bottom: 20px;
        }

        header h1 {
            margin: 0;
        }

        .content {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .content h2 {
            font-size: 2em;
            margin-bottom: 10px;
            color: #ffe37f;
        }

        .box {
            background-color: #f5e5ab;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 20px;
            width: 50%;
            text-align: left;
        }

        .box h3 {
            margin-top: 0;
            color: #e9599a;
        }

        .box p {
            margin: 0;
        }

        footer {
            background-color: #333;
            color: #fff;
            text-align: center;
            padding: 10px 0;
            position: fixed;
            bottom: 0;
            width: calc(100% - 250px);
            left: 250px;
        }

        
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="maintenance_reports.php">View Maintenance Reports</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Manage Notices</a>
        <a href="logout.php">Logout</a>
    </div>

    <main>
        <div class="container">
            <?php foreach ($flashes as $flash): ?>
                <div class="form-container">
                    <p class="<?php echo Response::e($flash['type']); ?>"><?php echo Response::e($flash['message']); ?></p>
                </div>
            <?php endforeach; ?>

            <div class="owner-payments">
                <h2>Owner Payments Overview</h2>
                <form method="get" action="owner_payments.php">
                    <label for="filter_month">Select Month:</label>
                    <select name="filter_month" id="filter_month">
                        <?php foreach ($monthOptions as $value => $label): ?>
                            <option value="<?php echo Response::e($value); ?>" <?php echo $filterMonth === (string) $value ? 'selected' : ''; ?>>
                                <?php echo Response::e($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Filter</button>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>Owner Name</th>
                            <th>Total Due (RM)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($ownersNotPaid): ?>
                            <?php foreach ($ownersNotPaid as $owner): ?>
                                <tr>
                                    <td><?php echo Response::e($owner['full_name']); ?></td>
                                    <td><?php echo Response::e(number_format(PaymentService::AMOUNT, 2)); ?></td>
                                    <td>
                                        <form method="post" action="owner_payments.php">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="action" value="send_reminder">
                                            <input type="hidden" name="filter_month" value="<?php echo Response::e($filterMonth); ?>">
                                            <input type="hidden" name="owner_id" value="<?php echo Response::e($owner['owner_id']); ?>">
                                            <button type="submit">Send Reminder</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3">No unpaid owners for the selected month.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <a href="admin_payments.php" class="button">View Pending Payment</a>
            </div>

            <div class="owner-payments">
                <h2>Payments Made Overview</h2>

                <table>
                    <thead>
                        <tr>
                            <th>Owner Name</th>
                            <th>Total Paid (RM)</th>
                            <th>Payment Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($ownersPaid): ?>
                            <?php foreach ($ownersPaid as $owner): ?>
                                <tr>
                                    <td><?php echo Response::e($owner['full_name']); ?></td>
                                    <td><?php echo Response::e(number_format((float) $owner['amount_paid'], 2)); ?></td>
                                    <td><?php echo Response::e($owner['payment_date']); ?></td>
                                    <td>
                                        <form method="post" action="owner_payments.php">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="action" value="generate_receipt">
                                            <input type="hidden" name="filter_month" value="<?php echo Response::e($filterMonth); ?>">
                                            <input type="hidden" name="payment_id" value="<?php echo Response::e($owner['payment_id']); ?>">
                                            <button type="submit">Generate Receipt</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">No payments found for the selected month.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
