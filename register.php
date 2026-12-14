
<?php
require_once __DIR__ . '/auth.php';

// If already logged in, go to dashboard
if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validate name
        if ($name === "" || strlen($name) > 100) {
            $error = "Please enter a name (maximum 100 characters).";
        }

        // Validate email
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = "Please enter a valid email address.";
        }

        // Validate password
        elseif (strlen($password) < 8) {
            $error = "Password must contain at least 8 characters.";
        }

        elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";
        }

        else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare(
                    "SELECT id FROM users WHERE email = ? LIMIT 1"
                );
                $stmt->execute([$email]);

                if ($stmt->fetch()) {
                    $error = "An account with this email already exists.";
                } else {

                    // Securely hash the password
                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // New accounts are always members
                    $stmt = $pdo->prepare(
                        "INSERT INTO users (name, email, password, role)
                         VALUES (?, ?, ?, 'member')"
                    );

                    $stmt->execute([
                        $name,
                        $email,
                        $hashedPassword
                    ]);

                    // Redirect after successful registration
                    header("Location: login.php?registered=1");
                    exit;
                }

            } catch (PDOException $e) {
                $error = "Registration could not be completed. Please try again.";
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
    <title>Register | FitTrack</title>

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

        .register-container {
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

        .login-link {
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

<div class="register-container">

    <h1>FITTRACK</h1>
    <p class="subtitle">Create your account and start training.</p>

    <?php if ($error !== ""): ?>
        <div class="error" role="alert">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars(csrfToken()); ?>"
        >

        <label for="name">Full Name</label>
        <input
            type="text"
            id="name"
            name="name"
            maxlength="100"
            value="<?php echo htmlspecialchars($name); ?>"
            autocomplete="name"
            required
        >

        <label for="email">Email Address</label>
        <input
            type="email"
            id="email"
            name="email"
            maxlength="150"
            value="<?php echo htmlspecialchars($email); ?>"
            autocomplete="email"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <label for="confirm_password">Confirm Password</label>
        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button type="submit">Create Account</button>

    </form>

    <p class="login-link">
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

</div>

</body>
</html>
