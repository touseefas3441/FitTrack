
<?php
require_once __DIR__ . '/auth.php';

$user = requireLogin();
$userId = $user['id'];

// ==========================================
// COOKIE PREFERENCE
// ==========================================

// Save the user's dashboard preference
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['save_preference'])
) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit("Invalid request. Please try again.");
    }

    $showWelcome = $_POST['show_welcome'] ?? '0';

    if (!in_array($showWelcome, ['0', '1'], true)) {
        http_response_code(400);
        exit("Invalid preference.");
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    setcookie('fittrack_show_welcome', $showWelcome, [
        'expires' => time() + (30 * 24 * 60 * 60),
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    header("Location: dashboard.php");
    exit;
}

// Read the saved preference
// Default value is 1, meaning show the welcome banner
$showWelcome = $_COOKIE['fittrack_show_welcome'] ?? '1';

if (!in_array($showWelcome, ['0', '1'], true)) {
    $showWelcome = '1';
}

// ==========================================
// DASHBOARD STATISTICS
// ==========================================

// Count workout plans belonging to this user
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM workout_plans
     WHERE user_id = ?"
);
$stmt->execute([$userId]);
$totalPlans = (int) $stmt->fetchColumn();

// Count distinct workout plans with completed exercises
$stmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT pe.plan_id)
     FROM workout_logs wl
     JOIN plan_exercises pe ON wl.plan_exercise_id = pe.id
     WHERE wl.user_id = ?"
);
$stmt->execute([$userId]);
$completedWorkouts = (int) $stmt->fetchColumn();

// Count all available exercises
$stmt = $pdo->query("SELECT COUNT(*) FROM exercises");
$totalExercises = (int) $stmt->fetchColumn();

// Calculate total training time
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(duration_minutes), 0)
     FROM workout_logs
     WHERE user_id = ?"
);
$stmt->execute([$userId]);
$totalMinutes = (int) $stmt->fetchColumn();

