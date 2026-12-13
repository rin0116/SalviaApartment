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
    <style>
        :root{--pink:#e9599a;--pink-dark:#c2185b;--pink-deep:#ad1457;--pink-bg:#fdf1f6;--pink-line:#f3c3d8;--pink-soft:#fce4ef;--cream:#f5e5ab;--ink:#3d2430;--muted:#96607a;}
        *{box-sizing:border-box}
        body{margin:0;font-family:Arial,sans-serif;background:var(--pink-bg);color:var(--ink);min-height:100vh;display:flex}
        .sidebar{width:250px;flex:0 0 250px;background:linear-gradient(180deg,var(--pink-dark),var(--pink));color:#fff;position:fixed;top:0;bottom:0;left:0;display:flex;flex-direction:column;padding:22px 0;overflow-y:auto;box-shadow:2px 0 18px rgba(194,24,91,.22)}
        .sidebar .logo{text-align:center;font-size:1.25rem;font-weight:700;padding:0 14px 18px;margin-bottom:10px;border-bottom:1px solid rgba(255,255,255,.25)}
        .sidebar a{color:#fff;text-decoration:none;padding:12px 22px;display:block;font-weight:600;font-size:.92rem;border-left:4px solid transparent;transition:background .2s}
        .sidebar a:hover{background:rgba(255,255,255,.18)}
        .sidebar a.active{background:rgba(255,255,255,.24);border-left-color:#fff}
        .main{margin-left:250px;width:calc(100% - 250px);padding:28px 32px 60px}
        .eyebrow{color:var(--pink);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px}
        h1{margin:0 0 6px;color:var(--pink-dark);font-size:30px}
        .sub{color:var(--muted);margin:0 0 22px}
        .flash{background:var(--pink-soft);color:var(--pink-deep);border-left:4px solid var(--pink);border-radius:9px;padding:12px 15px;margin-bottom:14px;font-weight:600}
        .flash.error,.flash.error p{color:#b3261e;background:#fdecea;border-left-color:#b3261e}
        .card{background:#fff;border:1px solid var(--pink-line);border-radius:16px;box-shadow:0 8px 24px rgba(194,24,91,.10);padding:24px;margin-bottom:22px}
        .card h2{margin:0 0 16px;color:var(--pink-dark);font-size:20px}
        .toolbar{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:18px}
        .toolbar label{display:block;font-size:13px;font-weight:700;color:#7a2348;margin-bottom:6px}
        select{padding:10px 12px;border:1px solid #e9a9c6;border-radius:10px;font-size:14px;font-family:inherit;background:#fff}
        select:focus{outline:none;border-color:var(--pink);box-shadow:0 0 0 3px rgba(233,89,154,.18)}
        .btn{display:inline-block;background:var(--pink);color:#fff;border:none;border-radius:10px;padding:10px 16px;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none}
        .btn:hover{background:var(--pink-dark)}
        .btn-ghost{background:var(--pink-soft);color:var(--pink-deep);border:1px solid var(--pink-line)}
        .btn-ghost:hover{background:#fbd6e6}
        .btn-sm{padding:8px 13px;font-size:13px;border-radius:8px}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{padding:11px 12px;text-align:left;border-bottom:1px solid var(--pink-line);white-space:nowrap}
        th{background:var(--cream);color:#7a2348;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        tr:hover td{background:#fff5f9}
        .empty-row td{text-align:center;color:var(--muted);padding:18px}
        .actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .actions form{margin:0}
        .card-cta{margin-top:16px}
        @media (max-width:900px){.sidebar{position:static;width:auto;flex:0 0 auto;flex-direction:row;flex-wrap:wrap;padding:10px}.sidebar .logo{width:100%;border:none;margin:0;padding:8px}.sidebar a{padding:10px 14px;border-left:none;border-radius:8px}body{display:block}.main{margin-left:0;width:auto;padding:20px 16px 48px}}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">AMS Admin</div>
        <?php require __DIR__ . '/app/Views/admin/sidebar.php'; ?>
    </aside>

    <main class="main">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>">
                <?php echo Response::e($flash['message']); ?>
            </div>
        <?php endforeach; ?>

        <div class="eyebrow">Administration · Payments</div>
        <h1>Owner Payments Overview</h1>
        <p class="sub">Track monthly dues, send reminders, and issue receipts.</p>

        <section class="card">
            <form method="get" action="owner_payments.php" class="toolbar">
                <div>
                    <label for="filter_month">Select Month</label>
                    <select name="filter_month" id="filter_month">
                        <?php foreach ($monthOptions as $value => $label): ?>
                            <option value="<?php echo Response::e($value); ?>" <?php echo $filterMonth === (string) $value ? 'selected' : ''; ?>>
                                <?php echo Response::e($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-ghost">Filter</button>
            </form>

            <div class="table-wrap">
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
                                        <div class="actions">
                                            <form method="post" action="owner_payments.php">
                                                <?php echo Csrf::field(); ?>
                                                <input type="hidden" name="action" value="send_reminder">
                                                <input type="hidden" name="filter_month" value="<?php echo Response::e($filterMonth); ?>">
                                                <input type="hidden" name="owner_id" value="<?php echo Response::e($owner['owner_id']); ?>">
                                                <button type="submit" class="btn btn-sm">Send Reminder</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="3">No unpaid owners for the selected month.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-cta">
                <a href="admin_payments.php" class="btn btn-ghost">View Pending Payment</a>
            </div>
        </section>

        <section class="card">
            <h2>Payments Made Overview</h2>
            <div class="table-wrap">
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
                                        <div class="actions">
                                            <form method="post" action="owner_payments.php">
                                                <?php echo Csrf::field(); ?>
                                                <input type="hidden" name="action" value="generate_receipt">
                                                <input type="hidden" name="filter_month" value="<?php echo Response::e($filterMonth); ?>">
                                                <input type="hidden" name="payment_id" value="<?php echo Response::e($owner['payment_id']); ?>">
                                                <button type="submit" class="btn btn-sm">Generate Receipt</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="4">No payments found for the selected month.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
