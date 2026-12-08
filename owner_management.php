<?php

require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$owners = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Csrf::requireValid();
        Validator::reset();

        $username = Validator::required($_POST['username'] ?? '', 'Username');
        $fullName = Validator::required($_POST['full_name'] ?? '', 'Full Name');
        $email = Validator::email($_POST['email'] ?? '', 'Email');
        $password = Validator::required($_POST['password'] ?? '', 'Password');
        $houseUnit = Validator::required($_POST['house_unit'] ?? '', 'House Unit');

        if (strlen($password) < 8) {
            Validator::addError('password', 'Password must be at least 8 characters.');
        }

        if (!Validator::hasErrors()) {
            $existing = $db->fetchOne('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1', 'ss', $username, $email);

            if ($existing) {
                Validator::addError('username', 'Username or email is already registered.');
            }
        }

        if (!Validator::hasErrors()) {
            $db->execute(
                'INSERT INTO users (username, full_name, email, password, house_unit, user_type) VALUES (?, ?, ?, ?, ?, ?)',
                'ssssss',
                $username,
                $fullName,
                $email,
                Auth::hashPassword($password),
                $houseUnit,
                'owner'
            );

            Response::flash('success', 'Owner account created successfully.');
            Response::redirect('owner_management.php');
        }

        Response::flash('error', Validator::firstError());
    }

    $owners = $db->fetchAll("SELECT id, username, full_name, email, house_unit FROM users WHERE user_type = 'owner' ORDER BY id DESC");
} catch (RuntimeException $e) {
    Response::flash('error', 'Owners could not be loaded. Please try again.');
    $owners = $db->fetchAll("SELECT id, username, full_name, email, house_unit FROM users WHERE user_type = 'owner' ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Owners - Salvia Management System 2.0</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; color: #263238; background: #f4f6f8; }
        .sidebar { width: 250px; position: fixed; inset: 0 auto 0 0; background: #1565c0; padding-top: 20px; }
        .sidebar .logo { color: #fff; text-align: center; font-size: 1.3em; font-weight: bold; margin-bottom: 20px; }
        .sidebar a { display: block; color: #fff; text-decoration: none; padding: 14px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #0d47a1; }
        .content { margin-left: 250px; padding: 24px; }
        .card { background: #fff; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,.12); }
        h2 { color: #1565c0; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e0e0e0; padding: 10px; text-align: left; }
        th { background: #e3f2fd; color: #0d47a1; }
        input { width: 100%; box-sizing: border-box; padding: 10px; margin: 6px 0 14px; border: 1px solid #cfd8dc; border-radius: 5px; }
        .btn { background: #1565c0; color: #fff; border: 0; border-radius: 5px; padding: 10px 18px; cursor: pointer; }
        .alert { padding: 10px 12px; margin-bottom: 15px; border-radius: 5px; background: #e8f5e9; color: #1b5e20; }
        .alert.error { background: #ffebee; color: #b71c1c; }
        .search { width: 100%; }
    </style>
    <script>
        function searchOwners() {
            const filter = document.getElementById('search-input').value.toLowerCase();
            const rows = document.querySelectorAll('#owners-table tbody tr');
            rows.forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
            });
        }
    </script>
</head>
<body>
<div class="sidebar">
    <div class="logo">SALVIA 2.0 Admin</div>
    <a href="dashboard.php">Dashboard</a>
    <a href="parking_bookings.php">View Parking Bookings</a>
    <a href="owner_payments.php">View Owner Payments</a>
    <a href="owner_management.php" class="active">Manage Owners</a>
    <a href="staff_management.php">Manage Staff</a>
    <a href="maintenance_reports.php">Maintenance Reports</a>
    <a href="update_notices.php">Manage Notices</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <?php foreach (Response::consumeFlashes() as $flash): ?>
        <div class="alert <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>"><?php echo Response::e($flash['message']); ?></div>
    <?php endforeach; ?>

    <div class="card">
        <h2>List of Owners</h2>
        <input type="text" id="search-input" class="search" onkeyup="searchOwners()" placeholder="Search by name, username, email or unit">
        <table id="owners-table">
            <thead>
                <tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>House Unit</th></tr>
            </thead>
            <tbody>
                <?php if ($owners): ?>
                    <?php foreach ($owners as $owner): ?>
                        <tr>
                            <td><?php echo Response::e($owner['id']); ?></td>
                            <td><?php echo Response::e($owner['username']); ?></td>
                            <td><?php echo Response::e($owner['full_name']); ?></td>
                            <td><?php echo Response::e($owner['email']); ?></td>
                            <td><?php echo Response::e($owner['house_unit']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No owners found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Add New Owner</h2>
        <form method="post" action="owner_management.php">
            <?php echo Csrf::field(); ?>
            <input type="text" name="username" placeholder="Username" required>
            <input type="text" name="full_name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password (minimum 8 characters)" required>
            <input type="text" name="house_unit" placeholder="House Unit" required>
            <button type="submit" class="btn">Add Owner</button>
        </form>
    </div>
</div>
</body>
</html>
