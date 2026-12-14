
<?php
require_once __DIR__ . '/auth.php';

$user = requireLogin();
$isAdmin = ($user['role'] === 'admin');

$message = '';
$messageType = 'success';

// Exercise GIFs for the existing demonstrations
$gifMap = [
    'Push-ups' => 'I4hDWkc',
    'Bench Press' => 'EIeI8Vf',
    'Squats' => 'QChZi3x',
    'Bicep Curls' => 'NbVPDMW',
    'Shoulder Press' => 'znQUdHY',
    'Sit up' => '2gPfomN',
    'Pull-ups' => 'lBDjFxJ',
    'Deadlift' => 'ila4NZS'
];

$baseUrl = "https://raw.githubusercontent.com/mohamedatef90/exercise-library/main/gifs/";

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Only admins can make changes
    requireRole('admin');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit("Invalid security token. Please refresh the page and try again.");
    }

    $action = $_POST['action'] ?? '';

    try {

        // ADD EXERCISE
        if ($action === 'add') {

            $name = trim($_POST['name'] ?? '');
            $muscle = trim($_POST['muscle_group'] ?? '');
            $level = trim($_POST['difficulty'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

            if ($name === '' || strlen($name) > 100) {
                throw new Exception("Enter an exercise name (maximum 100 characters).");
            }

            if ($muscle === '' || strlen($muscle) > 60) {
                throw new Exception("Enter a valid muscle group.");
            }

            if (!in_array($level, $allowedLevels, true)) {
                throw new Exception("Select a valid difficulty level.");
            }

            $stmt = $pdo->prepare(
                "INSERT INTO exercises (name, muscle_group, difficulty, description)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([$name, $muscle, $level, $description]);

            $_SESSION['flash_message'] = "Exercise added successfully.";

        // UPDATE EXERCISE
        } elseif ($action === 'update') {

            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $name = trim($_POST['name'] ?? '');
            $muscle = trim($_POST['muscle_group'] ?? '');
            $level = trim($_POST['difficulty'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

            if (!$id) {
                throw new Exception("Invalid exercise ID.");
            }

            if ($name === '' || strlen($name) > 100) {
                throw new Exception("Enter an exercise name (maximum 100 characters).");
            }

            if ($muscle === '' || strlen($muscle) > 60) {
                throw new Exception("Enter a valid muscle group.");
            }

            if (!in_array($level, $allowedLevels, true)) {
                throw new Exception("Select a valid difficulty level.");
            }

            $stmt = $pdo->prepare(
                "UPDATE exercises
                 SET name = ?, muscle_group = ?, difficulty = ?, description = ?
                 WHERE id = ?"
            );

            $stmt->execute([$name, $muscle, $level, $description, $id]);

            $_SESSION['flash_message'] = "Exercise updated successfully.";

        // DELETE EXERCISE
        } elseif ($action === 'delete') {

            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id) {
                throw new Exception("Invalid exercise ID.");
            }

            // Do not delete exercises already used in workout plans
            $check = $pdo->prepare(
                "SELECT COUNT(*) FROM plan_exercises WHERE exercise_id = ?"
            );
            $check->execute([$id]);

            if ($check->fetchColumn() > 0) {
                throw new Exception(
                    "This exercise is already used in workout plans. Remove it from those plans before deleting it."
                );
            }

            $stmt = $pdo->prepare("DELETE FROM exercises WHERE id = ?");
            $stmt->execute([$id]);

            $_SESSION['flash_message'] = "Exercise deleted successfully.";

        } else {
            throw new Exception("Invalid action.");
        }

        header("Location: exercises.php");
        exit;

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// Display messages after redirect
if (!empty($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $messageType = 'success';
    unset($_SESSION['flash_message']);
}

// Load exercise being edited
$editExercise = null;

if ($isAdmin && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {
        $stmt = $pdo->prepare("SELECT * FROM exercises WHERE id = ?");
        $stmt->execute([$editId]);
        $editExercise = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Search and filters
$search = trim($_GET['search'] ?? '');
$muscleFilter = trim($_GET['muscle'] ?? '');
$levelFilter = trim($_GET['level'] ?? '');

$sql = "SELECT * FROM exercises WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($muscleFilter !== '') {
    $sql .= " AND muscle_group = ?";
    $params[] = $muscleFilter;
}

if ($levelFilter !== '') {
    $sql .= " AND difficulty = ?";
    $params[] = $levelFilter;
}

$sql .= " ORDER BY name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

function escapeHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Exercise Library | FitTrack</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #101827;
    color: white;
}

header {
    background: #172235;
    padding: 24px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    color: #b7f34a;
}

nav {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
}

nav a {
    color: white;
    text-decoration: none;
}

nav a:hover {
    color: #b7f34a;
}

.logout-form {
    display: inline;
}

.logout-button {
    background: none;
    border: none;
    color: white;
    font-size: 15px;
    cursor: pointer;
}

.logout-button:hover {
    color: #b7f34a;
}

.container {
    width: 86%;
    max-width: 1200px;
    margin: 45px auto;
}

h1 {
    font-size: 36px;
    margin-bottom: 12px;
}

.subtitle {
    color: #aab5c5;
    margin-bottom: 30px;
}

.filters {
    display: flex;
    gap: 12px;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

input, select, textarea {
    padding: 13px;
    border-radius: 8px;
    border: 1px solid #34435a;
    background: #172235;
    color: white;
    font-size: 15px;
}

input {
    flex: 1;
    min-width: 180px;
}

select {
    min-width: 160px;
}

button {
    cursor: pointer;
}

.filter-button, .save-button {
    background: #b7f34a;
    color: #101827;
    border: none;
    padding: 13px 20px;
    border-radius: 8px;
    font-weight: bold;
}

.reset-link {
    color: #b7f34a;
    align-self: center;
    text-decoration: none;
}

.message {
    padding: 14px;
    margin-bottom: 22px;
    border-radius: 8px;
}

.success {
    background: #193d2b;
    color: #b7f34a;
}

.error {
    background: #49252a;
    color: #ffb6bd;
}

.admin-panel {
    background: #172235;
    border: 1px solid #34435a;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 35px;
}

.admin-panel h2 {
    margin-bottom: 18px;
    color: #b7f34a;
}

.admin-form {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 14px;
}

.admin-form input,
.admin-form select,
.admin-form textarea {
    width: 100%;
    min-width: 0;
}

.admin-form textarea {
    grid-column: 1 / -1;
    min-height: 90px;
    resize: vertical;
}

.form-buttons {
    grid-column: 1 / -1;
    display: flex;
    gap: 12px;
    align-items: center;
}

.cancel-link {
    color: #aab5c5;
    text-decoration: none;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 22px;
}

.card {
    background: #172235;
    border-radius: 13px;
    overflow: hidden;
    border: 1px solid #293950;
    transition: 0.2s;
}

.card:hover {
    transform: translateY(-5px);
    border-color: #b7f34a;
}

.card img {
    width: 100%;
    height: 210px;
    object-fit: contain;
    background: white;
}

.card-content {
    padding: 20px;
}

.card h3 {
    margin-bottom: 12px;
}

.tag {
    display: inline-block;
    background: #293950;
    color: #b7f34a;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    margin-right: 5px;
    margin-bottom: 8px;
}

.description {
    color: #aab5c5;
    font-size: 14px;
    margin-top: 10px;
    line-height: 1.5;
}

.admin-actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
    align-items: center;
}

.edit-link {
    color: #b7f34a;
    text-decoration: none;
    font-size: 14px;
}

.delete-button {
    background: #71323a;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
}

.empty-message {
    color: #aab5c5;
    padding: 25px 0;
}

footer {
    text-align: center;
    padding: 25px;
    color: #aab5c5;
}

@media(max-width:600px) {
    header {
        flex-direction: column;
    }

    .container {
        width: 92%;
    }

    .admin-form {
        grid-template-columns: 1fr;
    }

    .admin-form textarea,
    .form-buttons {
        grid-column: 1;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">FITTRACK</div>

    <nav>
        <a href="index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="workouts.php">My Workouts</a>
        <a href="exercises.php">Exercise Library</a>

        <form action="logout.php" method="POST" class="logout-form">
            <input type="hidden" name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">
            <button type="submit" class="logout-button">Logout</button>
        </form>
    </nav>
</header>

<div class="container">

    <h1>Exercise Library</h1>

    <p class="subtitle">
        Explore exercise demonstrations and train different muscle groups.
    </p>

    <?php if ($message !== ''): ?>
        <div class="message <?= escapeHtml($messageType) ?>">
            <?= escapeHtml($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>

        <div class="admin-panel">

            <h2>
                <?= $editExercise ? 'Edit Exercise' : 'Admin: Add New Exercise' ?>
            </h2>

            <form method="POST" class="admin-form">

                <input type="hidden" name="csrf_token"
                       value="<?= escapeHtml(csrfToken()) ?>">

                <input type="hidden" name="action"
                       value="<?= $editExercise ? 'update' : 'add' ?>">

                <?php if ($editExercise): ?>
                    <input type="hidden" name="id"
                           value="<?= (int)$editExercise['id'] ?>">
                <?php endif; ?>

                <input
                    type="text"
                    name="name"
                    placeholder="Exercise name"
                    maxlength="100"
                    required
                    value="<?= escapeHtml($editExercise['name'] ?? '') ?>"
                >

                <input
                    type="text"
                    name="muscle_group"
                    placeholder="Muscle group (e.g. Chest)"
                    maxlength="60"
                    required
                    value="<?= escapeHtml($editExercise['muscle_group'] ?? '') ?>"
                >

                <select name="difficulty" required>
                    <option value="">Select difficulty</option>
                    <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $level): ?>
                        <option value="<?= escapeHtml($level) ?>"
                            <?= (($editExercise['difficulty'] ?? '') === $level) ? 'selected' : '' ?>>
                            <?= escapeHtml($level) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <textarea
                    name="description"
                    placeholder="Exercise description"
                ><?= escapeHtml($editExercise['description'] ?? '') ?></textarea>

                <div class="form-buttons">
                    <button type="submit" class="save-button">
                        <?= $editExercise ? 'Save Changes' : 'Add Exercise' ?>
                    </button>

                    <?php if ($editExercise): ?>
                        <a href="exercises.php" class="cancel-link">Cancel</a>
                    <?php endif; ?>
                </div>

            </form>
        </div>

    <?php endif; ?>

    <form method="GET" class="filters">

        <input
            type="text"
            name="search"
            placeholder="Search exercises..."
            value="<?= escapeHtml($search) ?>"
        >

        <select name="muscle">
            <option value="">All Muscle Groups</option>
            <?php foreach (['Chest', 'Legs', 'Arms', 'Shoulders', 'Core', 'Back'] as $muscle): ?>
                <option value="<?= escapeHtml($muscle) ?>"
                    <?= $muscleFilter === $muscle ? 'selected' : '' ?>>
                    <?= escapeHtml($muscle) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="level">
            <option value="">All Difficulty Levels</option>
            <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $level): ?>
                <option value="<?= escapeHtml($level) ?>"
                    <?= $levelFilter === $level ? 'selected' : '' ?>>
                    <?= escapeHtml($level) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="filter-button">Search</button>
        <a href="exercises.php" class="reset-link">Reset</a>

    </form>

    <div class="grid">

        <?php if (count($exercises) > 0): ?>

            <?php foreach ($exercises as $exercise): ?>

                <div class="card">

                    <?php if (isset($gifMap[$exercise['name']])): ?>

                        <img
                            src="<?= escapeHtml($baseUrl . $gifMap[$exercise['name']] . '.gif') ?>"
                            alt="<?= escapeHtml($exercise['name']) ?>"
                            loading="lazy"
                            onerror="this.alt='Animation unavailable'; this.style.display='none';"
                        >

                    <?php else: ?>

                        <div style="height:210px; background:white; color:#172235; display:flex; align-items:center; justify-content:center;">
                            No demonstration available
                        </div>

                    <?php endif; ?>

                    <div class="card-content">

                        <h3><?= escapeHtml($exercise['name']) ?></h3>

                        <span class="tag">
                            <?= escapeHtml($exercise['muscle_group']) ?>
                        </span>

                        <span class="tag">
                            <?= escapeHtml($exercise['difficulty']) ?>
                        </span>

                        <?php if (!empty($exercise['description'])): ?>
                            <p class="description">
                                <?= escapeHtml($exercise['description']) ?>
                            </p>
                        <?php endif; ?>

                        <?php if ($isAdmin): ?>

                            <div class="admin-actions">

                                <a class="edit-link"
                                   href="exercises.php?edit=<?= (int)$exercise['id'] ?>">
                                    Edit
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this exercise?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= escapeHtml(csrfToken()) ?>">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden" name="id"
                                           value="<?= (int)$exercise['id'] ?>">

                                    <button type="submit" class="delete-button">
                                        Delete
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    </div>
                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-message">
                No exercises found. Try changing your search filters.
            </p>

        <?php endif; ?>

    </div>

</div>

<footer>
    FitTrack | Exercise demonstrations from
    <a href="https://github.com/mohamedatef90/exercise-library"
       target="_blank"
       rel="noopener noreferrer"
       style="color:#b7f34a;">
       Exercise Library
    </a>
</footer>

</body>
</html>
