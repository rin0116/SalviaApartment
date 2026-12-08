<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$paymentService = new PaymentService($db);
$flashes = Response::consumeFlashes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $paymentId = Validator::int($_POST['payment_id'] ?? '', 'Payment');
    $action = Validator::in($_POST['action'] ?? '', ['mark_paid', 'reject_payment'], 'Action');

    if (!Validator::hasErrors()) {
        $payment = $db->fetchOne("SELECT payment_id FROM payments WHERE payment_id = ? AND status = 'Pending'", 'i', $paymentId);

        if (!$payment) {
            Validator::addError('Payment', 'Pending payment not found.');
        } else {
            try {
                if ($action === 'mark_paid') {
                    $db->execute("UPDATE payments SET status = 'Paid', payment_date = CURDATE() WHERE payment_id = ?", 'i', $paymentId);
                    Response::flash('success', 'Payment marked as Paid successfully.');
                } else {
                    $db->execute("UPDATE payments SET status = 'Rejected' WHERE payment_id = ?", 'i', $paymentId);
                    Response::flash('success', 'Payment rejected successfully.');
                }

                Response::redirect('admin_payments.php');
            } catch (Throwable $e) {
                Validator::addError('Payment', 'The payment could not be updated. Please try again.');
            }
        }
    }

    Response::flash('error', Validator::firstError());
    Response::redirect('admin_payments.php');
}

$pendingPayments = $db->fetchAll(
    "SELECT p.*, u.full_name
     FROM payments p
     JOIN users u ON p.user_id = u.id
     WHERE p.status = 'Pending'
     ORDER BY p.payment_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Payments - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/admin.css">
    <!-- Your CSS styles -->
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
            background-color: rgba(235, 224, 186, 0.5); /* Adjust background color and opacity */
            min-height: 100vh;
            display: flex;
            justify-content: center; /* Center horizontally */
            align-items: center; /* Center vertically */
        }

        header {
            background-color: #0d47a1;
            color: #fff;
            padding: 10px 0;
            text-align: center;
            margin-bottom: 20px;
            width: 100%; /* Full width header */
        }

        .content {
            width: 100%; /* Full width content */
            max-width: 800px; /* Limit content width for better readability */
        }

        .card {
            background-color: #f5e5ab;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 20px;
            width: 100%;
            text-align: left;
            overflow-x: auto; /* Enable horizontal scroll if necessary */
        }

        .card h2 {
            margin-top: 0;
            color: #e9599a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        table th, table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }

        th {
            background-color: #e9599a;
            color: white;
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

        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #e9599a;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .button:hover {
            background-color: #109425;
        }

        .receipt-link {
            margin-right: 10px;
        }

        .card table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            margin-bottom: 20px;
            table-layout: fixed; /* Fix table layout */
        }

        .card table th,
        .card table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
            word-wrap: break-word; /* Ensure long content wraps within cells */
        }
    </style>
</head>
<body>
    <!-- Your HTML content -->
    <div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="maintenance_reports.php">View Maintenance Reports</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Manage Notices</a>
        <a href="logout.php">Logout</a>
    </div>

    <main>
        <div class="content">
            <div class="card">
                <?php foreach ($flashes as $flash): ?>
                    <div class="<?php echo Response::e($flash['type']); ?>-message"><?php echo Response::e($flash['message']); ?></div>
                <?php endforeach; ?>

                <h2>Pending Payments</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>User Name</th>
                            <th>Amount Paid (RM)</th>
                            <th>Payment Month</th>
                            <th>Payment Date</th>
                            <th>Status</th>
                            <th>Action</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pendingPayments): ?>
                            <?php foreach ($pendingPayments as $payment): ?>
                                <tr>
                                    <td><?php echo Response::e($payment['payment_id']); ?></td>
                                    <td><?php echo Response::e($payment['full_name']); ?></td>
                                    <td><?php echo Response::e(number_format((float) $payment['amount_paid'], 2)); ?></td>
                                    <td><?php echo Response::e($payment['payment_month']); ?></td>
                                    <td><?php echo Response::e($payment['payment_date']); ?></td>
                                    <td><?php echo Response::e($payment['status']); ?></td>
                                    <td>
                                        <form method="post" action="admin_payments.php">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="payment_id" value="<?php echo Response::e($payment['payment_id']); ?>">
                                            <input type="hidden" name="action" value="mark_paid">
                                            <button type="submit" class="button">Mark as Paid</button>
                                        </form>
                                        <form method="post" action="admin_payments.php" style="display: inline-block;">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="payment_id" value="<?php echo Response::e($payment['payment_id']); ?>">
                                            <input type="hidden" name="action" value="reject_payment">
                                            <button type="submit" class="button" style="background-color: #d9534f;">Reject Payment</button>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if (!empty($payment['receipt'])): ?>
                                            <a href="view_receipt.php?payment_id=<?php echo Response::e($payment['payment_id']); ?>" class="button receipt-link">View Receipt</a>
                                        <?php else: ?>
                                            <span>No Receipt Uploaded</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8">No pending payments found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 Salvia Apartments. All rights reserved.</p>
    </footer>
</body>
</html>
