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
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            background: url('img/landing.jpg') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: #f0f0f0;
        }

        header, footer {
            text-align: center;
    background: #5d5d5d;
    padding: 20px 0;
        }

        header h1, footer p {
            margin: 0;
            color: white;
        }

        nav ul {
            list-style: none;
            padding: 0;
            display: flex;
            justify-content: center;
        }

        nav ul li {
            margin: 0 10px;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }

        nav ul li a:hover {
            color: #000000;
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
            background: rgb(175 175 175 / 48%);
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            animation: fadeIn 2s ease-out;
        }

        .login-form h2 {
            margin-bottom: 20px;
    color: #575757;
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
    color: #595959;
        }

        .form-group input {
            width: 100%;
    padding: 10px;
    border: 1px solid #37474f;
    border-radius: 5px;
    font-size: 1rem;
    background: #ffffff;
    color: #000;
        }

        .btn {
            display: block;
    width: 100%;
    padding: 10px;
    background: #595959;
    color: #fff;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    text-align: center;
    transition: background 0.3s ease, transform 0.3s;
        }

        .btn:hover {
            background: #000000;
            transform: translateY(-3px);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Salvia Apartment Management System</h1>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <main>
        <div class="login-form">
            <h2>Login</h2>
            <?php if ($error !== ''): ?>
                <p class="error"><?php echo Response::e($error); ?></p>
            <?php endif; ?>
            <form action="login.php" method="POST">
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