// Get the five most recent completed exercises
$stmt = $pdo->prepare(
    "SELECT
        wl.completed_at,
        wl.duration_minutes,
        e.name AS exercise_name,
        wp.plan_name
     FROM workout_logs wl
     JOIN plan_exercises pe ON wl.plan_exercise_id = pe.id
     JOIN exercises e ON pe.exercise_id = e.id
     JOIN workout_plans wp ON pe.plan_id = wp.id
     WHERE wl.user_id = ?
     ORDER BY wl.completed_at DESC
     LIMIT 5"
);
$stmt->execute([$userId]);
$recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Safe user information
$pageTitle = "Dashboard | FitTrack";
$userName = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
$userRole = htmlspecialchars(ucfirst($user['role']), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #10131a;
            color: white;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 240px;
            background: #191e29;
            padding: 30px 20px;
            border-right: 1px solid #2b303c;
        }

        .logo {
            color: #a3e635;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 50px;
        }

        .sidebar h4 {
            color: #737d8e;
            font-size: 12px;
            margin: 25px 10px 15px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: #c4cbd6;
            text-decoration: none;
            padding: 13px 12px;
            border-radius: 7px;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #2b3541;
            color: #a3e635;
        }

        .logout-form {
            margin-top: 5px;
        }

        .logout-button {
            width: 100%;
            display: block;
            text-align: left;
            color: #c4cbd6;
            background: transparent;
            border: none;
            padding: 13px 12px;
            border-radius: 7px;
            font-size: 14px;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #2b3541;
            color: #a3e635;
        }

        .main {
            flex: 1;
            padding: 35px;
            min-width: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
        }

        .topbar h2 {
            font-size: 25px;
        }

        .profile {
            background: #202735;
            padding: 12px 18px;
            border-radius: 8px;
            color: #a3e635;
        }

        .welcome {
            background: linear-gradient(120deg, #263342, #191e29);
            border: 1px solid #344052;
            border-radius: 14px;
            padding: 35px;
            margin-bottom: 30px;
        }

        .welcome h1 {
            font-size: 30px;
            margin-bottom: 12px;
        }

        .welcome p {
            color: #aab0bd;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .btn {
            display: inline-block;
            background: #a3e635;
            color: #10131a;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 7px;
            font-weight: bold;
        }

        .btn:hover {
            background: #bef264;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #191e29;
            border: 1px solid #2b303c;
            padding: 25px;
            border-radius: 12px;
        }

        .stat-card p {
            color: #9ca3af;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .stat-card h2 {
            font-size: 30px;
            color: #a3e635;
        }

        .section-title {
            font-size: 21px;
            margin-bottom: 18px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        .panel {
            background: #191e29;
            border: 1px solid #2b303c;
            border-radius: 12px;
            padding: 25px;
        }

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #303744;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-item h4 {
            margin-bottom: 7px;
        }

        .activity-item p {
            color: #9ca3af;
            font-size: 13px;
            margin-top: 5px;
        }

        .quick-link {
            display: block;
            padding: 14px;
            background: #252e3b;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            margin-top: 12px;
        }

        .quick-link:hover {
            color: #a3e635;
        }

        .empty-message {
            color: #9ca3af;
            padding: 15px 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .preference-section {
            border-top: 1px solid #303744;
            margin-top: 25px;
            padding-top: 22px;
        }

        .preference-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #c4cbd6;
            font-size: 14px;
            margin-bottom: 15px;
            cursor: pointer;
        }

        .preference-label input {
            width: 17px;
            height: 17px;
            accent-color: #a3e635;
        }

        .save-button {
            width: 100%;
            padding: 12px;
            background: #a3e635;
            color: #10131a;
            border: none;
            border-radius: 7px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-button:hover {
            background: #bef264;
        }

        footer {
            margin-top: 40px;
            color: #737d8e;
            font-size: 13px;
            text-align: center;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 190px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 20px;
            }

            .logo {
                margin-bottom: 15px;
            }

            .sidebar h4 {
                margin-top: 15px;
            }

            .main {
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .welcome {
                padding: 25px;
            }

            .welcome h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">FITTRACK</div>

        <h4>MAIN MENU</h4>

        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="workouts.php">My Workouts</a>
        <a href="exercises.php">Exercise Library</a>
        <a href="progress.php">My Progress</a>
        <a href="report.php">My Report</a>

        <h4>ACCOUNT</h4>

        <?php if ($user['role'] === 'admin'): ?>
            <a href="users.php">Manage Users</a>
        <?php endif; ?>

        <form action="logout.php" method="POST" class="logout-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit" class="logout-button">
                Logout
            </button>

        </form>

    </aside>


    <main class="main">

        <div class="topbar">

            <h2>Dashboard</h2>

            <div class="profile">
                Welcome, <?= $userName ?> (<?= $userRole ?>)
            </div>

        </div>


        <?php if ($showWelcome === '1'): ?>

            <section class="welcome">

                <h1>Welcome to FitTrack, <?= $userName ?>!</h1>

                <p>
                    Your fitness journey starts here.
                    Plan your training, stay consistent and track your progress.
                </p>

                <a href="workouts.php" class="btn">
                    View My Workouts
                </a>

            </section>

        <?php endif; ?>


        <h3 class="section-title">Your Fitness Overview</h3>

        <section class="stats">

            <div class="stat-card">
                <p>Workout Plans</p>
                <h2><?= $totalPlans ?></h2>
            </div>

            <div class="stat-card">
                <p>Completed Workouts</p>
                <h2><?= $completedWorkouts ?></h2>
            </div>

            <div class="stat-card">
                <p>Exercises Available</p>
                <h2><?= $totalExercises ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Training Time</p>
                <h2><?= $totalMinutes ?> min</h2>
            </div>

        </section>


        <section class="content-grid">

            <div class="panel">

                <h3 class="section-title">Recent Activity</h3>

                <?php if (!empty($recentActivities)): ?>

                    <?php foreach ($recentActivities as $activity): ?>

                        <div class="activity-item">

                            <h4>
                                <?= htmlspecialchars(
                                    $activity['exercise_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </h4>

                            <p>
                                Workout:
                                <?= htmlspecialchars(
                                    $activity['plan_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <p>
                                Completed on:
                                <?= htmlspecialchars(
                                    date(
                                        'd M Y, H:i',
                                        strtotime($activity['completed_at'])
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <?php if ($activity['duration_minutes'] !== null): ?>

                                <p>
                                    Duration:
                                    <?= (int) $activity['duration_minutes'] ?> minutes
                                </p>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="empty-message">
                        No completed workouts yet.
                        Start planning your first workout!
                    </p>

                <?php endif; ?>

            </div>


            <div class="panel">

                <h3 class="section-title">Quick Actions</h3>

                <a href="workouts.php" class="quick-link">
                    + Create Workout Plan
                </a>

                <a href="exercises.php" class="quick-link">
                    Browse Exercises
                </a>

                <a href="progress.php" class="quick-link">
                    View Progress
                </a>

                <a href="report.php" class="quick-link">
                    View Workout Report
                </a>

                <?php if ($user['role'] === 'admin'): ?>

                    <a href="users.php" class="quick-link">
                        Manage Users
                    </a>

                <?php endif; ?>


                <!-- Cookie preference setting -->

                <div class="preference-section">

                    <h3 class="section-title">
                        Dashboard Preferences
                    </h3>

                    <form method="POST" action="dashboard.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <label class="preference-label">

                            <input
                                type="checkbox"
                                name="show_welcome"
                                value="1"
                                <?= $showWelcome === '1' ? 'checked' : '' ?>
                            >

                            Show welcome banner

                        </label>

                        <button
                            type="submit"
                            name="save_preference"
                            value="1"
                            class="save-button"
                        >
                            Save Preference
                        </button>

                    </form>

                </div>

            </div>

        </section>


        <footer>
            © 2026 FitTrack | Your Personal Workout Planner
        </footer>

    </main>

</div>

</body>
</html>
