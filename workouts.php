
<?php
require_once __DIR__ . '/auth.php';

$user = requireLogin();
$userId = (int) $user['id'];

$successMessage = '';
$errorMessage = '';

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// Display messages after a form submission.
if (!empty($_SESSION['workout_success'])) {
    $successMessage = $_SESSION['workout_success'];
    unset($_SESSION['workout_success']);
}

if (!empty($_SESSION['workout_error'])) {
    $errorMessage = $_SESSION['workout_error'];
    unset($_SESSION['workout_error']);
}

// --------------------------------------------------
// HANDLE FORM SUBMISSIONS
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $_SESSION['workout_error'] = 'Your session expired. Please try again.';
        header('Location: workouts.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    // ADD A WORKOUT
    if ($action === 'add') {

        $planName = trim($_POST['plan_name'] ?? '');
        $workoutDay = trim($_POST['workout_day'] ?? '');
        $exerciseId = filter_var(
            $_POST['exercise_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $sets = filter_var($_POST['sets'] ?? null, FILTER_VALIDATE_INT);
        $reps = filter_var($_POST['reps'] ?? null, FILTER_VALIDATE_INT);
        $weightInput = trim($_POST['weight'] ?? '');

        $allowedDays = [
            'Monday', 'Tuesday', 'Wednesday', 'Thursday',
            'Friday', 'Saturday', 'Sunday'
        ];

        $weight = null;

        if ($weightInput !== '') {
            if (!is_numeric($weightInput)) {
                $errorMessage = 'Please enter a valid weight.';
            } else {
                $weight = (float) $weightInput;

                if ($weight < 0 || $weight > 1000) {
                    $errorMessage = 'Weight must be between 0 and 1000 kg.';
                }
            }
        }

        if ($errorMessage === '') {
            if (
                $planName === '' ||
                strlen($planName) > 100 ||
                !in_array($workoutDay, $allowedDays, true) ||
                !$exerciseId ||
                !$sets || $sets < 1 || $sets > 20 ||
                !$reps || $reps < 1 || $reps > 100
            ) {
                $errorMessage = 'Please complete all fields with valid values.';
            }
        }

        if ($errorMessage === '') {
            try {
                // Check that the selected exercise exists.
                $checkExercise = $pdo->prepare(
                    "SELECT id FROM exercises WHERE id = ?"
                );
                $checkExercise->execute([$exerciseId]);

                if (!$checkExercise->fetch()) {
                    $errorMessage = 'The selected exercise does not exist.';
                } else {
                    $pdo->beginTransaction();

                    // Create the workout plan.
                    $insertPlan = $pdo->prepare(
                        "INSERT INTO workout_plans
                            (user_id, plan_name, workout_day)
                         VALUES (?, ?, ?)"
                    );

                    $insertPlan->execute([
                        $userId,
                        $planName,
                        $workoutDay
                    ]);

                    $planId = (int) $pdo->lastInsertId();

                    // Add the selected exercise to the plan.
                    $insertExercise = $pdo->prepare(
                        "INSERT INTO plan_exercises
                            (plan_id, exercise_id, sets, reps, weight)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    $insertExercise->execute([
                        $planId,
                        $exerciseId,
                        $sets,
                        $reps,
                        $weight
                    ]);

                    $pdo->commit();

                    $_SESSION['workout_success'] =
                        'Your workout was added successfully.';

                    header('Location: workouts.php');
                    exit;
                }

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errorMessage = 'Could not save your workout. Please try again.';
            }
        }
    }

    // COMPLETE A WORKOUT
    elseif ($action === 'complete') {

        $planId = filter_var(
            $_POST['plan_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $duration = filter_var(
            $_POST['duration_minutes'] ?? 0,
            FILTER_VALIDATE_INT
        );

        if (!$planId || $planId < 1) {
            $errorMessage = 'Invalid workout selected.';
        } elseif ($duration === false || $duration < 0 || $duration > 1440) {
            $errorMessage = 'Please enter a valid duration between 0 and 1440 minutes.';
        } else {
            try {
                // Check ownership of the workout.
                $checkPlan = $pdo->prepare(
                    "SELECT id
                     FROM workout_plans
                     WHERE id = ? AND user_id = ?"
                );

                $checkPlan->execute([$planId, $userId]);

                if (!$checkPlan->fetch()) {
                    $errorMessage = 'You cannot access this workout.';
                } else {
                    // Check whether it has already been completed.
                    $checkCompleted = $pdo->prepare(
                        "SELECT COUNT(*)
                         FROM workout_logs wl
                         JOIN plan_exercises pe
                            ON wl.plan_exercise_id = pe.id
                         WHERE pe.plan_id = ?
                           AND wl.user_id = ?"
                    );

                    $checkCompleted->execute([$planId, $userId]);

                    if ((int) $checkCompleted->fetchColumn() > 0) {
                        $errorMessage = 'This workout has already been completed.';
                    } else {
                        // Get all exercises in this workout.
                        $getExercises = $pdo->prepare(
                            "SELECT id, sets, reps, weight
                             FROM plan_exercises
                             WHERE plan_id = ?"
                        );

                        $getExercises->execute([$planId]);
                        $planExercises = $getExercises->fetchAll(PDO::FETCH_ASSOC);

                        if (empty($planExercises)) {
                            $errorMessage = 'This workout has no exercises.';
                        } else {
                            $pdo->beginTransaction();

                            $insertLog = $pdo->prepare(
                                "INSERT INTO workout_logs
                                    (
                                        user_id,
                                        plan_exercise_id,
                                        completed_sets,
                                        completed_reps,
                                        weight_used,
                                        completed_at,
                                        duration_minutes
                                    )
                                 VALUES (?, ?, ?, ?, ?, NOW(), ?)"
                            );

                            // Save a log for every exercise.
                            // Duration is stored only once to avoid
                            // counting it multiple times in statistics.
                            foreach ($planExercises as $index => $exercise) {

                                $loggedDuration = ($index === 0)
                                    ? $duration
                                    : 0;

                                $insertLog->execute([
                                    $userId,
                                    $exercise['id'],
                                    $exercise['sets'],
                                    $exercise['reps'],
                                    $exercise['weight'],
                                    $loggedDuration
                                ]);
                            }

                            $pdo->commit();

                            $_SESSION['workout_success'] =
                                'Congratulations! Your workout has been completed.';

                            header('Location: workouts.php');
                            exit;
                        }
                    }
                }

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errorMessage = 'Could not complete the workout. Please try again.';
            }
        }
    }

    // DELETE A WORKOUT
    elseif ($action === 'delete') {

        $planId = filter_var(
            $_POST['plan_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$planId || $planId < 1) {
            $errorMessage = 'Invalid workout selected.';
        } else {
            try {
                // Make sure this workout belongs to the logged-in user.
                $checkPlan = $pdo->prepare(
                    "SELECT id
                     FROM workout_plans
                     WHERE id = ? AND user_id = ?"
                );

                $checkPlan->execute([$planId, $userId]);

                if (!$checkPlan->fetch()) {
                    $errorMessage = 'You cannot delete this workout.';
                } else {
                    $pdo->beginTransaction();

                    // Delete its progress logs first.
                    $deleteLogs = $pdo->prepare(
                        "DELETE wl
                         FROM workout_logs wl
                         JOIN plan_exercises pe
                            ON wl.plan_exercise_id = pe.id
                         WHERE pe.plan_id = ?
                           AND wl.user_id = ?"
                    );

                    $deleteLogs->execute([$planId, $userId]);

                    // Delete exercises from the plan.
                    $deleteExercises = $pdo->prepare(
                        "DELETE FROM plan_exercises
                         WHERE plan_id = ?"
                    );

                    $deleteExercises->execute([$planId]);

                    // Delete the workout plan.
                    $deletePlan = $pdo->prepare(
                        "DELETE FROM workout_plans
                         WHERE id = ? AND user_id = ?"
                    );

                    $deletePlan->execute([$planId, $userId]);

                    $pdo->commit();

                    $_SESSION['workout_success'] =
                        'Workout deleted successfully.';

                    header('Location: workouts.php');
                    exit;
                }

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errorMessage = 'Could not delete the workout. Please try again.';
            }
        }
    }
}

// --------------------------------------------------
// GET EXERCISES FOR THE ADD WORKOUT FORM
// --------------------------------------------------

$exerciseStmt = $pdo->query(
    "SELECT id, name, muscle_group, difficulty
     FROM exercises
     ORDER BY name"
);

$exercises = $exerciseStmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// SEARCH AND FILTER VALUES
// --------------------------------------------------

$searchTerm = trim($_GET['search'] ?? '');
$filterMuscle = trim($_GET['muscle'] ?? '');
$filterDifficulty = trim($_GET['difficulty'] ?? '');

$allowedDifficulties = [
    'Beginner',
    'Intermediate',
    'Advanced'
];

if (!in_array($filterDifficulty, $allowedDifficulties, true)) {
    $filterDifficulty = '';
}

$muscleGroups = array_unique(
    array_column($exercises, 'muscle_group')
);

sort($muscleGroups);

if (!in_array($filterMuscle, $muscleGroups, true)) {
    $filterMuscle = '';
}

// --------------------------------------------------
// GET THE LOGGED-IN USER'S WORKOUTS
// --------------------------------------------------

$sql = "
    SELECT
        wp.id,
        wp.plan_name,
        wp.workout_day,
        wp.created_at,
        EXISTS (
            SELECT 1
            FROM plan_exercises pe2
            JOIN workout_logs wl
                ON wl.plan_exercise_id = pe2.id
            WHERE pe2.plan_id = wp.id
              AND wl.user_id = wp.user_id
        ) AS completed
    FROM workout_plans wp
    WHERE wp.user_id = ?
";

$params = [$userId];

// Search by workout name or exercise name.
if ($searchTerm !== '') {
    $sql .= "
        AND (
            wp.plan_name LIKE ?
            OR EXISTS (
                SELECT 1
                FROM plan_exercises pe_search
                JOIN exercises e_search
                    ON e_search.id = pe_search.exercise_id
                WHERE pe_search.plan_id = wp.id
                  AND e_search.name LIKE ?
            )
        )
    ";

    $params[] = '%' . $searchTerm . '%';
    $params[] = '%' . $searchTerm . '%';
}

// Filter by muscle group.
if ($filterMuscle !== '') {
    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM plan_exercises pe_muscle
            JOIN exercises e_muscle
                ON e_muscle.id = pe_muscle.exercise_id
            WHERE pe_muscle.plan_id = wp.id
              AND e_muscle.muscle_group = ?
        )
    ";

    $params[] = $filterMuscle;
}

// Filter by difficulty.
if ($filterDifficulty !== '') {
    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM plan_exercises pe_difficulty
            JOIN exercises e_difficulty
                ON e_difficulty.id = pe_difficulty.exercise_id
            WHERE pe_difficulty.plan_id = wp.id
              AND e_difficulty.difficulty = ?
        )
    ";

    $params[] = $filterDifficulty;
}

$sql .= " ORDER BY wp.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get exercises belonging to each workout.
$exerciseDetails = $pdo->prepare(
    "SELECT
        e.name AS exercise_name,
        e.muscle_group,
        e.difficulty,
        pe.sets,
        pe.reps,
        pe.weight
     FROM plan_exercises pe
     JOIN exercises e ON e.id = pe.exercise_id
     WHERE pe.plan_id = ?
     ORDER BY e.name"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Workouts | FitTrack</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #101510;
            color: #f2f2f2;
            min-height: 100vh;
        }

        header {
            background: #192219;
            padding: 20px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border-bottom: 1px solid #293729;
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
            flex-wrap: wrap;
            gap: 20px;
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

        .logout-form button:hover {
            color: #b7f34a;
        }

        .container {
            width: 88%;
            max-width: 1150px;
            margin: 40px auto;
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .page-heading h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .page-heading p {
            color: #aaa;
            line-height: 1.6;
        }

        .panel {
            background: #1b251b;
            border: 1px solid #2b3a2b;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }

        h2 {
            font-size: 22px;
            margin-bottom: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            color: #ddd;
            font-size: 14px;
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            border-radius: 7px;
            border: 1px solid #455345;
            background: #101810;
            color: white;
            font-size: 14px;
        }

        input:focus,
        select:focus {
            outline: 2px solid #b7f34a;
            border-color: #b7f34a;
        }

        button {
            border: none;
            border-radius: 7px;
            padding: 12px 18px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .primary-btn {
            background: #b7f34a;
            color: #172010;
            margin-top: 20px;
        }

        .primary-btn:hover {
            background: #a4df3e;
        }

        .success-message,
        .error-message {
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success-message {
            background: #203d23;
            color: #b7f34a;
            border: 1px solid #3c6738;
        }

        .error-message {
            background: #421f1f;
            color: #ffaaaa;
            border: 1px solid #743333;
        }

        .filter-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .filter-form input {
            flex: 1;
            min-width: 180px;
        }

        .filter-form select {
            width: auto;
            min-width: 160px;
        }

        .search-btn {
            background: #b7f34a;
            color: #172010;
        }

        .reset-link {
            color: #b7f34a;
            text-decoration: none;
            align-self: center;
            padding: 10px;
        }

        .workout-card {
            background: #131b13;
            border: 1px solid #334333;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
        }

        .workout-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 15px;
        }

        .workout-top h3 {
            font-size: 19px;
            color: #b7f34a;
        }

        .workout-day {
            color: #aaa;
            font-size: 14px;
        }

        .status {
            font-size: 12px;
            padding: 6px 10px;
            border-radius: 20px;
            background: #343434;
            color: #ddd;
        }

        .status.completed {
            background: #294329;
            color: #b7f34a;
        }

        .exercise-item {
            padding: 15px 0;
            border-top: 1px solid #2b382b;
            line-height: 1.8;
        }

        .exercise-item strong {
            color: white;
        }

        .exercise-item p {
            color: #aaa;
            font-size: 14px;
        }

        .workout-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: end;
            margin-top: 18px;
            padding-top: 15px;
            border-top: 1px solid #2b382b;
        }

        .duration-field {
            width: 160px;
        }

        .duration-field label {
            display: block;
            margin-bottom: 7px;
        }

        .complete-btn {
            background: #b7f34a;
            color: #172010;
        }

        .delete-btn {
            background: #612c2c;
            color: white;
        }

        .complete-btn:hover {
            background: #a4df3e;
        }

        .delete-btn:hover {
            background: #823838;
        }

        .empty-message {
            color: #aaa;
            text-align: center;
            padding: 30px 10px;
            line-height: 1.7;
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
                margin: 25px auto;
            }

            header {
                padding: 18px 4%;
            }

            nav {
                gap: 12px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .filter-form {
                flex-direction: column;
            }

            .filter-form select {
                width: 100%;
            }

            .filter-form button {
                width: 100%;
            }

            .workout-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .duration-field {
                width: 100%;
            }

            .workout-actions button {
                width: 100%;
            }
        }

        @media print {
            body {
                background: white;
                color: black;
            }

            header,
            .add-panel,
            .filter-form,
            .workout-actions,
            footer {
                display: none !important;
            }

            .container {
                width: 100%;
                margin: 0;
            }

            .panel,
            .workout-card {
                background: white;
                color: black;
                border: 1px solid #ccc;
                break-inside: avoid;
            }

            .workout-top h3,
            .exercise-item strong,
            .exercise-item p,
            .workout-day {
                color: black;
            }

            .status {
                border: 1px solid #999;
                color: black;
                background: white;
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

    <div class="page-heading">
        <h1>My Workouts</h1>
        <p>Create workout plans, manage your exercises and track completed sessions.</p>
    </div>

    <?php if ($successMessage !== ''): ?>
        <div class="success-message" role="status">
            <?= $escape($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="error-message" role="alert">
            <?= $escape($errorMessage) ?>
        </div>
    <?php endif; ?>

    <!-- ADD WORKOUT FORM -->

    <section class="panel add-panel">

        <h2>Create a New Workout</h2>

        <?php if (empty($exercises)): ?>

            <p class="empty-message">
                No exercises are available yet. An Admin must add exercises
                to the Exercise Library before you can create a workout.
            </p>

        <?php else: ?>

            <form action="workouts.php" method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= $escape(csrfToken()) ?>">

                <input type="hidden" name="action" value="add">

                <div class="form-grid">

                    <div class="form-group">
                        <label for="plan_name">Workout Name</label>
                        <input
                            type="text"
                            id="plan_name"
                            name="plan_name"
                            maxlength="100"
                            placeholder="Example: Upper Body Workout"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="workout_day">Workout Day</label>

                        <select id="workout_day" name="workout_day" required>
                            <option value="">Select a day</option>
                            <option>Monday</option>
                            <option>Tuesday</option>
                            <option>Wednesday</option>
                            <option>Thursday</option>
                            <option>Friday</option>
                            <option>Saturday</option>
                            <option>Sunday</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="exercise_id">Choose Exercise</label>

                        <select id="exercise_id" name="exercise_id" required>
                            <option value="">Select an exercise</option>

                            <?php foreach ($exercises as $exercise): ?>
                                <option value="<?= (int) $exercise['id'] ?>">
                                    <?= $escape($exercise['name']) ?>
                                    - <?= $escape($exercise['muscle_group']) ?>
                                    (<?= $escape($exercise['difficulty']) ?>)
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sets">Number of Sets</label>
                        <input
                            type="number"
                            id="sets"
                            name="sets"
                            min="1"
                            max="20"
                            value="3"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="reps">Repetitions</label>
                        <input
                            type="number"
                            id="reps"
                            name="reps"
                            min="1"
                            max="100"
                            value="10"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="weight">Weight (kg) - Optional</label>
                        <input
                            type="number"
                            id="weight"
                            name="weight"
                            min="0"
                            max="1000"
                            step="0.5"
                            placeholder="Example: 20"
                        >
                    </div>

                </div>

                <button type="submit" class="primary-btn">
                    Add Workout
                </button>

            </form>

        <?php endif; ?>

    </section>

    <!-- SAVED WORKOUTS -->

    <section class="panel">

        <h2>My Saved Workouts</h2>

        <!-- SEARCH AND FILTER -->

        <form method="GET" action="workouts.php" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search workout or exercise..."
                value="<?= $escape($searchTerm) ?>"
                aria-label="Search workout or exercise"
            >

            <select name="muscle" aria-label="Filter by muscle group">
                <option value="">All Muscle Groups</option>

                <?php foreach ($muscleGroups as $group): ?>
                    <option
                        value="<?= $escape($group) ?>"
                        <?= $filterMuscle === $group ? 'selected' : '' ?>
                    >
                        <?= $escape($group) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <select name="difficulty" aria-label="Filter by difficulty">
                <option value="">All Difficulty Levels</option>

                <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $level): ?>
                    <option
                        value="<?= $escape($level) ?>"
                        <?= $filterDifficulty === $level ? 'selected' : '' ?>
                    >
                        <?= $escape($level) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit" class="search-btn">
                Search
            </button>

            <a href="workouts.php" class="reset-link">
                Reset
            </a>

        </form>

        <!-- WORKOUT CARDS -->

        <?php if (empty($workouts)): ?>

            <p class="empty-message">
                No workouts found.<br>
                Try changing your search or filters, or create a new workout.
            </p>

        <?php else: ?>

            <?php foreach ($workouts as $workout): ?>

                <?php
                $exerciseDetails->execute([$workout['id']]);
                $workoutExercises = $exerciseDetails->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <article class="workout-card">

                    <div class="workout-top">

                        <div>
                            <h3><?= $escape($workout['plan_name']) ?></h3>

                            <p class="workout-day">
                                <?= $escape($workout['workout_day']) ?>
                                |
                                Created:
                                <?= $escape(date('d M Y', strtotime($workout['created_at']))) ?>
                            </p>
                        </div>

                        <?php if ($workout['completed']): ?>
                            <span class="status completed">
                                Completed
                            </span>
                        <?php else: ?>
                            <span class="status">
                                Not completed
                            </span>
                        <?php endif; ?>

                    </div>

                    <?php foreach ($workoutExercises as $exercise): ?>

                        <div class="exercise-item">

                            <strong>
                                <?= $escape($exercise['exercise_name']) ?>
                            </strong>

                            <p>
                                Muscle Group:
                                <?= $escape($exercise['muscle_group']) ?>
                            </p>

                            <p>
                                Difficulty:
                                <?= $escape($exercise['difficulty']) ?>
                            </p>

                            <p>
                                Sets: <?= (int) $exercise['sets'] ?>
                                |
                                Reps: <?= (int) $exercise['reps'] ?>
                                |
                                Weight:
                                <?= $exercise['weight'] !== null
                                    ? $escape($exercise['weight']) . ' kg'
                                    : 'Not specified' ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                    <div class="workout-actions">

                        <?php if (!$workout['completed']): ?>

                            <form action="workouts.php" method="POST"
                                  class="workout-actions">

                                <input type="hidden" name="csrf_token"
                                       value="<?= $escape(csrfToken()) ?>">

                                <input type="hidden" name="action"
                                       value="complete">

                                <input type="hidden" name="plan_id"
                                       value="<?= (int) $workout['id'] ?>">

                                <div class="duration-field">
                                    <label for="duration-<?= (int) $workout['id'] ?>">
                                        Duration (minutes)
                                    </label>

                                    <input
                                        type="number"
                                        id="duration-<?= (int) $workout['id'] ?>"
                                        name="duration_minutes"
                                        min="0"
                                        max="1440"
                                        value="30"
                                        required
                                    >
                                </div>

                                <button type="submit" class="complete-btn">
                                    Mark as Completed
                                </button>

                            </form>

                        <?php endif; ?>

                        <form action="workouts.php" method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this workout?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?= $escape(csrfToken()) ?>">

                            <input type="hidden" name="action" value="delete">

                            <input type="hidden" name="plan_id"
                                   value="<?= (int) $workout['id'] ?>">

                            <button type="submit" class="delete-btn">
                                Delete Workout
                            </button>

                        </form>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<footer>
    FitTrack &copy; <?= date('Y') ?> | Your Fitness, Your Progress
</footer>

</body>
</html>
