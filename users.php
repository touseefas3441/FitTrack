
<?php
require_once __DIR__ . '/auth.php';

// Only administrators can access this page
$admin = requireRole('admin');

$message = '';
$messageType = 'success';

// Handle role changes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit("Invalid security token. Please refresh the page.");
    }

    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $newRole = $_POST['role'] ?? '';

    if (!$userId || !in_array($newRole, ['admin', 'member'], true)) {
        $message = "Invalid user or role.";
        $messageType = 'error';

    } elseif ($userId === (int)$admin['id'] && $newRole !== 'admin') {
        $message = "You cannot remove your own administrator role.";
        $messageType = 'error';

    } else {
        try {
            // Check that the selected user exists
            $check = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
            $check->execute([$userId]);
            $selectedUser = $check->fetch(PDO::FETCH_ASSOC);

            if (!$selectedUser) {
                throw new Exception("User not found.");
            }

            // Do not allow the last administrator to be demoted
            if ($selectedUser['role'] === 'admin' && $newRole === 'member') {
                $countStmt = $pdo->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
                );

                if ((int)$countStmt->fetchColumn() <= 1) {
                    throw new Exception(
                        "You cannot remove the role of the last administrator."
                    );
                }
            }

            $update = $pdo->prepare(
                "UPDATE users SET role = ? WHERE id = ?"
            );
            $update->execute([$newRole, $userId]);

            $_SESSION['flash_message'] = "User role updated successfully.";

            header("Location: users.php");
            exit;

        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Display success message
if (!empty($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $messageType = 'success';
    unset($_SESSION['flash_message']);
}

// Get all registered users
$stmt = $pdo->query(
    "SELECT id, name, email, role, created_at
     FROM users
     ORDER BY created_at DESC"
);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

function escapeUser($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>User Management | FitTrack</title>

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
    gap: 18px;
    flex-wrap: wrap;
    align-items: center;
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

.table-container {
    overflow-x: auto;
    background: #172235;
    border: 1px solid #293950;
    border-radius: 13px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 17px;
    text-align: left;
    border-bottom: 1px solid #293950;
}

th {
    color: #b7f34a;
    background: #1d2b40;
}

tr:last-child td {
    border-bottom: none;
}

.role {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.role-admin {
    background: #3d3820;
    color: #f5d76e;
}

.role-member {
    background: #293950;
    color: #b7f34a;
}

.role-form {
    display: flex;
    gap: 8px;
    align-items: center;
}

select {
    padding: 9px;
    border-radius: 6px;
    border: 1px solid #34435a;
    background: #101827;
    color: white;
}

.update-button {
    padding: 9px 13px;
    border: none;
    border-radius: 6px;
    background: #b7f34a;
    color: #101827;
    font-weight: bold;
    cursor: pointer;
}

.current-user {
    color: #aab5c5;
    font-size: 13px;
}

footer {
    text-align: center;
    padding: 25px;
    color: #aab5c5;
}

@media(max-width: 600px) {
    header {
        flex-direction: column;
    }

    .container {
        width: 92%;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">FITTRACK</div>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="workouts.php">My Workouts</a>
        <a href="exercises.php">Exercise Library</a>
        <a href="users.php">Manage Users</a>

        <form action="logout.php" method="POST" class="logout-form">
            <input type="hidden" name="csrf_token"
                   value="<?= escapeUser(csrfToken()) ?>">
            <button type="submit" class="logout-button">Logout</button>
        </form>
    </nav>
</header>

<div class="container">

    <h1>User Management</h1>

    <p class="subtitle">
        View registered users and manage their account permissions.
    </p>

    <?php if ($message !== ''): ?>
        <div class="message <?= escapeUser($messageType) ?>">
            <?= escapeUser($message) ?>
        </div>
    <?php endif; ?>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Current Role</th>
                    <th>Change Role</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($users as $account): ?>

                    <tr>
                        <td><?= (int)$account['id'] ?></td>

                        <td>
                            <?= escapeUser($account['name']) ?>

                            <?php if ((int)$account['id'] === (int)$admin['id']): ?>
                                <div class="current-user">Your account</div>
                            <?php endif; ?>
                        </td>

                        <td><?= escapeUser($account['email']) ?></td>

                        <td>
                            <span class="role role-<?= escapeUser($account['role']) ?>">
                                <?= ucfirst(escapeUser($account['role'])) ?>
                            </span>
                        </td>

                        <td>

                            <?php if ((int)$account['id'] === (int)$admin['id']): ?>

                                <span class="current-user">Your own role cannot be changed here.</span>

                            <?php else: ?>

                                <form method="POST" class="role-form">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= escapeUser(csrfToken()) ?>">

                                    <input type="hidden" name="user_id"
                                           value="<?= (int)$account['id'] ?>">

                                    <select name="role" required>
                                        <option value="member"
                                            <?= $account['role'] === 'member' ? 'selected' : '' ?>>
                                            Member
                                        </option>

                                        <option value="admin"
                                            <?= $account['role'] === 'admin' ? 'selected' : '' ?>>
                                            Admin
                                        </option>
                                    </select>

                                    <button type="submit" class="update-button">
                                        Update
                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>
        </table>

    </div>

</div>

<footer>
    FitTrack | User Management
</footer>

</body>
</html>
