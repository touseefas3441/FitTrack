
<?php
require_once __DIR__ . '/auth.php';

// Make sure the user is logged in
$user = requireLogin();

// Get the actual logged-in user's ID
$userId = $user['id'];

// Total completed workouts
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT pe.plan_id)
    FROM workout_logs wl
    JOIN plan_exercises pe ON wl.plan_exercise_id = pe.id
    WHERE wl.user_id = ?
");
$stmt->execute([$userId]);
$totalWorkouts = (int)$stmt->fetchColumn();

// Total completed exercise records
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM workout_logs
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$totalExercises = (int)$stmt->fetchColumn();

// Total training duration in minutes
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(duration_minutes), 0)
    FROM workout_logs
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$totalMinutes = (int)$stmt->fetchColumn();

// Convert minutes into hours
$trainingHours = round($totalMinutes / 60, 1);

// Activity grouped by selected training day
$stmt = $pdo->prepare("
    SELECT
        wp.workout_day,
        COUNT(DISTINCT wp.id) AS total
    FROM workout_logs wl
    JOIN plan_exercises pe ON wl.plan_exercise_id = pe.id
    JOIN workout_plans wp ON pe.plan_id = wp.id
    WHERE wl.user_id = ?
    GROUP BY wp.workout_day
");
$stmt->execute([$userId]);
$weeklyResults = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Recent completed workouts with exercise details
$stmt = $pdo->prepare("
    SELECT
        wp.id,
        wp.plan_name,
        wp.workout_day,
        GROUP_CONCAT(
            CONCAT(
                e.name,
                ' (',
                pe.sets,
                ' sets × ',
                pe.reps,
                ' reps)'
            )
            SEPARATOR ', '
        ) AS exercise_details,
        MAX(wl.completed_at) AS completed_at
    FROM workout_logs wl
    JOIN plan_exercises pe ON wl.plan_exercise_id = pe.id
    JOIN workout_plans wp ON pe.plan_id = wp.id
    JOIN exercises e ON pe.exercise_id = e.id
    WHERE wl.user_id = ?
    GROUP BY wp.id, wp.plan_name, wp.workout_day
    ORDER BY completed_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentWorkouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Display all seven training days
$days = [];

$weekDays = [
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
    "Sunday"
];

foreach ($weekDays as $day) {
    $days[] = [
        "label" => substr($day, 0, 3),
        "total" => (int)($weeklyResults[$day] ?? 0)
    ];
}

// Find highest activity for graph scaling
$maxActivity = 1;

foreach ($days as $day) {
    $maxActivity = max($maxActivity, $day["total"]);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Progress | FitTrack</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #101827;
            color: #ffffff;
            min-height: 100vh;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 240px;
            background: #172235;
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .logo {
            color: #b7f34a;
            font-size: 26px;
            font-weight: bold;
            margin-bottom: 45px;
        }

        .sidebar a {
            display: block;
            color: #aab4c5;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #29374d;
            color: #b7f34a;
        }

        .logout-form {
            margin-top: 5px;
        }

        .logout-button {
            display: block;
            width: 100%;
            text-align: left;
            color: #aab4c5;
            background: transparent;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #29374d;
            color: #b7f34a;
        }

        .main {
            flex: 1;
            padding: 40px;
            min-width: 0;
        }

        h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #aab4c5;
            margin-bottom: 35px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card,
        .panel {
            background: #172235;
            border: 1px solid #29374d;
            border-radius: 14px;
            padding: 24px;
        }

        .stat-card p {
            color: #aab4c5;
            margin-bottom: 15px;
        }

        .stat-card h2 {
            color: #b7f34a;
            font-size: 30px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 20px;
        }

        .panel h2 {
            font-size: 20px;
            margin-bottom: 25px;
        }

        .activity {
            display: flex;
            align-items: end;
            justify-content: space-around;
            height: 190px;
            gap: 12px;
        }

        .day {
            flex: 1;
            text-align: center;
            color: #aab4c5;
            font-size: 12px;
        }

        .bar-area {
            height: 145px;
            display: flex;
            align-items: end;
            justify-content: center;
            margin-bottom: 10px;
        }

        .bar {
            width: 65%;
            min-height: 4px;
            background: #b7f34a;
            border-radius: 6px 6px 0 0;
        }

        .workout-item {
            padding: 15px 0;
            border-bottom: 1px solid #29374d;
        }

        .workout-item:last-child {
            border-bottom: none;
        }

        .workout-item strong {
            display: block;
            margin-bottom: 7px;
        }

        .workout-item p {
            color: #aab4c5;
            font-size: 13px;
            margin-top: 5px;
        }

        .empty {
            color: #aab4c5;
            font-size: 14px;
        }

        @media (max-width: 1000px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 15px;
            }

            .logo {
                margin-bottom: 15px;
            }

            .sidebar a {
                display: inline-block;
                padding: 9px;
                margin: 3px;
            }

            .logout-button {
                display: inline-block;
                width: auto;
                padding: 9px;
                margin: 3px;
            }

            .main {
                padding: 22px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 450px) {
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">FitTrack.</div>

        <a href="dashboard.php">Dashboard</a>
        <a href="workouts.php">My Workouts</a>
        <a href="exercises.php">Exercise Library</a>
        <a href="progress.php" class="active">My Progress</a>
        <a href="profile.php">Profile</a>

        <form action="logout.php" method="POST" class="logout-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(csrfToken()); ?>"
            >

            <button type="submit" class="logout-button">
                Logout
            </button>

        </form>

    </aside>


    <main class="main">

        <h1>My Progress</h1>

        <p class="subtitle">
            Track your completed workouts, exercises and training time.
        </p>


        <section class="stats">

            <div class="stat-card">
                <p>Completed Workouts</p>
                <h2><?php echo $totalWorkouts; ?></h2>
            </div>

            <div class="stat-card">
                <p>Completed Exercises</p>
                <h2><?php echo $totalExercises; ?></h2>
            </div>

            <div class="stat-card">
                <p>Training Hours</p>
                <h2><?php echo $trainingHours; ?>h</h2>
            </div>

        </section>


        <section class="content-grid">

            <div class="panel">

                <h2>Weekly Activity</h2>

                <div class="activity">

                    <?php foreach ($days as $day): ?>

                        <div class="day">

                            <div class="bar-area">

                                <div
                                    class="bar"
                                    style="height: <?php echo max(4, ($day['total'] / $maxActivity) * 145); ?>px;"
                                    title="<?php echo $day['total']; ?> completed workout(s)"
                                ></div>

                            </div>

                            <strong><?php echo $day['total']; ?></strong>

                            <p>
                                <?php echo htmlspecialchars($day['label']); ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>


            <div class="panel">

                <h2>Recent Completed Workouts</h2>

                <?php if (empty($recentWorkouts)): ?>

                    <p class="empty">
                        No completed workouts yet.
                        Complete a workout to see your progress here.
                    </p>

                <?php else: ?>

                    <?php foreach ($recentWorkouts as $workout): ?>

                        <div class="workout-item">

                            <strong>
                                <?php echo htmlspecialchars($workout['plan_name']); ?>
                            </strong>

                            <p>
                                Training day:
                                <?php echo htmlspecialchars($workout['workout_day']); ?>
                            </p>

                            <p>
                                <?php echo htmlspecialchars($workout['exercise_details'] ?? ''); ?>
                            </p>

                            <p>
                                Completed:
                                <?php echo htmlspecialchars($workout['completed_at']); ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
