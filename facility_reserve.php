<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$service = new FacilityService();
$flashes = Response::consumeFlashes();
$facilityId = (int) ($_GET['facility_id'] ?? $_POST['facility_id'] ?? 0);
$facility = $service->facility($facilityId);
$facilityAvailable = $facility && !empty($facility['is_active']);

$error = '';
$checked = false;
$available = false;
$availabilityMessage = '';
$selectedDate = trim((string) ($_POST['booking_date'] ?? $_GET['booking_date'] ?? date('Y-m-d')));
$selectedStart = trim((string) ($_POST['start_time'] ?? $_GET['start_time'] ?? ''));
$selectedDuration = (int) ($_POST['duration_minutes'] ?? $_GET['duration_minutes'] ?? 0);
$guestsInput = trim((string) ($_POST['guests'] ?? $_GET['guests'] ?? ''));
$notes = trim((string) ($_POST['notes'] ?? ''));

if ($facilityAvailable && $_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = $_POST['action'] ?? 'check';

    try {
        $date = $service->parseDate($selectedDate);
        $start = $service->parseTime($selectedStart, 'start time');
        $end = $service->calculateEndTime($start, $selectedDuration);

        if ($action === 'book') {
            $service->createReservation($facilityId, Auth::id(), $date, $start, $end, $notes, $guestsInput);
            Response::flash('success', 'Reservation request submitted. You will see it in My Reservations while it waits for admin approval.');
            Response::redirect('my_facility_bookings.php');
        }

        $service->checkAvailability($facilityId, $date, $start, $end, $guestsInput);
        $checked = true;
        $available = true;
        $selectedDate = $date;
        $selectedStart = $start;
        $availabilityMessage = 'Available from ' . $service->timeLabel($start) . ' to ' . $service->timeLabel($end) . '. Confirm below to submit your request.';
    } catch (Throwable $e) {
        $checked = true;
        $available = false;
        $error = $e->getMessage();
        $availabilityMessage = $e->getMessage();
    }
}

$slotDate = date('Y-m-d');

