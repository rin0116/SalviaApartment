<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$service = new MaintenanceService();
$uploads = new UploadService();
$error = '';
$flashes = Response::consumeFlashes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $action = $_POST['action'] ?? 'create';

    try {
        if ($action === 'update_progress') {
            $requestId = Validator::int($_POST['maintenance_id'] ?? '', 'Request');
            $status = Validator::in($_POST['status'] ?? '', MaintenanceService::STATUSES, 'Status');
            $remarks = trim((string) ($_POST['remarks'] ?? ''));

            if (!Validator::hasErrors()) {
                $service->updateProgress($requestId, Auth::id(), 'admin', $status, $remarks);
                Response::flash('success', 'Maintenance progress updated successfully.');
                Response::redirect('maintenance_reports.php');
            }

            $error = Validator::firstError();
        } elseif ($action === 'assign_staff') {
            $requestId = Validator::int($_POST['maintenance_id'] ?? '', 'Request');
            $staffId = Validator::int($_POST['assigned_staff_id'] ?? '', 'Staff');
            $remarks = trim((string) ($_POST['remarks'] ?? ''));

            if (!Validator::hasErrors()) {
                $service->updateProgress($requestId, Auth::id(), 'admin', null, $remarks, $staffId);
                Response::flash('success', 'Staff member assigned successfully.');
                Response::redirect('maintenance_reports.php');
            }

            $error = Validator::firstError();
        } elseif ($action === 'create') {
            $userId = Validator::int($_POST['user_id'] ?? '', 'Owner');
            $description = Validator::required($_POST['description'] ?? '', 'Description');
            $priority = Validator::in($_POST['priority'] ?? '', ['Low', 'Medium', 'High'], 'Priority');
            $status = Validator::in($_POST['status'] ?? '', MaintenanceService::STATUSES, 'Status');

            $owner = $userId ? $db->fetchOne("SELECT house_unit FROM users WHERE id = ? AND user_type = 'owner'", 'i', $userId) : null;

            if (!$owner) {
                Validator::addError('Owner', 'Select a valid owner.');
            }

            if (!Validator::hasErrors()) {
                $imagePath = $uploads->uploadImage($_FILES['image'] ?? []);
                $service->createRequest($userId, $owner['house_unit'], $description, $priority, $status, $imagePath, Auth::id(), 'admin');
                Response::flash('success', 'Maintenance report added successfully.');
                Response::redirect('maintenance_reports.php');
            }

            $error = Validator::firstError();
        } else {
            $error = 'Select a valid action.';
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = 'The requested change could not be saved. Please try again.';
    }
}

