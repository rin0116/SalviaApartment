<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$service = new FacilityService();
$flashes = Response::consumeFlashes();
$facilities = $service->facilities(true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Facility - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/facility.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <h1>Facility Booking</h1>
            <nav>
                <ul>
                    <li><a href="owner_dashboard.php">Dashboard</a></li>
                    <li><a class="active" href="facilities.php">Book a Facility</a></li>
                    <li><a href="my_facility_bookings.php">My Reservations</a></li>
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
                <h2 class="page-title">Reserve an apartment facility</h2>
                <p class="page-subtitle">Choose a facility, check the available hourly slots, and submit a reservation for admin approval.</p>
            </div>
            <a class="btn btn-secondary" href="my_facility_bookings.php">View My Reservations</a>
        </div>

        <?php if (empty($facilities)): ?>
            <div class="empty">
                <p>No active facilities are available for booking right now.</p>
            </div>
        <?php else: ?>
            <div class="facility-grid">
                <?php foreach ($facilities as $facility): ?>
                    <section class="facility-card">
                        <h2><?php echo Response::e($facility['name']); ?></h2>
                        <p><?php echo Response::e(!empty($facility['description']) ? $facility['description'] : 'No description provided.'); ?></p>

                        <div class="facility-facts">
                            <div><strong>Operating hours:</strong> <?php echo Response::e($service->timeLabel($facility['opening_time']) . ' - ' . $service->timeLabel($facility['closing_time'])); ?></div>
                            <div><strong>Booking slot:</strong> <?php echo Response::e($service->durationLabel($facility['slot_duration_minutes'])); ?></div>
                            <div><strong>Maximum stay:</strong> <?php echo Response::e($service->durationLabel($facility['max_duration_minutes'])); ?></div>
                            <div><strong>Capacity:</strong> <?php echo $facility['capacity'] !== null ? Response::e($facility['capacity']) . ' attendees' : 'No fixed limit'; ?></div>
                        </div>

                        <?php if (!empty($facility['booking_rules'])): ?>
                            <div class="facility-rules"><strong>Booking rules:</strong><br><?php echo Response::e($facility['booking_rules']); ?></div>
                        <?php endif; ?>

                        <p class="help"><?php echo Response::e($service->cancellationPolicy($facility)); ?></p>

                        <div class="facility-actions">
                            <a class="btn" href="facility_reserve.php?facility_id=<?php echo (int) $facility['id']; ?>">Reserve Facility</a>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
