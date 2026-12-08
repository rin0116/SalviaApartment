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
    <title>Admin Login - Salvia Apartment Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Resetting default browser styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background-color: #121212;
            color: #f0f0f0;
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header, footer {
            text-align: center;
            background: #1c1c1c;
            padding: 20px 0;
        }

        header h1, footer p {
            margin: 0;
        }

        header nav ul {
            list-style: none;
            padding: 0;
        }

        header nav ul li {
            display: inline;
            margin: 0 10px;
        }

        header nav ul li a {
            color: #fff;
            text-decoration: none;
            font-weight: bold;
        }

        main {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-grow: 1;
        }

        .login-form {
            width: 100%;
            max-width: 400px;
            padding: 20px;
            background: #1c1c1c;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .login-form h2 {
            margin-bottom: 20px;
            color: #82b1ff;
            text-align: center;
        }

        .error {
            color: #e57373;
            text-align: center;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #b0bec5;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #37474f;
            border-radius: 5px;
            font-size: 1rem;
            background: #2c2c2c;
            color: #fff;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 10px;
            background: #0d47a1;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            text-align: center;
            transition: background 0.3s ease;
        }

        .btn:hover {
            background: #1565c0;
        }
    </style>
</head>
<body>
    <header style="background-color: #0d47a1;">
    <div class="container">
        <h1 style="color: white;">Salvia Apartment Management System</h1>
        <nav>
            <ul>
                <li><a href="index.php" style="color: white;">Home</a></li>
                <li><a href="admin_login.php" style="color: white;">Admin Login</a></li>
            </ul>
        </nav>
    </div>
</header>

    <main>
        <div class="login-form">
            <h2>Admin Login</h2>
            <?php if ($error !== ''): ?>
                <p class="error"><?php echo Response::e($error); ?></p>
            <?php endif; ?>
            <form action="admin_login.php" method="POST">
                <?php echo Csrf::field(); ?>
                <div class="form-group">
                     <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
        </div>
    </main>
    <footer>
        <div class="container">
            <p>&copy; 2024 Salvia Apartments. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
