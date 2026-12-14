
<?php
require_once __DIR__ . '/auth.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = "Please enter a valid email and password.";
        } else {

            $stmt = $pdo->prepare(
                "SELECT id, name, email, password, role
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {

                // Regenerate session ID after successful login
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];

                // Create a fresh CSRF token
                unset($_SESSION['csrf_token']);

                header("Location: dashboard.php");
                exit;

            } else {
                $error = "Incorrect email or password.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | FitTrack</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #101827;
            font-family: Arial, sans-serif;
            color: white;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: #172235;
            padding: 35px;
            border-radius: 16px;
            border: 1px solid #29364b;
        }

        h1 {
            text-align: center;
            margin-bottom: 10px;
            color: #b7f34a;
        }

        .subtitle {
            text-align: center;
            color: #aab4c5;
            margin-bottom: 30px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #39465b;
            background: #101827;
            color: white;
            font-size: 15px;
        }

        input:focus {
            outline: 2px solid #b7f34a;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #b7f34a;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #a3df37;
        }

        .error {
            background: #572b35;
            color: #ffb8c2;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #25452e;
            color: #c4f5c9;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
            color: #aab4c5;
            font-size: 14px;
        }

        a {
            color: #b7f34a;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="login-container">

    <h1>FITTRACK</h1>
    <p class="subtitle">Welcome back. Log in to continue.</p>

    <?php if (isset($_GET['registered'])): ?>
        <div class="success" role="status">
            Registration successful. You can now log in.
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error" role="alert">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(csrfToken()); ?>"
        >

        <label for="email">Email Address</label>
        <input
            type="email"
            id="email"
            name="email"
            autocomplete="email"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
        >

        <button type="submit">Login</button>

    </form>

    <p class="register-link">
        Don't have an account?
        <a href="register.php">Create an account</a>
    </p>

</div>

</body>
</html>
