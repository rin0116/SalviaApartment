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
    <link rel="stylesheet" href="css/admin-pink.css">
    <style>
        :root{--pink:#1565c0;--pink-dark:#0d47a1;--pink-deep:#0b3d80;--pink-bg:#eef4fb;--pink-line:#dbe6f2;--pink-soft:#e8f1fb;--cream:#e8f1fb;--ink:#1f2937;--muted:#607082;}
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Roboto', Arial, sans-serif;
            background: var(--pink-bg);
            color: var(--ink);
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            flex: 0 0 250px;
            background: linear-gradient(180deg, var(--pink-dark), var(--pink));
            color: #fff;
            padding: 22px 0;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            overflow-y: auto;
            box-shadow: 2px 0 18px rgba(194, 24, 91, 0.22);
        }
        .sidebar .logo {
            text-align: center;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 14px;
            padding: 0 12px 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.25);
        }
        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 12px 22px;
            display: block;
            font-weight: 600;
            font-size: 0.92rem;
            border-left: 4px solid transparent;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255, 255, 255, 0.2);
            border-left: 4px solid #fff;
            padding-left: 22px;
        }
        main {
            margin-left: 250px;
            padding: 28px 32px 60px;
            width: calc(100% - 250px);
            max-width: 1150px;
        }
        .eyebrow {
            color: var(--pink);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 6px;
        }
        h1 {
            color: var(--pink-dark);
            margin: 0 0 6px;
            font-size: 1.7rem;
        }
        .subtitle {
            color: var(--muted);
            margin: 0 0 20px;
        }
        .card {
            background: #fff;
            border: 1px solid var(--pink-line);
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(194, 24, 91, 0.10);
            padding: 22px;
            margin-bottom: 20px;
            border-top: 4px solid var(--pink);
        }
        .flash, .alert {
            padding: 11px 15px;
            border-radius: 9px;
            margin-bottom: 14px;
            font-weight: 600;
        }
        .flash { background: var(--pink-soft); color: var(--pink-deep); border-left: 4px solid var(--pink); }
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
            color: var(--pink-dark);
        }
        .report-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 8px 18px;
            font-size: 0.9rem;
            margin: 8px 0;
        }
        .description {
            background: #f8fbff;
            border: 1px solid var(--pink-line);
            border-radius: 10px;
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
            background: #f8fbff;
            border: 1px solid var(--pink-line);
            border-radius: 12px;
            padding: 16px;
            margin: 0;
        }
        form.inline-form h3 {
            margin: 0 0 10px;
            font-size: 0.95rem;
            color: var(--pink-dark);
        }
        label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #123b6d;
            margin-bottom: 4px;
        }
        select, textarea, input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #c9d9ea;
            border-radius: 9px;
            font-size: 0.9rem;
            margin-bottom: 10px;
            font-family: inherit;
            background: #fff;
        }
        select:focus, textarea:focus, input[type="file"]:focus {
            outline: none;
            border-color: var(--pink);
            box-shadow: 0 0 0 3px rgba(233, 89, 154, 0.18);
        }
        textarea { min-height: 70px; resize: vertical; }
        button {
            background: var(--pink);
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 10px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: var(--pink-dark); }
        .create-form { max-width: 600px; }
        .create-form h2 { margin-top: 0; color: var(--pink-dark); }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid var(--pink-line); font-size: 0.88rem; }
        th { color: var(--pink-dark); }
        @media (max-width: 900px) {
            .sidebar { position: static; width: auto; flex: 0 0 auto; padding: 10px; }
            body { display: block; }
            main { margin-left: 0; width: auto; padding: 20px 16px 48px; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <?php require __DIR__ . '/app/Views/admin/sidebar.php'; ?>
    </div>

    <main>
        <div class="eyebrow">Administration · Maintenance</div>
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
                        <form class="inline-form" method="post" action="maintenance_reports.php" onsubmit="return confirm('Update this maintenance status?');">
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

                        <form class="inline-form" method="post" action="maintenance_reports.php" onsubmit="return confirm('Assign this staff member?');">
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
