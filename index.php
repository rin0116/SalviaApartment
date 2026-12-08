<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salvia Apartment Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/stysle.css">
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            background: url('img/landing.jpg') no-repeat center center fixed;
            background-size: cover;
        }

        header {
            padding: 20px 0;
        }

        .container {
            width: 90%;
            margin: 0 auto;
            max-width: 1200px;
        }

        nav ul {
            list-style: none;
            padding: 0;
            display: flex;
            justify-content: flex-end;
        }

        nav ul li {
            margin-left: 20px;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }

        nav ul li a:hover {
            color: #ffca28;
        }

        .hero {
            text-align: center;
    padding: 100px 0;
    background: linear-gradient(to bottom right, #e9e9e9, #f7f7f7);
    color: #757575fc;
    animation: fadeIn 2s ease-out;
    width: 100%;
    position: relative;
        }

        .hero h2 {
            margin: 0;
            font-size: 3em;
        }

        .hero p {
            margin: 20px 0;
            font-size: 1.2em;
        }

        .btn {
            display: inline-block;
            padding: 15px 30px;
            background-color: #ebebeb;
            color: #000000;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s, transform 0.3s;
        }

        .btn:hover {
            background-color: #fff;
            transform: translateY(-3px);
        }

        .features {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin: 40px 0;
            justify-content: center;
        }

        .feature {
            flex-basis: calc(33.33% - 20px);
    background-color: #919191a8;
    color: #fff;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s;
        }

        .feature:hover {
            transform: translateY(-10px);
        }

        .feature i {
            font-size: 3em;
            margin-bottom: 15px;
        }

        .feature h3 {
            margin-bottom: 15px;
            font-size: 1.5em;
        }

        .feature p {
            font-size: 1.1em;
        }

        .contact {
            background-color: #f5f5f5e3;
            padding: 40px 0;
        }

        .contact h2 {
            text-align: center;
            margin-bottom: 40px;
        }

        .contact-details {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }

        .contact-item {
            background-color: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            flex-basis: calc(33.33% - 20px);
            text-align: center;
        }

        .contact-item i {
            font-size: 2em;
            margin-bottom: 10px;
            color: #414141;
        }

        .contact-item h3 {
            margin-bottom: 10px;
        }

        .contact-item p {
            font-size: 1.1em;
            color: #333;
        }

        footer {
            background-color: #616161;
            color: white;
            text-align: center;
            padding: 20px 0;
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
            <nav>
            </nav>
        </div>
    </header>
    <main>
        <section class="hero">
            <h2>Welcome to Salvia Apartments</h2>
            <p>Manage your home easily and efficiently.</p>
            <a href="login.php" class="btn">Get Started</a>
        </section>
        <div class="container">
            <section class="features">
                <div class="feature">
                    <i class="fas fa-credit-card"></i>
                    <h3>Online Payments</h3>
                    <p>Pay your maintenance fees online with ease. Our secure payment gateway ensures your transactions are safe and swift.</p>
                </div>
                <div class="feature">
                    <i class="fas fa-parking"></i>
                    <h3>Parking Bookings</h3>
                    <p>Book parking slots for your visitors with our easy-to-use booking system. Ensure hassle-free parking every time.</p>
                </div>
                <div class="feature">
                    <i class="fas fa-tools"></i>
                    <h3>Maintenance Requests</h3>
                    <p>Report and track maintenance issues seamlessly. Our dedicated team ensures your requests are handled promptly.</p>
                </div>
            </section>
            <section class="contact">
                <h2>Contact Us</h2>
                <div class="contact-details">
                    <div class="contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <h3>Phone</h3>
                        <p>(013) 2007-494</p>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <h3>Email</h3>
                        <p>info@salviaapartments.com</p>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <h3>Address</h3>
                        <p>Apartment Salvia ,Jalan Kenyalang 11/1, Kota Damansara, 47810 Petaling Jaya, Selangor</p>
                    </div>
                </div>
            </section>
        </div>
    </main>
    <footer>
        <div class="container">
            <p>&copy; 2024 Salvia Apartments. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
