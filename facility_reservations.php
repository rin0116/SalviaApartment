<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$service = new FacilityService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $remarks = $_POST['remarks'] ?? '';

    try {
        if ($action === 'approve') {
            $service->approveBooking($bookingId, Auth::id(), $remarks);
            Response::flash('success', 'Reservation approved successfully.');
        } elseif ($action === 'reject') {
            $service->rejectBooking($bookingId, Auth::id(), $remarks);
            Response::flash('success', 'Reservation rejected successfully.');
        } else {
            throw new InvalidArgumentException('Select a valid action.');
        }
    } catch (Throwable $e) {
        Response::flash('error', $e->getMessage());
    }

    Response::redirect('facility_reservations.php');
}

$flashes = Response::consumeFlashes();
$statusFilter = trim((string) ($_GET['status'] ?? 'All'));
$allowedFilters = array_merge(['All'], FacilityService::STATUSES);

if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'All';
}

$allReservations = $service->allBookings(null);
$reservations = $service->allBookings($statusFilter === 'All' ? null : $statusFilter);
$counts = array_fill_keys(FacilityService::STATUSES, 0);

foreach ($allReservations as $reservation) {
    if (isset($counts[$reservation['status']])) {
        $counts[$reservation['status']]++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facility Reservations - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/facility.css">
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="maintenance_reports.php">View Maintenance Reports</a>
        <a href="manage_facilities.php">Manage Facilities</a>
        <a class="active" href="facility_reservations.php">Facility Reservations</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Update Notices</a>
        <a href="staff_management.php">Manage Staff</a>
        <a href="logout.php">Logout</a>
    </aside>

    <main class="admin-main">
        <div class="page-head">
            <div>
                <h1 class="page-title">Facility Reservations</h1>
                <p class="page-subtitle">Approve or reject owner requests. Pending and approved reservations hold their time slot.</p>
            </div>
            <a class="btn btn-secondary" href="manage_facilities.php">Manage Facilities</a>
        </div>

        <?php foreach ($flashes as $flash): ?>
            <div class="flash<?php echo $flash['type'] === 'error' ? ' error' : ''; ?>"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <div class="stat-row">
            <?php foreach (FacilityService::STATUSES as $status): ?>
                <div class="stat">
                    <span><?php echo Response::e($status); ?></span>
                    <strong><?php echo (int) $counts[$status]; ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="filter-tabs">
            <a class="<?php echo $statusFilter === 'All' ? 'active' : ''; ?>" href="facility_reservations.php?status=All">All (<?php echo count($allReservations); ?>)</a>
            <?php foreach (FacilityService::STATUSES as $status): ?>
                <a class="<?php echo $statusFilter === $status ? 'active' : ''; ?>" href="facility_reservations.php?status=<?php echo Response::e($status); ?>"><?php echo Response::e($status); ?> (<?php echo (int) $counts[$status]; ?>)</a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($reservations)): ?>
            <div class="empty">
                <p>No reservations found for this filter.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reservations as $reservation): ?>
                <?php
                $status = $reservation['status'];
                $statusSlug = strtolower($status);
                ?>
                <section class="card reservation-card">
                    <div class="reservation-head">
                        <h2><?php echo Response::e($reservation['facility_name']); ?></h2>
                        <span class="badge badge-<?php echo Response::e($statusSlug); ?>"><?php echo Response::e($status); ?></span>
                        <span class="text-muted">Reservation #<?php echo (int) $reservation['id']; ?></span>
                    </div>

                    <div class="meta-grid">
                        <div><strong>Owner:</strong> <?php echo Response::e($reservation['owner_name']); ?></div>
                        <div><strong>House unit:</strong> <?php echo Response::e($reservation['owner_unit']); ?></div>
                        <div><strong>Date:</strong> <?php echo Response::e(date('D, M d, Y', strtotime($reservation['booking_date']))); ?></div>
                        <div><strong>Time:</strong> <?php echo Response::e($service->timeLabel($reservation['start_time']) . ' - ' . $service->timeLabel($reservation['end_time'])); ?></div>
                        <div><strong>Attendees:</strong> <?php echo Response::e($reservation['guests'] !== null ? $reservation['guests'] : 'Not specified'); ?></div>
                        <div><strong>Requested:</strong> <?php echo Response::e($reservation['created_at']); ?></div>
                        <?php if (!empty($reservation['decided_by_name'])): ?>
                            <div><strong>Decided by:</strong> <?php echo Response::e($reservation['decided_by_name']); ?></div>
                            <div><strong>Decided at:</strong> <?php echo Response::e($reservation['decided_at']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($reservation['cancelled_at'])): ?>
                            <div><strong>Cancelled by:</strong> <?php echo Response::e($reservation['cancelled_by_name'] ?: 'Owner'); ?></div>
                            <div><strong>Cancelled at:</strong> <?php echo Response::e($reservation['cancelled_at']); ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($reservation['notes'])): ?>
                        <div class="note-block"><strong>Owner notes:</strong><br><?php echo Response::e($reservation['notes']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($reservation['decision_remarks'])): ?>
                        <div class="note-block"><strong>Decision remarks:</strong><br><?php echo Response::e($reservation['decision_remarks']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($reservation['cancellation_reason'])): ?>
                        <div class="note-block"><strong>Cancellation reason:</strong><br><?php echo Response::e($reservation['cancellation_reason']); ?></div>
                    <?php endif; ?>

                    <?php if ($status === 'Pending'): ?>
                        <div class="decision-grid">
                            <form method="post" action="facility_reservations.php" class="inline-form">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="booking_id" value="<?php echo (int) $reservation['id']; ?>">
                                <h3>Approve reservation</h3>
                                <label for="approve-remarks-<?php echo (int) $reservation['id']; ?>">Remarks (optional)</label>
                                <textarea id="approve-remarks-<?php echo (int) $reservation['id']; ?>" name="remarks" maxlength="1000" placeholder="Optional note for the owner"></textarea>
                                <div class="form-actions">
                                    <button type="submit">Approve</button>
                                </div>
                            </form>

                            <form method="post" action="facility_reservations.php" class="inline-form">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="booking_id" value="<?php echo (int) $reservation['id']; ?>">
                                <h3>Reject reservation</h3>
                                <label for="reject-remarks-<?php echo (int) $reservation['id']; ?>">Reason for rejection</label>
                                <textarea id="reject-remarks-<?php echo (int) $reservation['id']; ?>" name="remarks" maxlength="1000" placeholder="Tell the owner why this request cannot be approved" required></textarea>
                                <div class="form-actions">
                                    <button type="submit" class="btn-danger">Reject</button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
