<?php
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT user_id, name, email, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['user_name'] = $user['name'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Incorrect email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | BIOFORGE</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="brand" href="index.php"><span class="brand-mark">B</span> BIOFORGE</a>
        <p class="eyebrow">WELCOME BACK</p>
        <h1>Sign in to BIOFORGE</h1>
        <p class="muted">Continue building a profile that represents you.</p>

        <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="POST" action="login.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Email address
                <input type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required>
            </label>
            <label>Password
                <input type="password" name="password" placeholder="Enter your password" required>
            </label>
            <button class="btn btn-primary btn-full" type="submit">Sign in <span>→</span></button>
        </form>
        <p class="auth-footer">New to BIOFORGE? <a href="register.php">Create an account</a></p>
    </main>
</body>
</html>
