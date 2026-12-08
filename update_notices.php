<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('admin', 'admin_login.php');

$db = Database::getInstance();
$noticeService = new NoticeService();
$notice_title = '';
$notice_content = '';
$update_notice_id = null;
$update_mode = false;
$notices = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Csrf::requireValid();

        $postedId = $_POST['notice_id'] ?? '';
        $update_notice_id = $postedId !== '' ? (int) $postedId : null;
        $update_mode = $update_notice_id !== null && $update_notice_id > 0;

        if (isset($_POST['delete_notice'])) {
            if (!$update_mode) {
                throw new RuntimeException('Invalid notice.');
            }

            $db->execute('DELETE FROM news_notices WHERE id = ?', 'i', $update_notice_id);
            Response::flash('success', 'Notice deleted successfully.');
            Response::redirect('update_notices.php');
        }

        Validator::reset();
        $notice_title = Validator::required($_POST['title'] ?? '', 'Title');
        $notice_content = Validator::required($_POST['content'] ?? '', 'Content');

        if (!Validator::hasErrors()) {
            if ($update_mode) {
                $db->execute('UPDATE news_notices SET title = ?, content = ? WHERE id = ?', 'ssi', $notice_title, $notice_content, $update_notice_id);
                Response::flash('success', 'Notice updated successfully.');
            } else {
                $noticeService->publish($notice_title, $notice_content);
                Response::flash('success', 'Notice published successfully.');
            }

            Response::redirect('update_notices.php');
        }

        Response::flash('error', Validator::firstError());
    } elseif (isset($_GET['id'])) {
        $update_notice_id = (int) $_GET['id'];
        $update_mode = $update_notice_id > 0;

        if ($update_mode) {
            $notice = $db->fetchOne('SELECT title, content FROM news_notices WHERE id = ?', 'i', $update_notice_id);

            if (!$notice) {
                $update_mode = false;
                $update_notice_id = null;
                Response::flash('error', 'Notice not found.');
            } else {
                $notice_title = $notice['title'];
                $notice_content = $notice['content'];
            }
        }
    }

    $notices = $db->fetchAll('SELECT id, title FROM news_notices ORDER BY created_at DESC');
} catch (Throwable $e) {
    Response::flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'The notice could not be saved. Please try again.');
    $notices = $db->fetchAll('SELECT id, title FROM news_notices ORDER BY created_at DESC');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Notices - Admin Panel</title>
    <link rel="stylesheet" href="css/admins.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('img/apartment2.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            display: flex;
            height: 100vh;
            color: #e9599a;
            backdrop-filter: blur(4px);

        }
        .sidebar {
            width: 250px;
            background-color: #e9599a;
            color: #fff;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100%;
            padding-top: 20px;
        }

        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            transition: background-color 0.3s;
        }

        .sidebar a:hover {
            background-color: #f1e5b8e8;
        }

        .sidebar .logo {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.5em;
            font-weight: bold;
        }

        .sidebar .menu {
            padding: 10px 0;
        }

        .container {
            margin-left: 250px;
            display: flex;
            justify-content: space-between;
            max-width: calc(100% - 250px);
            padding: 20px;
        }

        .sidebar h3 {
            color: #1565c0;
            text-align: center;
            margin-bottom: 20px;
        }

        .notice-list {
            list-style-type: none;
            padding: 0;
        }

        .notice-list li {
            margin-bottom: 10px;
        }

        .notice-list li a {
            text-decoration: none;
            color: #000000;
            display: block;
            padding: 10px;
            border-radius: 5px;
            background-color: #f1e5b8;
            transition: background-color 0.3s ease;
        }

        .notice-list li a:hover {
            background-color: #e9599a;
        }

        .main-content {
            width: 70%;
            padding: 20px;
        }

        form {
            background-color: #f1e5b8e8;
            padding: 20px;
            border-radius: 10px;
        }

        label {
            color: #e9599a;
            display: block;
            margin-bottom: 10px;
        }

        input[type="text"],
        textarea {
            width: 85%;
            padding: 10px;
            margin-bottom: 15px;
            border: none;
            border-radius: 5px;
            background-color: #f3f3f3;
            color: #000000;
        }

        input[type="submit"],
        button[type="submit"] {
            background-color: #e9599a;
            color: #000000;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        input[type="submit"]:hover,
        button[type="submit"]:hover {
            background-color: #f9aace;
        }

        .btn-secondary {
            background-color: #555;
            color: #c5c6c7;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease, color 0.3s ease;
            margin-left: 10px;
        }

        .btn-secondary:hover {
            background-color: #333;
        }

        .alert {
            padding: 10px 12px;
            margin-bottom: 15px;
            border-radius: 5px;
            background-color: #e8f5e9;
            color: #1b5e20;
        }

        .alert.error {
            background-color: #ffebee;
            color: #b71c1c;
        }

        footer {
            background-color: #1565c0;
            text-align: center;
            padding: 10px;
            position: fixed;
            bottom: 0;
            width: calc(100% - 250px);
            left: 250px;
        }

        footer p {
            color: #c5c6c7;
            margin: 0;
        }
    </style>
</head>
<body>
<div class="sidebar">
        <div class="logo">AMS Admin Page</div>
        <a href="dashboard.php">Dashboard</a>
        <a href="parking_bookings.php">View Parking Bookings</a>
        <a href="owner_payments.php">View Owner Payments</a>
        <a href="owner_management.php">Manage Owners</a>
        <a href="update_notices.php">Manage Notices</a>
        <a href="staff_management.php">Manage Staff</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="container">
        <div class="sidebars">
            <h3>Notices</h3>
            <ul class="notice-list">
                <?php foreach ($notices as $notice): ?>
                    <li>
                        <a href="update_notices.php?id=<?php echo Response::e($notice['id']); ?>">
                            <?php echo Response::e($notice['title']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="main-content">
            <?php foreach (Response::consumeFlashes() as $flash): ?>
                <div class="alert <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>">
                    <?php echo Response::e($flash['message']); ?>
                </div>
            <?php endforeach; ?>

            <h2><?php echo $update_mode ? 'Update' : 'Create New'; ?> Notice</h2>
            <form method="post" action="update_notices.php">
                <?php echo Csrf::field(); ?>
                <?php if ($update_mode): ?>
                    <input type="hidden" name="notice_id" value="<?php echo Response::e($update_notice_id); ?>">
                <?php endif; ?>

                <label for="title">Notice Title:</label>
                <input type="text" id="title" name="title" value="<?php echo Response::e($notice_title); ?>" required>

                <label for="content">Notice Content:</label>
                <textarea id="content" name="content" rows="5" required><?php echo Response::e($notice_content); ?></textarea>

                <input type="submit" value="<?php echo $update_mode ? 'Update' : 'Create'; ?> Notice">

                <?php if ($update_mode): ?>
                    <a href="update_notices.php" class="btn-secondary">Add New Notice</a>
                <?php endif; ?>
            </form>

            <?php if ($update_mode): ?>
                <form method="post" action="update_notices.php" onsubmit="return confirm('Delete this notice permanently?');">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="notice_id" value="<?php echo Response::e($update_notice_id); ?>">
                    <button type="submit" name="delete_notice" value="1">Delete Notice</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
