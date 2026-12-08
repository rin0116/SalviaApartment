<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$service = new MaintenanceService();
$flashes = Response::consumeFlashes();
$requests = $service->requestsForOwner(Auth::id());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Maintenance Requests - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/maintenance_timeline.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Roboto', Arial, sans-serif;
            background: #eef4fb;
            color: #1f2d3d;
        }
        header {
            background: linear-gradient(135deg, #0d47a1, #1565c0);
            color: #fff;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(13, 71, 161, 0.25);
        }
        .container {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 20px;
        }
        header h1 {
            margin: 0 0 10px;
            font-size: 1.6rem;
        }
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
        header nav a:hover,
        header nav a.active {
            background: rgba(255, 255, 255, 0.28);
        }
        main {
            padding: 24px 0 48px;
        }
        .page-title {
            margin: 0 0 6px;
            color: #0d47a1;
        }
        .page-subtitle {
            margin: 0 0 20px;
            color: #52616f;
        }
        .flash {
            background: #e3f6e8;
            border-left: 4px solid #1b6e37;
            color: #1b6e37;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 16px;
        }
        .request-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(16, 42, 67, 0.08);
            padding: 20px;
            margin-bottom: 20px;
            border-top: 4px solid #1565c0;
        }
        .request-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .request-head h2 {
            margin: 0;
            font-size: 1.15rem;
            color: #0d47a1;
        }
        .request-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 8px 18px;
            margin: 8px 0 4px;
            font-size: 0.9rem;
            color: #33475b;
        }
        .request-meta strong {
            color: #1f2d3d;
        }
        .request-description {
            background: #f6f9fd;
            border: 1px solid #e1e9f2;
            border-radius: 8px;
            padding: 12px;
            margin: 12px 0;
            white-space: pre-wrap;
            line-height: 1.5;
        }
        .request-links a {
            color: #1565c0;
            font-weight: 600;
            text-decoration: none;
        }
        .request-links a:hover {
            text-decoration: underline;
        }
        .empty {
            background: #fff;
            border-radius: 12px;
            padding: 28px;
            text-align: center;
            color: #52616f;
            box-shadow: 0 4px 14px rgba(16, 42, 67, 0.08);
        }
        .empty a {
            color: #1565c0;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>My Maintenance Requests</h1>
            <nav>
                <ul>
                    <li><a href="owner_dashboard.php">Dashboard</a></li>
                    <li><a href="maintenance_request.php">Submit Request</a></li>
                    <li><a class="active" href="maintenance_tracking.php">My Requests</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash"><?php echo Response::e($flash['message']); ?></div>
        <?php endforeach; ?>

        <h2 class="page-title">Track your maintenance progress</h2>
        <p class="page-subtitle">Only requests submitted from your account are shown here.</p>

        <?php if (empty($requests)): ?>
            <div class="empty">
                <p>You have not submitted any maintenance requests yet.</p>
                <p><a href="maintenance_request.php">Submit your first request</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($requests as $request): ?>
                <?php
                $timeline = $service->timeline($request['request_id']);
                $currentStatus = $timeline['current'];
                $statusSlug = strtolower(str_replace(' ', '-', $currentStatus));
                ?>
                <section class="request-card" id="request-<?php echo (int) $request['request_id']; ?>">
                    <div class="request-head">
                        <h2>Request #<?php echo Response::e($request['request_id']); ?></h2>
                        <span class="mt-badge mt-badge-<?php echo Response::e($statusSlug); ?>"><?php echo Response::e($currentStatus); ?></span>
                    </div>

                    <div class="request-meta">
                        <div><strong>House unit:</strong> <?php echo Response::e($request['house_unit']); ?></div>
                        <div><strong>Priority:</strong> <?php echo Response::e($request['priority']); ?></div>
                        <div><strong>Submitted:</strong> <?php echo Response::e($request['created_at']); ?></div>
                        <div><strong>Last update:</strong> <?php echo Response::e(!empty($request['updated_at']) ? $request['updated_at'] : 'Not updated yet'); ?></div>
                        <div><strong>Assigned staff:</strong> <?php echo Response::e(!empty($request['assigned_staff_name']) ? $request['assigned_staff_name'] : 'Not assigned'); ?></div>
                    </div>

                    <div class="request-description"><?php echo Response::e($request['description']); ?></div>

                    <?php if (!empty($request['image_path'])): ?>
                        <p class="request-links">
                            <a href="<?php echo Response::e($request['image_path']); ?>" target="_blank" rel="noopener">View attached image</a>
                        </p>
                    <?php endif; ?>

                    <?php require __DIR__ . '/app/Views/maintenance/timeline.php'; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
