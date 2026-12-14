
<?php

// Secure session configuration
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Database connection
require_once __DIR__ . '/db.php';


// Require a logged-in user
function requireLogin(): array
{
    global $pdo;

    if (empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1"
    );

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION = [];
        session_destroy();

        header("Location: login.php");
        exit;
    }

    // Keep the latest role in the session
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['name'];

    return $user;
}


// Require a particular role
function requireRole(string $requiredRole): array
{
    $user = requireLogin();

    if ($user['role'] !== $requiredRole) {
        http_response_code(403);
        exit("Access denied. You do not have permission to access this page.");
    }

    return $user;
}


// Generate a CSRF token
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


// Verify a CSRF token
function verifyCsrfToken(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

?>