if ($facilityAvailable) {
    try {
        $slotDate = $service->parseDate($selectedDate);
    } catch (InvalidArgumentException $e) {
        $slotDate = date('Y-m-d');
        $selectedDate = $slotDate;
    }

    $slots = $service->availableSlots($facilityId, $slotDate);
    $durationOptions = $service->durationOptions($facility);

    if ($selectedDuration <= 0 && !empty($durationOptions)) {
        $durationKeys = array_keys($durationOptions);
        $selectedDuration = (int) $durationKeys[0];
    }

    if ($selectedStart !== '') {
        try {
            $selectedStart = $service->parseTime($selectedStart, 'start time');
        } catch (InvalidArgumentException $e) {
            $selectedStart = '';
        }
    }

    if ($selectedStart === '') {
        foreach ($slots as $slot) {
            if ($slot['available']) {
                $selectedStart = $slot['start'];
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve Facility - Salvia Apartment Management System</title>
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

        <?php if (!$facilityAvailable): ?>
            <div class="empty">
                <h2 class="page-title">Facility unavailable</h2>
                <p>This facility does not exist or is not currently open for booking.</p>
                <p><a class="btn" href="facilities.php">Browse available facilities</a></p>
            </div>
        <?php else: ?>
            <div class="page-head">
                <div>
                    <h2 class="page-title"><?php echo Response::e($facility['name']); ?></h2>
                    <p class="page-subtitle">Check availability first, then submit your reservation request. Admin approval is required.</p>
                </div>
                <a class="btn btn-ghost" href="facilities.php">Back to Facilities</a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert"><?php echo Response::e($error); ?></div>
            <?php elseif ($checked && $available): ?>
                <div class="flash success"><?php echo Response::e($availabilityMessage); ?></div>
            <?php endif; ?>

            <section class="card">
                <h2>Facility details</h2>
                <div class="meta-grid">
                    <div><strong>Operating hours:</strong> <?php echo Response::e($service->timeLabel($facility['opening_time']) . ' - ' . $service->timeLabel($facility['closing_time'])); ?></div>
                    <div><strong>Booking slot:</strong> <?php echo Response::e($service->durationLabel($facility['slot_duration_minutes'])); ?></div>
                    <div><strong>Maximum stay:</strong> <?php echo Response::e($service->durationLabel($facility['max_duration_minutes'])); ?></div>
                    <div><strong>Capacity:</strong> <?php echo $facility['capacity'] !== null ? Response::e($facility['capacity']) . ' attendees' : 'No fixed limit'; ?></div>
                </div>
                <?php if (!empty($facility['description'])): ?>
                    <p><?php echo Response::e($facility['description']); ?></p>
                <?php endif; ?>
                <?php if (!empty($facility['booking_rules'])): ?>
                    <div class="note-block"><strong>Booking rules:</strong><br><?php echo Response::e($facility['booking_rules']); ?></div>
                <?php endif; ?>
                <p class="help"><?php echo Response::e($service->cancellationPolicy($facility)); ?></p>
            </section>

            <section class="card">
                <h2>Check available slots</h2>
                <form method="get" action="facility_reserve.php" class="form-grid">
                    <input type="hidden" name="facility_id" value="<?php echo (int) $facilityId; ?>">
                    <div>
                        <label for="slot_date">Booking date</label>
                        <input type="date" id="slot_date" name="booking_date" min="<?php echo Response::e(date('Y-m-d')); ?>" value="<?php echo Response::e($slotDate); ?>" onchange="this.form.submit()">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-secondary">Show Slots</button>
                    </div>
                </form>

                <div class="slot-grid">
                    <?php if (empty($slots)): ?>
                        <p class="text-muted">No slots are available for this date.</p>
                    <?php else: ?>
                        <?php foreach ($slots as $slot): ?>
                            <div class="slot slot-<?php echo Response::e($slot['state']); ?>">
                                <?php echo Response::e($slot['label']); ?><br>
                                <small>
                                    <?php
                                    if ($slot['state'] === 'booked') {
                                        echo 'Booked';
                                    } elseif ($slot['state'] === 'past') {
                                        echo 'Unavailable';
                                    } else {
                                        echo 'Available';
                                    }
                                    ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card">
                <h2>Reservation request</h2>
                <form method="post" action="facility_reserve.php">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="facility_id" value="<?php echo (int) $facilityId; ?>">

                    <div class="form-grid">
                        <div>
                            <label for="booking_date">Booking date</label>
                            <input type="date" id="booking_date" name="booking_date" min="<?php echo Response::e(date('Y-m-d')); ?>" value="<?php echo Response::e($selectedDate); ?>" required>
                        </div>

                        <div>
                            <label for="start_time">Start time</label>
                            <select id="start_time" name="start_time" required>
                                <option value="">Select start time</option>
                                <?php foreach ($slots as $slot): ?>
                                    <?php
                                    $suffix = '';
                                    if ($slot['state'] === 'booked') {
                                        $suffix = ' - Booked';
                                    } elseif ($slot['state'] === 'past') {
                                        $suffix = ' - Unavailable';
                                    }
                                    ?>
                                    <option value="<?php echo Response::e($slot['start']); ?>" <?php echo $slot['start'] === $selectedStart ? 'selected' : ''; ?>>
                                        <?php echo Response::e($slot['label'] . $suffix); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="duration_minutes">Duration</label>
                            <select id="duration_minutes" name="duration_minutes" required>
                                <?php foreach ($durationOptions as $minutes => $label): ?>
                                    <option value="<?php echo (int) $minutes; ?>" <?php echo (int) $minutes === $selectedDuration ? 'selected' : ''; ?>><?php echo Response::e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="guests">Number of attendees<?php echo $facility['capacity'] === null ? ' (optional)' : ''; ?></label>
                            <input type="number" id="guests" name="guests" min="1" <?php echo $facility['capacity'] !== null ? 'max="' . (int) $facility['capacity'] . '"' : ''; ?> value="<?php echo Response::e($guestsInput); ?>" <?php echo $facility['capacity'] !== null && (int) $facility['capacity'] > 0 ? 'required' : ''; ?>>
                            <?php if ($facility['capacity'] !== null): ?>
                                <span class="help">Maximum <?php echo (int) $facility['capacity']; ?> attendees.</span>
                            <?php endif; ?>
                        </div>

                        <div class="full">
                            <label for="notes">Notes for the admin (optional)</label>
                            <textarea id="notes" name="notes" maxlength="1000" placeholder="Purpose of booking or special requests"><?php echo Response::e($notes); ?></textarea>
                        </div>
                    </div>

                    <p class="help">Availability is checked again when you submit. Pending and approved reservations hold the slot.</p>

                    <div class="form-actions">
                        <button type="submit" name="action" value="check" class="btn-secondary">Check Availability</button>
                        <button type="submit" name="action" value="book">Submit Reservation</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
