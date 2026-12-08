<?php

require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$staff = [];
$editStaff = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Csrf::requireValid();
        Validator::reset();

        $action = Validator::in($_POST['action'] ?? 'create', ['create', 'update', 'delete'], 'Action');
        $targetId = (int) ($_POST['staff_id'] ?? 0);

        if ($action === 'delete') {
            $member = $targetId > 0
                ? $db->fetchOne("SELECT id, username FROM users WHERE id = ? AND user_type = 'staff'", 'i', $targetId)
                : null;

            if (!$member) {
                Validator::addError('staff', 'Staff account not found.');
            } else {
                try {
                    $db->execute("DELETE FROM users WHERE id = ? AND user_type = 'staff'", 'i', $targetId);
                    Response::flash('success', 'Staff account "' . $member['username'] . '" deleted successfully.');
                    Response::redirect('staff_management.php');
                } catch (RuntimeException $e) {
                    Validator::addError('staff', 'This staff account cannot be deleted because it is linked to existing records.');
                }
            }
        } else {
            $username = Validator::required($_POST['username'] ?? '', 'Username');
            $fullName = Validator::required($_POST['full_name'] ?? '', 'Full Name');
            $email = Validator::required($_POST['email'] ?? '', 'Email');
            $email = Validator::email($email, 'Email');
            $password = trim((string) ($_POST['password'] ?? ''));
            $houseUnit = trim($_POST['house_unit'] ?? '') !== '' ? trim($_POST['house_unit']) : 'N/A';

            if ($action === 'update') {
                $editStaff = $targetId > 0
                    ? $db->fetchOne("SELECT id, username, full_name, email, house_unit FROM users WHERE id = ? AND user_type = 'staff'", 'i', $targetId)
                    : null;

                if (!$editStaff) {
                    Validator::addError('staff', 'Staff account not found.');
                }

                if ($password !== '' && strlen($password) < 8) {
                    Validator::addError('password', 'Password must be at least 8 characters.');
                }
            } elseif (strlen($password) < 8) {
                Validator::addError('password', 'Password must be at least 8 characters.');
            }

            if (!Validator::hasErrors()) {
                if ($action === 'update') {
                    $existing = $db->fetchOne('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1', 'ssi', $username, $email, $targetId);
                } else {
                    $existing = $db->fetchOne('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1', 'ss', $username, $email);
                }

                if ($existing) {
                    Validator::addError('username', 'Username or email is already registered.');
                }
            }

            if (!Validator::hasErrors()) {
                if ($action === 'update') {
                    if ($password !== '') {
                        $db->execute(
                            'UPDATE users SET username = ?, full_name = ?, email = ?, password = ?, house_unit = ? WHERE id = ? AND user_type = ?',
                            'sssssis',
                            $username,
                            $fullName,
                            $email,
                            Auth::hashPassword($password),
                            $houseUnit,
                            $targetId,
                            'staff'
                        );
                    } else {
                        $db->execute(
                            'UPDATE users SET username = ?, full_name = ?, email = ?, house_unit = ? WHERE id = ? AND user_type = ?',
                            'ssssis',
                            $username,
                            $fullName,
                            $email,
                            $houseUnit,
                            $targetId,
                            'staff'
                        );
                    }

                    Response::flash('success', 'Staff account updated successfully.');
                } else {
                    $db->execute(
                        'INSERT INTO users (username, full_name, email, password, house_unit, user_type) VALUES (?, ?, ?, ?, ?, ?)',
                        'ssssss',
                        $username,
                        $fullName,
                        $email,
                        Auth::hashPassword($password),
                        $houseUnit,
                        'staff'
                    );

                    Response::flash('success', 'Staff account created successfully.');
                }

                Response::redirect('staff_management.php');
            }

            Response::flash('error', Validator::firstError());

            if ($action === 'update' && $targetId > 0) {
                $editStaff = [
                    'id' => $targetId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'email' => $email,
                    'house_unit' => $houseUnit,
                ];
            }
        }

        if ($action === 'delete' && Validator::hasErrors()) {
            Response::flash('error', Validator::firstError());
        }
    } elseif (isset($_GET['edit_id'])) {
        $editId = (int) $_GET['edit_id'];
        $editStaff = $editId > 0
            ? $db->fetchOne("SELECT id, username, full_name, email, house_unit FROM users WHERE id = ? AND user_type = 'staff'", 'i', $editId)
            : null;

        if (!$editStaff) {
            Response::flash('error', 'Staff account not found.');
        }
    }

    $staff = $db->fetchAll("SELECT id, username, full_name, email, house_unit FROM users WHERE user_type = 'staff' ORDER BY id DESC");
} catch (RuntimeException $e) {
    Response::flash('error', 'Staff could not be processed. Please try again.');
    $staff = $db->fetchAll("SELECT id, username, full_name, email, house_unit FROM users WHERE user_type = 'staff' ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - Salvia Management System 2.0</title>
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
        .btn:hover { background: #0d47a1; }
        .actions { white-space: nowrap; }
        .actions form { display: inline; margin: 0; }
        .btn-link { display: inline-block; background: #1565c0; color: #fff; text-decoration: none; border-radius: 5px; padding: 7px 12px; margin-right: 6px; }
        .btn-link:hover { background: #0d47a1; }
        .btn-link.cancel { background: #607d8b; }
        .btn-link.cancel:hover { background: #455a64; }
        .btn-danger { background: #c62828; color: #fff; border: 0; border-radius: 5px; padding: 7px 12px; cursor: pointer; }
        .btn-danger:hover { background: #8e0000; }
        .alert { padding: 10px 12px; margin-bottom: 15px; border-radius: 5px; background: #e8f5e9; color: #1b5e20; }
        .alert.error { background: #ffebee; color: #b71c1c; }
        .search { width: 100%; }
    </style>
    <script>
        function searchStaff() {
            const filter = document.getElementById('search-input').value.toLowerCase();
            const rows = document.querySelectorAll('#staff-table tbody tr');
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
    <a href="owner_management.php">Manage Owners</a>
    <a href="staff_management.php" class="active">Manage Staff</a>
    <a href="maintenance_reports.php">Maintenance Reports</a>
    <a href="update_notices.php">Manage Notices</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <?php foreach (Response::consumeFlashes() as $flash): ?>
        <div class="alert <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>"><?php echo Response::e($flash['message']); ?></div>
    <?php endforeach; ?>

    <div class="card">
        <h2>Staff Accounts</h2>
        <input type="text" id="search-input" class="search" onkeyup="searchStaff()" placeholder="Search staff">
        <table id="staff-table">
            <thead>
                <tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Assigned Area</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($staff): ?>
                    <?php foreach ($staff as $member): ?>
                        <tr>
                            <td><?php echo Response::e($member['id']); ?></td>
                            <td><?php echo Response::e($member['username']); ?></td>
                            <td><?php echo Response::e($member['full_name']); ?></td>
                            <td><?php echo Response::e($member['email']); ?></td>
                            <td><?php echo Response::e($member['house_unit']); ?></td>
                            <td class="actions">
                                <a class="btn-link" href="staff_management.php?edit_id=<?php echo Response::e($member['id']); ?>">Edit</a>
                                <form method="post" action="staff_management.php" onsubmit="return confirm('Delete this staff account permanently?');">
                                    <?php echo Csrf::field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="staff_id" value="<?php echo Response::e($member['id']); ?>">
                                    <button type="submit" class="btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No staff accounts found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2><?php echo $editStaff ? 'Edit Staff: ' . Response::e($editStaff['username']) : 'Add New Staff'; ?></h2>
        <form method="post" action="staff_management.php">
            <?php echo Csrf::field(); ?>
            <input type="hidden" name="action" value="<?php echo $editStaff ? 'update' : 'create'; ?>">
            <?php if ($editStaff): ?>
                <input type="hidden" name="staff_id" value="<?php echo Response::e($editStaff['id']); ?>">
            <?php endif; ?>
            <input type="text" name="username" placeholder="Username" value="<?php echo $editStaff ? Response::e($editStaff['username']) : ''; ?>" required>
            <input type="text" name="full_name" placeholder="Full Name" value="<?php echo $editStaff ? Response::e($editStaff['full_name']) : ''; ?>" required>
            <input type="email" name="email" placeholder="Email" value="<?php echo $editStaff ? Response::e($editStaff['email']) : ''; ?>" required>
            <input type="password" name="password" placeholder="<?php echo $editStaff ? 'New Password (leave blank to keep current)' : 'Password (minimum 8 characters)'; ?>" <?php echo $editStaff ? '' : 'required'; ?>>
            <input type="text" name="house_unit" placeholder="Assigned Area (optional)" value="<?php echo $editStaff ? Response::e($editStaff['house_unit']) : ''; ?>">
            <button type="submit" class="btn"><?php echo $editStaff ? 'Update Staff' : 'Add Staff'; ?></button>
            <?php if ($editStaff): ?>
                <a class="btn-link cancel" href="staff_management.php">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
</div>
</body>
</html>
