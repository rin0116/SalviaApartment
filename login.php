<?php
require_once __DIR__ . '/config/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    try {
        Validator::reset();
        $username = Validator::required($_POST['username'] ?? '', 'Username');
        $password = Validator::password($_POST['password'] ?? '', 'Password');

        if (!Validator::hasErrors()) {
            $user = Auth::attempt($username, $password);

            if ($user) {
                Auth::login($user);
                Response::redirect('dashboard.php');
            }

            $error = 'Invalid username or password.';
        } else {
            $error = Validator::firstError();
        }
    } catch (RuntimeException $e) {
        $error = 'Login is temporarily unavailable. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root{--primary:#1565c0;--primary-dark:#0d47a1;}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;font-family:Arial,sans-serif;background:linear-gradient(135deg,#0d47a1,#1565c0 55%,#42a5f5);color:#1f2937}
        header{padding:22px 24px}
        .header-inner{max-width:1100px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:12px}
        .brand{color:#fff;font-weight:700;font-size:1.15rem;text-decoration:none}
        .home-link{color:#fff;text-decoration:none;font-weight:600;background:rgba(255,255,255,.15);padding:9px 15px;border-radius:999px}
        .home-link:hover{background:rgba(255,255,255,.28)}
        main{flex:1;display:flex;align-items:center;justify-content:center;padding:20px 24px 60px}
        .login-card{width:100%;max-width:420px;background:#fff;border-radius:18px;padding:34px 32px;box-shadow:0 24px 60px rgba(13,71,161,.35)}
        .login-icon{width:54px;height:54px;border-radius:14px;background:#e8f1fb;color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:16px}
        .login-card h2{margin:0 0 6px;color:#123b6d;font-size:24px}
        .login-card .lead{margin:0 0 22px;color:#607082;font-size:14px}
        .error{background:#fdecea;color:#b3261e;border-left:4px solid #b3261e;border-radius:8px;padding:10px 13px;margin:0 0 16px;font-size:14px}
        .form-group{margin-bottom:16px}
        label{display:block;font-size:13px;font-weight:700;color:#33475b;margin-bottom:6px}
        input[type="text"],input[type="password"]{width:100%;padding:11px 13px;border:1px solid #c9d9ea;border-radius:10px;font-size:14px;font-family:inherit}
        input[type="text"]:focus,input[type="password"]:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(21,101,192,.15)}
        .btn{width:100%;background:var(--primary);color:#fff;border:none;border-radius:10px;padding:12px 20px;font-size:15px;font-weight:700;cursor:pointer;transition:background .2s}
        .btn:hover{background:var(--primary-dark)}
        .helper{margin-top:16px;font-size:13px;color:#607082;text-align:center}
        footer{color:rgba(255,255,255,.8);text-align:center;padding:18px;font-size:13px}
        @media (max-width:480px){.login-card{padding:26px 22px}}
    </style>
</head>
<body>
    <header>
        <div class="header-inner">
            <a class="brand" href="index.php">Salvia Apartment</a>
            <a class="home-link" href="index.php"><i class="fas fa-house"></i> Home</a>
        </div>
    </header>

    <main>
        <div class="login-card">
            <div class="login-icon"><i class="fas fa-right-to-bracket"></i></div>
            <h2>Login</h2>
            <p class="lead">Sign in to manage your apartment services.</p>

            <?php if ($error !== ''): ?>
                <p class="error"><?php echo Response::e($error); ?></p>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <?php echo Csrf::field(); ?>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
            <p class="helper">Administrators can sign in through the staff and admin portal.</p>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 Salvia Apartments. All rights reserved.</p>
    </footer>
</body>
</html>
