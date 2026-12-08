<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$service = new FacilityService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = $_POST['action'] ?? 'create';

    try {
        if ($action === 'create' || $action === 'update') {
            $facilityId = $action === 'update' ? (int) ($_POST['facility_id'] ?? 0) : null;
            $service->saveFacility($_POST, $facilityId);
            Response::flash('success', $action === 'update' ? 'Facility updated successfully.' : 'Facility created successfully.');
        } elseif ($action === 'toggle') {
            $facilityId = (int) ($_POST['facility_id'] ?? 0);
            $active = !empty($_POST['active']);
            $service->setFacilityActive($facilityId, $active);
            Response::flash('success', $active ? 'Facility activated successfully.' : 'Facility deactivated successfully.');
        } elseif ($action === 'delete') {
            $service->deleteFacility((int) ($_POST['facility_id'] ?? 0));
            Response::flash('success', 'Facility deleted successfully.');
        } else {
            throw new InvalidArgumentException('Select a valid action.');
        }
    } catch (Throwable $e) {
        Response::flash('error', $e->getMessage());
    }

    Response::redirect('manage_facilities.php');
}

$flashes = Response::consumeFlashes();
$editId = (int) ($_GET['edit_id'] ?? 0);
$editFacility = $editId > 0 ? $service->facility($editId) : null;
$facilities = $service->facilities(false);

