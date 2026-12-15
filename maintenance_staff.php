<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('staff', 'login.php');

$service = new MaintenanceService();
$error = '';
$flashes = Response::consumeFlashes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $action = $_POST['action'] ?? 'update_progress';

    try {
        if ($action !== 'update_progress') {
            throw new InvalidArgumentException('Select a valid action.');
        }

        $requestId = Validator::int($_POST['maintenance_id'] ?? '', 'Request');
        $status = Validator::in($_POST['status'] ?? '', MaintenanceService::STATUSES, 'Status');
        $remarks = trim((string) ($_POST['remarks'] ?? ''));

        if (!Validator::hasErrors()) {
            $service->updateProgress($requestId, Auth::id(), 'staff', $status, $remarks);
            Response::flash('success', 'Maintenance progress updated successfully.');
            Response::redirect('maintenance_staff.php');
        }

        $error = Validator::firstError();
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = 'The requested change could not be saved. Please try again.';
    }
}

$requests = $service->allRequests();
$statuses = MaintenanceService::STATUSES;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Maintenance Dashboard - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/maintenance_timeline.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Roboto', Arial, sans-serif;
            background: linear-gradient(rgba(247,241,233,.92), rgba(247,241,233,.92)), url('img/apartment3.jpg') no-repeat center center fixed;
            background-size: cover;
            color: #1f2d3d;
        }
        header {
            background: linear-gradient(135deg, #7a5730, #9c7442);
            color: #fff;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(156, 116, 66, 0.25);
        }
        .container {
            width: 100%;
            max-width: 1050px;
            margin: 0 auto;
            padding: 0 20px;
        }
        header h1 { margin: 0 0 10px; font-size: 1.6rem; }
        header nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        header nav a {
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.12);
        }
        header nav a:hover, header nav a.active { background: rgba(255, 255, 255, 0.28); }
        main { padding: 24px 0 48px; }
        h2.page-title { color: #7a5730; margin: 0 0 6px; }
        p.subtitle { color: #6b5844; margin: 0 0 18px; }
        .flash, .alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        .flash { background: #e3f6e8; color: #1b6e37; border-left: 4px solid #1b6e37; }
        .alert { background: #fdecea; color: #b3261e; border-left: 4px solid #b3261e; }
        .request-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(16, 42, 67, 0.08);
            padding: 20px;
            margin-bottom: 20px;
            border-top: 4px solid #9c7442;
        }
        .request-head { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 10px; }
        .request-head h2 { margin: 0; font-size: 1.1rem; color: #7a5730; }
        .request-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 8px 18px;
            font-size: 0.9rem;
        }
        .description {
            background: #faf5ee;
            border: 1px solid #e8d9c5;
            border-radius: 8px;
            padding: 12px;
            margin: 12px 0;
            white-space: pre-wrap;
        }
        form.progress-form {
            background: #faf5ee;
            border: 1px solid #e8d9c5;
            border-radius: 10px;
            padding: 14px;
            margin-top: 8px;
            max-width: 560px;
        }
        form.progress-form h3 { margin: 0 0 10px; font-size: 0.95rem; color: #7a5730; }
        label { display: block; font-size: 0.82rem; font-weight: 700; color: #5f4327; margin-bottom: 4px; }
        select, textarea {
            width: 100%;
            padding: 9px;
            border: 1px solid #d7c4ab;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 10px;
            font-family: inherit;
        }
        textarea { min-height: 70px; resize: vertical; }
        button {
            background: #9c7442;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 9px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #7a5730; }
        .empty {
            background: #fff;
            border-radius: 12px;
            padding: 28px;
            text-align: center;
            color: #6b5844;
            box-shadow: 0 4px 14px rgba(16, 42, 67, 0.08);
        }
        .mt-step { background: #f7f1e9; color: #6b5844; border-color: #e4d4bf; }
        .mt-step.is-done { background: #f4ebdf; color: #7a5730; border-color: #d8c4a7; }
        .mt-step.is-done .mt-dot { background: #9c7442; }
        .mt-step.is-active { background: #9c7442; color: #fff; border-color: #7a5730; box-shadow: 0 4px 12px rgba(156, 116, 66, 0.25); }
        .mt-step.is-active .mt-dot { color: #9c7442; }
        .mt-history { border-left-color: #e4d4bf; }
        .mt-entry::before { background: #9c7442; box-shadow: 0 0 0 2px #ead9c2; }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>AMS Staff Page</h1>
            <nav>
                <ul>
                    <li><a href="staff_dashboard.php">Dashboard</a></li>
                    <li><a href="parking_staff.php">View Parking Bookings</a></li>
                    <li><a class="active" href="maintenance_staff.php">Maintenance Reports</a></li>
                    <li><a href="edit_profile_staff.php">Edit Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2 class="page-title">Maintenance Requests</h2>
        <p class="subtitle">Update the progress of any request and add remarks for the owner. Staff assignment is managed by the administrator.</p>

        <?php foreach ($flashes as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>
        <?php if ($error !== ''): ?>
            <div class="alert"><?php echo Response::e($error); ?></div>
        <?php endif; ?>

        <?php if (empty($requests)): ?>
            <div class="empty">No maintenance requests found.</div>
        <?php else: ?>
            <?php foreach ($requests as $request): ?>
                <?php
                $timeline = $service->timeline($request['request_id']);
                $currentStatus = $timeline['current'];
                $statusSlug = strtolower(str_replace(' ', '-', $currentStatus));
                ?>
                <section class="request-card">
                    <div class="request-head">
                        <h2>Request #<?php echo Response::e($request['request_id']); ?></h2>
                        <span class="mt-badge mt-badge-<?php echo Response::e($statusSlug); ?>"><?php echo Response::e($currentStatus); ?></span>
                    </div>

                    <div class="request-meta">
                        <div><strong>Owner:</strong> <?php echo Response::e($request['owner_name']); ?></div>
                        <div><strong>House unit:</strong> <?php echo Response::e($request['house_unit']); ?></div>
                        <div><strong>Priority:</strong> <?php echo Response::e($request['priority']); ?></div>
                        <div><strong>Submitted:</strong> <?php echo Response::e($request['created_at']); ?></div>
                        <div><strong>Assigned staff:</strong> <?php echo Response::e(!empty($request['assigned_staff_name']) ? $request['assigned_staff_name'] : 'Not assigned'); ?></div>
                        <div><strong>Last update:</strong> <?php echo Response::e(!empty($request['updated_at']) ? $request['updated_at'] : 'Not updated yet'); ?></div>
                    </div>

                    <div class="description"><?php echo Response::e($request['description']); ?></div>

                    <?php if (!empty($request['image_path'])): ?>
                        <p><a href="<?php echo Response::e($request['image_path']); ?>" target="_blank" rel="noopener">View attached image</a></p>
                    <?php endif; ?>

                    <?php require __DIR__ . '/app/Views/maintenance/timeline.php'; ?>

                    <form class="progress-form" method="post" action="maintenance_staff.php" onsubmit="return confirm('Update this maintenance status?');">
                        <?php echo Csrf::field(); ?>
                        <input type="hidden" name="action" value="update_progress">
                        <input type="hidden" name="maintenance_id" value="<?php echo Response::e($request['request_id']); ?>">
                        <h3>Update progress</h3>
                        <label for="status-<?php echo Response::e($request['request_id']); ?>">Status</label>
                        <select id="status-<?php echo Response::e($request['request_id']); ?>" name="status" required>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?php echo Response::e($status); ?>" <?php echo $status === $currentStatus ? 'selected' : ''; ?>><?php echo Response::e($status); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="remarks-<?php echo Response::e($request['request_id']); ?>">Progress remarks</label>
                        <textarea id="remarks-<?php echo Response::e($request['request_id']); ?>" name="remarks" maxlength="1000" placeholder="Add a note about the work performed"></textarea>
                        <button type="submit">Update Progress</button>
                    </form>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
