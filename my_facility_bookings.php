<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$service = new FacilityService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    try {
        if ($action !== 'cancel') {
            throw new InvalidArgumentException('Select a valid action.');
        }

        $service->cancelReservation($bookingId, Auth::id(), $_POST['cancellation_reason'] ?? '');
        Response::flash('success', 'Reservation cancelled successfully.');
    } catch (Throwable $e) {
        Response::flash('error', $e->getMessage());
    }

    Response::redirect('my_facility_bookings.php');
}

$flashes = Response::consumeFlashes();
$bookings = $service->myBookings(Auth::id());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Facility Reservations - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/facility.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <h1>Facility Booking</h1>
            <nav>
                <ul>
                    <li><a href="owner_dashboard.php">Dashboard</a></li>
                    <li><a href="facilities.php">Book a Facility</a></li>
                    <li><a class="active" href="my_facility_bookings.php">My Reservations</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash<?php echo $flash['type'] === 'error' ? ' error' : ''; ?>"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <div class="page-head">
            <div>
                <h2 class="page-title">My facility reservations</h2>
                <p class="page-subtitle">Refresh this page to check the latest reservation status, review admin remarks, and cancel reservations when the facility policy allows.</p>
            </div>
            <a class="btn" href="facilities.php">New Reservation</a>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="empty">
                <p>You have not made any facility reservations yet.</p>
                <p><a href="facilities.php">Browse facilities and make your first reservation</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <?php
                $status = $booking['status'];
                $statusSlug = strtolower($status);
                $cancelCheck = $service->canOwnerCancel($booking);
                ?>
                <section class="card reservation-card" id="reservation-<?php echo (int) $booking['id']; ?>">
                    <div class="reservation-head">
                        <h2><?php echo Response::e($booking['facility_name']); ?></h2>
                        <span class="badge badge-<?php echo Response::e($statusSlug); ?>"><?php echo Response::e($status); ?></span>
                    </div>

                    <div class="meta-grid">
                        <div><strong>Date:</strong> <?php echo Response::e(date('D, M d, Y', strtotime($booking['booking_date']))); ?></div>
                        <div><strong>Time:</strong> <?php echo Response::e($service->timeLabel($booking['start_time']) . ' - ' . $service->timeLabel($booking['end_time'])); ?></div>
                        <div><strong>Attendees:</strong> <?php echo Response::e($booking['guests'] !== null ? $booking['guests'] : 'Not specified'); ?></div>
                        <div><strong>Requested on:</strong> <?php echo Response::e($booking['created_at']); ?></div>
                        <div><strong>Last update:</strong> <?php echo Response::e(!empty($booking['updated_at']) ? $booking['updated_at'] : 'No updates yet'); ?></div>
                    </div>

                    <?php if (!empty($booking['notes'])): ?>
                        <div class="note-block"><strong>Your notes:</strong><br><?php echo Response::e($booking['notes']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($booking['decision_remarks'])): ?>
                        <div class="note-block"><strong>Admin remarks:</strong><br><?php echo Response::e($booking['decision_remarks']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($booking['cancellation_reason'])): ?>
                        <div class="note-block"><strong>Cancellation reason:</strong><br><?php echo Response::e($booking['cancellation_reason']); ?></div>
                    <?php endif; ?>

                    <?php if (in_array($status, ['Pending', 'Approved'], true)): ?>
                        <?php if ($cancelCheck['allowed']): ?>
                            <form method="post" action="my_facility_bookings.php" class="inline-form" onsubmit="return confirm('Cancel this reservation?');">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
                                <h3>Cancel this reservation</h3>
                                <label for="cancel-reason-<?php echo (int) $booking['id']; ?>">Reason (optional)</label>
                                <textarea id="cancel-reason-<?php echo (int) $booking['id']; ?>" name="cancellation_reason" maxlength="1000" placeholder="Let the admin know why you are cancelling"></textarea>
                                <div class="form-actions">
                                    <button type="submit" class="btn-danger">Cancel Reservation</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="help"><?php echo Response::e($cancelCheck['reason']); ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
