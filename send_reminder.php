<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$paymentService = new PaymentService($db);
$mail = new MailService();

Csrf::requireValid();
Validator::reset();

$ownerId = Validator::int($_POST['owner_id'] ?? '', 'Owner');
$month = Validator::required($_POST['filter_month'] ?? '', 'Payment month');

if (!$paymentService->isValidMonth($month)) {
    Validator::addError('Payment month', 'Select a valid payment month.');
}

$owner = $ownerId ? $db->fetchOne(
    "SELECT id, full_name, email FROM users WHERE id = ? AND user_type = 'owner'",
    'i',
    $ownerId
) : null;

if (!$owner) {
    Validator::addError('Owner', 'Owner not found.');
}

if (!Validator::hasErrors()) {
    try {
        $mail->send(
            $owner['email'],
            $owner['full_name'],
            'Payment Reminder',
            'Dear ' . Response::e($owner['full_name']) . ',<br><br>This is a reminder that your payment for '
                . Response::e($paymentService->monthLabel($month)) . ' is due.<br><br>Thank you.'
        );

        Response::flash('success', 'Reminder email sent successfully to ' . $owner['full_name'] . '.');
    } catch (Throwable $e) {
        Response::flash('error', 'The reminder could not be sent. Check mail configuration and try again.');
    }
} else {
    Response::flash('error', Validator::firstError());
}

Response::redirect('owner_payments.php?filter_month=' . urlencode($month));
