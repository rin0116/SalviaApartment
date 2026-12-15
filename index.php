
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salvia Apartment Management System</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            color: #333;
        }

        header {
            background: #303030;
            color: white;
            padding: 20px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h2 {
            font-size: 22px;
        }

        .login-btn {
            background: #d6d6d6;
            color: #292929;
            padding: 10px 22px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }

        .hero {
            text-align: center;
            padding: 120px 20px;
            background:
                linear-gradient(
                    rgba(25, 25, 25, 0.75),
                    rgba(55, 55, 55, 0.75)
                ),
                url('img/landingg.jpg') center/cover no-repeat;
            color: white;
        }

        .hero h1 {
            color: white;
            font-size: 36px;
            margin-bottom: 15px;
        }

        .hero p {
            color: #e0e0e0;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .get-started {
            display: inline-block;
            background: #c0c0c0;
            color: #222;
            padding: 12px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }

        .get-started:hover,
        .login-btn:hover {
            background: #ffffff;
        }

        .features {
            padding: 50px 8%;
            text-align: center;
        }

        .features h2 {
            color: #303030;
            margin-bottom: 30px;
        }

        .feature-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .feature {
            background: white;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #d5d5d5;
        }

        .feature h3 {
            color: #505050;
            margin-bottom: 10px;
        }

        .feature p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        footer {
            background: #303030;
            color: white;
            text-align: center;
            padding: 18px;
            margin-top: 30px;
        }

        @media (max-width: 700px) {
            .feature-container {
                grid-template-columns: 1fr;
            }

            .hero h1 {
                font-size: 28px;
            }

            header {
                padding: 18px 5%;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>SALVIA APARTMENTS</h2>
    <a href="login.php" class="login-btn">Login</a>
</header>

<section class="hero">
    <h1>Welcome to Salvia Apartments</h1>

    <p>
        A simple and convenient platform to manage your
        apartment services in one place.
    </p>

    <a href="login.php" class="get-started">Get Started</a>
</section>

<section class="features">
    <h2>Our Features</h2>

    <div class="feature-container">

        <div class="feature">
            <h3>Payment Management</h3>
            <p>View and manage your monthly maintenance payments.</p>
        </div>

        <div class="feature">
            <h3>Parking Management</h3>
            <p>Check parking availability and make visitor bookings.</p>
        </div>

        <div class="feature">
            <h3>Maintenance Requests</h3>
            <p>Submit maintenance requests to apartment management.</p>
        </div>

        <div class="feature">
            <h3>Maintenance Tracking</h3>
            <p>Check the progress of your maintenance requests.</p>
        </div>

        <div class="feature">
            <h3>Facility Booking</h3>
            <p>Make facility reservations and check booking status.</p>
        </div>

        <div class="feature">
            <h3>Notices</h3>
            <p>View important apartment announcements and updates.</p>
        </div>

    </div>
</section>

<footer>
    <p>
        &copy; <?php echo date('Y'); ?>
        Salvia Apartments. All Rights Reserved.
    </p>
</footer>

</body>
</html>