$reports = $service->allRequests();
$owners = $db->fetchAll("SELECT id, full_name, house_unit FROM users WHERE user_type = 'owner' ORDER BY full_name");
$staffMembers = $service->staffMembers();
$statuses = MaintenanceService::STATUSES;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Maintenance Reports - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/maintenance_timeline.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Roboto', Arial, sans-serif;
            background: #eef4fb;
            color: #1f2d3d;
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            flex: 0 0 250px;
            background: linear-gradient(180deg, #0d47a1, #1565c0);
            color: #fff;
            padding: 20px 0;
            position: fixed;
            top: 0;
            bottom: 0;
            overflow-y: auto;
        }
        .sidebar .logo {
            text-align: center;
            font-size: 1.3em;
            font-weight: 700;
            margin-bottom: 20px;
            padding: 0 12px;
        }
        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 12px 22px;
            display: block;
            font-weight: 500;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255, 255, 255, 0.16);
            border-left: 4px solid #fff;
            padding-left: 18px;
        }
        main {
            margin-left: 250px;
            padding: 24px;
            width: calc(100% - 250px);
            max-width: 1100px;
        }
        h1 {
            color: #0d47a1;
            margin: 0 0 6px;
            font-size: 1.7rem;
        }
        .subtitle {
            color: #52616f;
            margin: 0 0 18px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(16, 42, 67, 0.08);
            padding: 20px;
            margin-bottom: 20px;
            border-top: 4px solid #1565c0;
        }
        .flash, .alert {
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 14px;
        }
        .flash { background: #e3f6e8; color: #1b6e37; border-left: 4px solid #1b6e37; }
        .alert { background: #fdecea; color: #b3261e; border-left: 4px solid #b3261e; }
        .report-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .report-head h2 {
            margin: 0;
            font-size: 1.1rem;
            color: #0d47a1;
        }
        .report-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 8px 18px;
            font-size: 0.9rem;
            margin: 8px 0;
        }
        .description {
            background: #f6f9fd;
            border: 1px solid #e1e9f2;
            border-radius: 8px;
            padding: 12px;
            margin: 12px 0;
            white-space: pre-wrap;
        }
        .forms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
            margin-top: 14px;
        }
        form.inline-form {
            background: #f6f9fd;
            border: 1px solid #e1e9f2;
            border-radius: 10px;
            padding: 14px;
            margin: 0;
        }
        form.inline-form h3 {
            margin: 0 0 10px;
            font-size: 0.95rem;
            color: #0d47a1;
        }
        label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #33475b;
            margin-bottom: 4px;
        }
        select, textarea, input[type="file"] {
            width: 100%;
            padding: 9px;
            border: 1px solid #cfd9e4;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 10px;
            font-family: inherit;
        }
        textarea { min-height: 70px; resize: vertical; }
        button {
            background: #1565c0;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 9px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #0d47a1; }
        .create-form { max-width: 560px; }
        .create-form h2 { margin-top: 0; color: #0d47a1; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e1e9f2; font-size: 0.88rem; }
        th { color: #0d47a1; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a class="active" href="maintenance_reports.php">View Maintenance Reports</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Update Notices</a>
        <a href="staff_management.php">Manage Staff</a>
        <a href="logout.php">Logout</a>
    </div>

    <main>
        <h1>Maintenance Reports</h1>
        <p class="subtitle">Assign staff, update progress and review the complete status history.</p>

        <?php foreach ($flashes as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>
        <?php if ($error !== ''): ?>
            <div class="alert"><?php echo Response::e($error); ?></div>
        <?php endif; ?>

        <?php if (empty($reports)): ?>
            <div class="card">No maintenance reports found.</div>
        <?php else: ?>
            <?php foreach ($reports as $report): ?>
                <?php
                $timeline = $service->timeline($report['request_id']);
                $currentStatus = $timeline['current'];
                $statusSlug = strtolower(str_replace(' ', '-', $currentStatus));
                $currentStaffId = $report['assigned_staff_id'] !== null ? (int) $report['assigned_staff_id'] : 0;
                ?>
                <section class="card">
                    <div class="report-head">
                        <h2>Request #<?php echo Response::e($report['request_id']); ?></h2>
                        <span class="mt-badge mt-badge-<?php echo Response::e($statusSlug); ?>"><?php echo Response::e($currentStatus); ?></span>
                    </div>

                    <div class="report-meta">
                        <div><strong>Owner:</strong> <?php echo Response::e($report['owner_name']); ?></div>
                        <div><strong>House unit:</strong> <?php echo Response::e($report['house_unit']); ?></div>
                        <div><strong>Priority:</strong> <?php echo Response::e($report['priority']); ?></div>
                        <div><strong>Submitted:</strong> <?php echo Response::e($report['created_at']); ?></div>
                        <div><strong>Assigned staff:</strong> <?php echo Response::e(!empty($report['assigned_staff_name']) ? $report['assigned_staff_name'] : 'Not assigned'); ?></div>
                        <div><strong>Last update:</strong> <?php echo Response::e(!empty($report['updated_at']) ? $report['updated_at'] : 'Not updated yet'); ?></div>
                    </div>

                    <div class="description"><?php echo Response::e($report['description']); ?></div>

                    <?php if (!empty($report['image_path'])): ?>
                        <p><a href="<?php echo Response::e($report['image_path']); ?>" target="_blank" rel="noopener">View attached image</a></p>
                    <?php endif; ?>

                    <?php require __DIR__ . '/app/Views/maintenance/timeline.php'; ?>

                    <div class="forms-grid">
                        <form class="inline-form" method="post" action="maintenance_reports.php">
                            <?php echo Csrf::field(); ?>
                            <input type="hidden" name="action" value="update_progress">
                            <input type="hidden" name="maintenance_id" value="<?php echo Response::e($report['request_id']); ?>">
                            <h3>Update progress</h3>
                            <label for="status-<?php echo Response::e($report['request_id']); ?>">Status</label>
                            <select id="status-<?php echo Response::e($report['request_id']); ?>" name="status" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo Response::e($status); ?>" <?php echo $status === $currentStatus ? 'selected' : ''; ?>><?php echo Response::e($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="remarks-<?php echo Response::e($report['request_id']); ?>">Progress remarks</label>
                            <textarea id="remarks-<?php echo Response::e($report['request_id']); ?>" name="remarks" maxlength="1000" placeholder="Optional notes for the owner"></textarea>
                            <button type="submit">Update Progress</button>
                        </form>

                        <form class="inline-form" method="post" action="maintenance_reports.php">
                            <?php echo Csrf::field(); ?>
                            <input type="hidden" name="action" value="assign_staff">
                            <input type="hidden" name="maintenance_id" value="<?php echo Response::e($report['request_id']); ?>">
                            <h3>Assign staff</h3>
                            <label for="staff-<?php echo Response::e($report['request_id']); ?>">Staff member</label>
                            <select id="staff-<?php echo Response::e($report['request_id']); ?>" name="assigned_staff_id" required>
                                <option value="" disabled <?php echo $currentStaffId === 0 ? 'selected' : ''; ?>>Select staff</option>
                                <?php foreach ($staffMembers as $member): ?>
                                    <option value="<?php echo Response::e($member['id']); ?>" <?php echo (int) $member['id'] === $currentStaffId ? 'selected' : ''; ?>><?php echo Response::e($member['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="assign-remarks-<?php echo Response::e($report['request_id']); ?>">Assignment note</label>
                            <textarea id="assign-remarks-<?php echo Response::e($report['request_id']); ?>" name="remarks" maxlength="1000" placeholder="Optional note"></textarea>
                            <button type="submit">Assign Staff</button>
                        </form>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <section class="card create-form">
            <h2>Add New Maintenance Report</h2>
            <form action="maintenance_reports.php" method="POST" enctype="multipart/form-data">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="action" value="create">

                <label for="user_id">Owner</label>
                <select id="user_id" name="user_id" required>
                    <option value="" disabled selected>Select Owner</option>
                    <?php foreach ($owners as $owner): ?>
                        <option value="<?php echo Response::e($owner['id']); ?>"><?php echo Response::e($owner['full_name'] . ' - ' . $owner['house_unit']); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="description">Description</label>
                <textarea id="description" name="description" required></textarea>

                <label for="priority">Priority</label>
                <select id="priority" name="priority" required>
                    <option value="" disabled selected>Select Priority</option>
                    <option value="Low">Low</option>
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                </select>

                <label for="status">Initial status</label>
                <select id="status" name="status" required>
                    <option value="" disabled selected>Select Status</option>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?php echo Response::e($status); ?>"><?php echo Response::e($status); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="image">Image (optional)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png">

                <button type="submit">Add Report</button>
            </form>
        </section>
    </main>
</body>
</html>
