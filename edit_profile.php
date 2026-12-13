<?php
require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');

$db = Database::getInstance();
$userId = Auth::id();
$error = '';

$user = $db->fetchOne('SELECT full_name, email, house_unit FROM users WHERE id = ?', 'i', $userId);
if (!$user) {
    Auth::logout();
    Response::redirect('login.php');
}

$fullName = $user['full_name'];
$email = $user['email'];
$houseUnit = $user['house_unit'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    Validator::reset();

    $fullName = Validator::required($_POST['full_name'] ?? '', 'Full name');
    $email = Validator::email($_POST['email'] ?? '', 'Email');
    $newPassword = (string) ($_POST['password'] ?? '');

    if ($newPassword !== '' && strlen($newPassword) < 8) {
        Validator::addError('Password', 'Password must be at least 8 characters.');
    }

    $existing = $db->fetchOne('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1', 'si', $email, $userId);
    if ($existing) {
        Validator::addError('Email', 'Email address is already in use.');
    }

    if (!Validator::hasErrors()) {
        try {
            if ($newPassword !== '') {
                $passwordHash = Auth::hashPassword($newPassword);
                $db->execute(
                    'UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?',
                    'sssi',
                    $fullName,
                    $email,
                    $passwordHash,
                    $userId
                );
            } else {
                $db->execute(
                    'UPDATE users SET full_name = ?, email = ? WHERE id = ?',
                    'ssi',
                    $fullName,
                    $email,
                    $userId
                );
            }

            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;
            Response::redirect('owner_dashboard.php');
        } catch (Throwable $e) {
            $error = 'Failed to update profile. Please try again.';
        }
    } else {
        $error = Validator::firstError();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root { --primary:#1565c0; --primary-dark:#0d47a1; --bg:#eef4fb; --card:#ffffff; --text:#1f2937; --muted:#5f6b7a; --danger:#c62828; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:Arial, sans-serif; background:linear-gradient(180deg,#eaf2fb 0%, #f7faff 100%); color:var(--text); min-height:100vh; }
        .page { max-width:760px; margin:40px auto; padding:0 20px; }
        .card { background:var(--card); border-radius:14px; box-shadow:0 10px 30px rgba(13,71,161,.10); padding:28px; }
        .eyebrow { color:var(--primary); font-weight:700; font-size:13px; letter-spacing:.04em; text-transform:uppercase; margin-bottom:8px; }
        h1 { margin:0 0 8px; color:#123b6d; font-size:30px; }
        .sub { margin:0 0 24px; color:var(--muted); line-height:1.5; }
        .grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        .field { margin-bottom:16px; }
        .field.full { grid-column:1 / -1; }
        label { display:block; margin-bottom:8px; font-weight:700; color:#294766; font-size:14px; }
        input { width:100%; padding:12px 14px; border:1px solid #cfdceb; border-radius:10px; font-size:15px; color:var(--text); background:#fbfdff; }
        input:focus { outline:none; border-color:var(--primary); box-shadow:0 0 0 3px rgba(21,101,192,.12); }
        input[disabled] { background:#f3f6fa; color:#66788c; }
        .hint { margin-top:6px; color:var(--muted); font-size:12px; }
        .actions { display:flex; gap:12px; align-items:center; margin-top:8px; flex-wrap:wrap; }
        .btn { display:inline-block; border:none; border-radius:10px; padding:12px 18px; font-weight:700; font-size:14px; cursor:pointer; text-decoration:none; }
        .btn-primary { background:var(--primary); color:#fff; }
        .btn-primary:hover { background:var(--primary-dark); }
        .btn-secondary { background:#e8f1fb; color:var(--primary); }
        .error { background:#fdecea; color:var(--danger); padding:12px 14px; border-radius:10px; margin-bottom:18px; border:1px solid #f6caca; }
        @media (max-width:700px){ .grid{grid-template-columns:1fr;} .page{margin:20px auto;} .card{padding:22px;} }
    </style>
</head>
<body>
    <div class="page">
        <div class="card">
            <div class="eyebrow">Owner Account</div>
            <h1>Edit Profile</h1>
            <p class="sub">Update your account details. Leave the password field blank to keep your current password.</p>

            <?php if ($error !== ''): ?>
                <div class="error"><?php echo Response::e($error); ?></div>
            <?php endif; ?>

            <form action="edit_profile.php" method="POST">
                <?php echo Csrf::field(); ?>
                <div class="grid">
                    <div class="field">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo Response::e($fullName); ?>" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?php echo Response::e($email); ?>" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="house_unit">House Unit</label>
                        <input type="text" id="house_unit" value="<?php echo Response::e($houseUnit); ?>" disabled>
                        <div class="hint">House unit is managed by the administrator.</div>
                    </div>
                    <div class="field">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current password">
                        <div class="hint">Minimum 8 characters when changing password.</div>
                    </div>
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="owner_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