$form = [
    'name' => $editFacility['name'] ?? '',
    'description' => $editFacility['description'] ?? '',
    'booking_rules' => $editFacility['booking_rules'] ?? '',
    'opening_time' => isset($editFacility['opening_time']) ? substr($editFacility['opening_time'], 0, 5) : '08:00',
    'closing_time' => isset($editFacility['closing_time']) ? substr($editFacility['closing_time'], 0, 5) : '22:00',
    'slot_duration_minutes' => $editFacility['slot_duration_minutes'] ?? 60,
    'max_duration_minutes' => $editFacility['max_duration_minutes'] ?? 240,
    'capacity' => isset($editFacility['capacity']) ? $editFacility['capacity'] : '',
    'cancellation_hours' => $editFacility['cancellation_hours'] ?? 24,
    'is_active' => $editFacility ? (int) $editFacility['is_active'] : 1,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Facilities - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/facility.css">
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="maintenance_reports.php">View Maintenance Reports</a>
        <a class="active" href="manage_facilities.php">Manage Facilities</a>
        <a href="facility_reservations.php">Facility Reservations</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Update Notices</a>
        <a href="staff_management.php">Manage Staff</a>
        <a href="logout.php">Logout</a>
    </aside>

    <main class="admin-main">
        <div class="page-head">
            <div>
                <h1 class="page-title">Facility Management</h1>
                <p class="page-subtitle">Configure bookable facilities, operating hours, slot rules, and availability.</p>
            </div>
            <a class="btn btn-secondary" href="facility_reservations.php">Review Reservations</a>
        </div>

        <?php foreach ($flashes as $flash): ?>
            <div class="flash<?php echo $flash['type'] === 'error' ? ' error' : ''; ?>"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <section class="card">
            <h2><?php echo $editFacility ? 'Edit facility' : 'Add a facility'; ?></h2>
            <form method="post" action="manage_facilities.php">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="action" value="<?php echo $editFacility ? 'update' : 'create'; ?>">
                <?php if ($editFacility): ?>
                    <input type="hidden" name="facility_id" value="<?php echo (int) $editFacility['id']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="full">
                        <label for="name">Facility name</label>
                        <input type="text" id="name" name="name" maxlength="100" value="<?php echo Response::e($form['name']); ?>" required>
                    </div>

                    <div class="full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" maxlength="5000"><?php echo Response::e($form['description']); ?></textarea>
                    </div>

                    <div class="full">
                        <label for="booking_rules">Booking rules</label>
                        <textarea id="booking_rules" name="booking_rules" maxlength="5000"><?php echo Response::e($form['booking_rules']); ?></textarea>
                    </div>

                    <div>
                        <label for="opening_time">Opening time</label>
                        <input type="time" id="opening_time" name="opening_time" value="<?php echo Response::e($form['opening_time']); ?>" required>
                    </div>

                    <div>
                        <label for="closing_time">Closing time</label>
                        <input type="time" id="closing_time" name="closing_time" value="<?php echo Response::e($form['closing_time']); ?>" required>
                    </div>

                    <div>
                        <label for="slot_duration_minutes">Slot duration (minutes)</label>
                        <input type="number" id="slot_duration_minutes" name="slot_duration_minutes" min="15" max="480" step="15" value="<?php echo (int) $form['slot_duration_minutes']; ?>" required>
                    </div>

                    <div>
                        <label for="max_duration_minutes">Maximum booking (minutes)</label>
                        <input type="number" id="max_duration_minutes" name="max_duration_minutes" min="15" max="1440" step="15" value="<?php echo (int) $form['max_duration_minutes']; ?>" required>
                        <span class="help">Must not exceed the operating window.</span>
                    </div>

                    <div>
                        <label for="capacity">Capacity (optional)</label>
                        <input type="number" id="capacity" name="capacity" min="1" value="<?php echo Response::e($form['capacity']); ?>" placeholder="Leave blank for no fixed limit">
                    </div>

                    <div>
                        <label for="cancellation_hours">Cancellation notice (hours)</label>
                        <input type="number" id="cancellation_hours" name="cancellation_hours" min="0" max="720" value="<?php echo (int) $form['cancellation_hours']; ?>" required>
                        <span class="help">Approved reservations must be cancelled within this notice period.</span>
                    </div>

                    <div class="full">
                        <div class="checkbox-row">
                            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo (int) $form['is_active'] === 1 ? 'checked' : ''; ?>>
                            <label for="is_active">Active and visible to owners</label>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit"><?php echo $editFacility ? 'Update Facility' : 'Add Facility'; ?></button>
                    <?php if ($editFacility): ?>
                        <a class="btn btn-ghost" href="manage_facilities.php">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Facilities</h2>
            <?php if (empty($facilities)): ?>
                <p class="text-muted">No facilities have been configured yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Hours</th>
                                <th>Slot / Max</th>
                                <th>Capacity</th>
                                <th>Reservations</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($facilities as $facility): ?>
                                <?php
                                $isActive = (int) $facility['is_active'] === 1;
                                $bookingCount = $service->bookingCount($facility['id']);
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo Response::e($facility['name']); ?></strong>
                                        <?php if (!empty($facility['description'])): ?>
                                            <div class="text-muted"><?php echo Response::e($facility['description']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo Response::e($service->timeLabel($facility['opening_time']) . ' - ' . $service->timeLabel($facility['closing_time'])); ?></td>
                                    <td>
                                        <?php echo Response::e($service->durationLabel($facility['slot_duration_minutes'])); ?><br>
                                        <span class="text-muted">Max <?php echo Response::e($service->durationLabel($facility['max_duration_minutes'])); ?></span>
                                    </td>
                                    <td><?php echo $facility['capacity'] !== null ? Response::e($facility['capacity']) : 'No limit'; ?></td>
                                    <td><?php echo (int) $bookingCount; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $isActive ? 'approved' : 'inactive'; ?>"><?php echo $isActive ? 'Active' : 'Inactive'; ?></span>
                                    </td>
                                    <td>
                                        <div class="actions-cell">
                                            <a class="btn btn-small btn-ghost" href="manage_facilities.php?edit_id=<?php echo (int) $facility['id']; ?>">Edit</a>
                                            <form method="post" action="manage_facilities.php">
                                                <?php echo Csrf::field(); ?>
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="facility_id" value="<?php echo (int) $facility['id']; ?>">
                                                <input type="hidden" name="active" value="<?php echo $isActive ? '0' : '1'; ?>">
                                                <button type="submit" class="btn-small <?php echo $isActive ? 'btn-secondary' : ''; ?>"><?php echo $isActive ? 'Deactivate' : 'Activate'; ?></button>
                                            </form>
                                            <form method="post" action="manage_facilities.php" onsubmit="return confirm('Delete this facility? This cannot be undone.');">
                                                <?php echo Csrf::field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="facility_id" value="<?php echo (int) $facility['id']; ?>">
                                                <button type="submit" class="btn-small btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
