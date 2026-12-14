
<?php
require_once __DIR__ . '/auth.php';

$user = requireLogin();
$userId = (int) $user['id'];

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// Get calculated workout statistics.
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(DISTINCT pe.plan_id) AS total_workouts,
        COUNT(wl.id) AS total_exercises,
        COALESCE(SUM(wl.duration_minutes), 0) AS total_minutes
     FROM workout_logs wl
     JOIN plan_exercises pe
        ON pe.id = wl.plan_exercise_id
     WHERE wl.user_id = ?"
);

$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get completed workout history.
$historyStmt = $pdo->prepare(
    "SELECT
        wp.id,
        wp.plan_name,
        wp.workout_day,
        MIN(wl.completed_at) AS completed_at,
        SUM(wl.duration_minutes) AS duration_minutes,
        COUNT(wl.id) AS exercise_count,
        GROUP_CONCAT(
            e.name ORDER BY e.name SEPARATOR ', '
        ) AS exercise_names
     FROM workout_logs wl
     JOIN plan_exercises pe
        ON pe.id = wl.plan_exercise_id
     JOIN workout_plans wp
        ON wp.id = pe.plan_id
     JOIN exercises e
        ON e.id = pe.exercise_id
     WHERE wl.user_id = ?
     GROUP BY
        wp.id,
        wp.plan_name,
        wp.workout_day
     ORDER BY completed_at DESC"
);

$historyStmt->execute([$userId]);
$history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Progress Report | FitTrack</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #101510;
            color: #f2f2f2;
        }

        header {
            background: #192219;
            padding: 20px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .logo {
            color: #b7f34a;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        nav a {
            color: #ddd;
            text-decoration: none;
            font-size: 14px;
        }

        nav a:hover {
            color: #b7f34a;
        }

        .logout-form {
            display: inline;
        }

        .logout-form button {
            background: transparent;
            color: #ddd;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .container {
            width: 88%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .heading {
            margin-bottom: 30px;
        }

        .heading h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .heading p {
            color: #aaa;
            line-height: 1.6;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #1b251b;
            border: 1px solid #334333;
            border-radius: 10px;
            padding: 25px;
        }

        .stat-card p {
            color: #aaa;
            margin-bottom: 12px;
        }

        .stat-card h2 {
            color: #b7f34a;
            font-size: 32px;
            margin: 0;
        }

        .report-section {
            background: #1b251b;
            border: 1px solid #334333;
            border-radius: 10px;
            padding: 25px;
        }

        .report-section h2 {
            margin-top: 0;
            margin-bottom: 20px;
        }

        .report-item {
            padding: 20px 0;
            border-top: 1px solid #334333;
            line-height: 1.7;
        }

        .report-item h3 {
            color: #b7f34a;
            margin-bottom: 8px;
        }

        .report-item p {
            color: #ccc;
            font-size: 14px;
            margin: 5px 0;
        }

        .empty-message {
            color: #aaa;
            line-height: 1.7;
            padding: 15px 0;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .actions button,
        .actions a {
            padding: 12px 18px;
            border-radius: 7px;
            border: none;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
        }

        .print-btn {
            background: #b7f34a;
            color: #172010;
        }

        .back-btn {
            background: #334333;
            color: white;
        }

        footer {
            text-align: center;
            padding: 30px;
            color: #777;
            font-size: 13px;
        }

        @media (max-width: 650px) {
            .container {
                width: 92%;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            header {
                padding: 18px 4%;
            }
        }

        @media print {
            body {
                background: white;
                color: black;
            }

            header,
            .actions,
            footer {
                display: none !important;
            }

            .container {
                width: 100%;
                max-width: none;
                margin: 0;
            }

            .heading p,
            .stat-card p,
            .report-item p {
                color: black;
            }

            .stats {
                grid-template-columns: repeat(3, 1fr);
            }

            .stat-card,
            .report-section {
                background: white;
                color: black;
                border: 1px solid #ccc;
                break-inside: avoid;
            }

            .stat-card h2,
            .report-item h3 {
                color: black;
            }

            .report-item {
                border-color: #ccc;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

<header>

    <a href="dashboard.php" class="logo">FitTrack</a>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="exercises.php">Exercise Library</a>
        <a href="workouts.php">My Workouts</a>
        <a href="progress.php">My Progress</a>

        <?php if ($user['role'] === 'admin'): ?>
            <a href="users.php">Manage Users</a>
        <?php endif; ?>

        <form class="logout-form" action="logout.php" method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= $escape(csrfToken()) ?>">
            <button type="submit">Logout</button>
        </form>
    </nav>

</header>

<main class="container">

    <section class="heading">
        <h1>My Progress Report</h1>

        <p>
            Fitness activity summary for
            <?= $escape($user['name']) ?>.
        </p>

        <p>
            Report generated:
            <?= date('d M Y, H:i') ?>
        </p>
    </section>

    <!-- CALCULATED STATISTICS -->

    <section class="stats">

        <div class="stat-card">
            <p>Total Completed Workouts</p>
            <h2><?= (int) $stats['total_workouts'] ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Exercises Completed</p>
            <h2><?= (int) $stats['total_exercises'] ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Workout Minutes</p>
            <h2><?= (int) $stats['total_minutes'] ?></h2>
        </div>

    </section>

    <!-- COMPLETED WORKOUT HISTORY -->

    <section class="report-section">

        <h2>Completed Workout History</h2>

        <?php if (empty($history)): ?>

            <p class="empty-message">
                You have not completed any workouts yet.
                Complete a workout to see your activity here.
            </p>

        <?php else: ?>

            <?php foreach ($history as $workout): ?>

                <article class="report-item">

                    <h3>
                        <?= $escape($workout['plan_name']) ?>
                    </h3>

                    <p>
                        <strong>Workout day:</strong>
                        <?= $escape($workout['workout_day']) ?>
                    </p>

                    <p>
                        <strong>Completed on:</strong>
                        <?= $escape(date(
                            'd M Y, H:i',
                            strtotime($workout['completed_at'])
                        )) ?>
                    </p>

                    <p>
                        <strong>Exercises completed:</strong>
                        <?= (int) $workout['exercise_count'] ?>
                    </p>

                    <p>
                        <strong>Duration:</strong>
                        <?= (int) $workout['duration_minutes'] ?> minutes
                    </p>

                    <p>
                        <strong>Exercises:</strong>
                        <?= $escape($workout['exercise_names']) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <div class="actions">

        <button class="print-btn" onclick="window.print()">
            Print Report
        </button>

        <a href="progress.php" class="back-btn">
            Back to Progress
        </a>

    </div>

</main>

<footer>
    FitTrack &copy; <?= date('Y') ?> | Your Fitness, Your Progress
</footer>

</body>
</html>
