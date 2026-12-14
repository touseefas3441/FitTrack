
<?php
$pageTitle = "FitTrack - Your Personal Workout Planner";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #10131a;
            color: #ffffff;
            line-height: 1.6;
        }

        /* Navigation */

        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 22px 8%;
            background: #191e29;
            border-bottom: 1px solid #2b303c;
        }

        .logo {
            color: #a3e635;
            font-size: 27px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        nav a {
            color: #d1d5db;
            text-decoration: none;
            font-size: 15px;
            transition: 0.3s;
        }

        nav a:hover {
            color: #a3e635;
        }

        .nav-register {
            background: #a3e635;
            color: #10131a !important;
            padding: 10px 20px;
            border-radius: 7px;
            font-weight: bold;
        }

        .nav-register:hover {
            background: #bef264;
        }

        /* Hero Section */

        .hero {
            min-height: 520px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 70px 20px;
            background: linear-gradient(135deg, #191e29, #10131a);
        }

        .hero-label {
            color: #a3e635;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: clamp(38px, 6vw, 68px);
            line-height: 1.15;
            margin-bottom: 25px;
            max-width: 850px;
        }

        .hero h1 span {
            color: #a3e635;
        }

        .hero p {
            color: #aab0bd;
            font-size: 18px;
            max-width: 620px;
            margin-bottom: 15px;
        }

        .btn {
            display: inline-block;
            margin-top: 20px;
            background: #a3e635;
            color: #10131a;
            padding: 15px 32px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn:hover {
            background: #bef264;
            transform: translateY(-2px);
        }

        /* Section Headings */

        .section-heading {
            text-align: center;
            padding: 55px 20px 20px;
        }

        .section-heading h2 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .section-heading p {
            color: #9ca3af;
        }

        /* Overview Cards */

        .overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 22px;
            padding: 30px 8% 60px;
        }

        .overview-card {
            background: #191e29;
            border: 1px solid #2b303c;
            padding: 30px;
            border-radius: 12px;
            transition: 0.3s;
        }

        .overview-card:hover {
            border-color: #a3e635;
            transform: translateY(-5px);
        }

        .card-number {
            color: #a3e635;
            font-size: 30px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .overview-card h3 {
            font-size: 20px;
            margin-bottom: 12px;
        }

        .overview-card p {
            color: #aab0bd;
            font-size: 15px;
        }

        /* Features */

        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 22px;
            padding: 30px 8% 70px;
        }

        .feature-card {
            background: #191e29;
            padding: 30px;
            border-radius: 12px;
            border: 1px solid #2b303c;
        }

        .feature-card h3 {
            color: #a3e635;
            margin-bottom: 12px;
            font-size: 20px;
        }

        .feature-card p {
            color: #aab0bd;
            line-height: 1.7;
        }

        /* Footer */

        footer {
            background: #191e29;
            border-top: 1px solid #2b303c;
            text-align: center;
            padding: 25px;
            color: #8b93a3;
            font-size: 14px;
        }

        /* Mobile Responsive Design */

        @media (max-width: 650px) {

            nav {
                flex-direction: column;
                gap: 20px;
                padding: 20px;
            }

            .nav-links {
                gap: 18px;
                flex-wrap: wrap;
                justify-content: center;
            }

            nav a {
                font-size: 14px;
            }

            .hero {
                min-height: 450px;
            }

            .hero p {
                font-size: 16px;
            }

            .section-heading h2 {
                font-size: 27px;
            }
        }

    </style>
</head>

<body>

    <!-- Navigation -->

    <nav>

        <div class="logo">
            FITTRACK
        </div>

        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="login.php">Login</a>
            <a href="register.php" class="nav-register">Register</a>
        </div>

    </nav>


    <!-- Hero Section -->

    <section class="hero">

        <div class="hero-label">
            YOUR FITNESS JOURNEY STARTS HERE
        </div>

        <h1>
            BUILD YOUR <span>BEST SELF.</span>
        </h1>

        <p>
            Take control of your fitness journey with FitTrack.
            Plan workouts, discover exercises and monitor your
            progress in one simple platform.
        </p>

        <a href="register.php" class="btn">
            Get Started
        </a>

    </section>


    <!-- Overview Section -->

    <section>

        <div class="section-heading">
            <h2>Everything You Need</h2>
            <p>Organise your training and stay focused on your goals.</p>
        </div>

        <div class="overview">

            <div class="overview-card">
                <div class="card-number">01</div>
                <h3>Workout Planning</h3>
                <p>
                    Create personal workout plans and organise
                    your weekly training schedule.
                </p>
            </div>

            <div class="overview-card">
                <div class="card-number">02</div>
                <h3>Exercise Library</h3>
                <p>
                    Explore exercises for different muscle groups,
                    including chest, back, legs and arms.
                </p>
            </div>

            <div class="overview-card">
                <div class="card-number">03</div>
                <h3>Progress Tracking</h3>
                <p>
                    Record your sets, repetitions and weights
                    to keep track of your training progress.
                </p>
            </div>

        </div>

    </section>


    <!-- Why Choose FitTrack -->

    <section>

        <div class="section-heading">
            <h2>Why Choose FitTrack?</h2>
            <p>A simple way to manage your fitness activities.</p>
        </div>

        <div class="features">

            <div class="feature-card">
                <h3>Personalised Training</h3>
                <p>
                    Organise your workouts according to your
                    personal fitness goals and preferences.
                </p>
            </div>

            <div class="feature-card">
                <h3>Easy Organisation</h3>
                <p>
                    Keep your workout plans and exercises
                    organised in one place.
                </p>
            </div>

            <div class="feature-card">
                <h3>Track Your Activity</h3>
                <p>
                    Save workout records and review your
                    training history whenever you need.
                </p>
            </div>

        </div>

    </section>


    <!-- Footer -->

    <footer>
        <p>© 2026 FitTrack | Your Personal Workout Planner</p>
    </footer>

</body>
</html>
