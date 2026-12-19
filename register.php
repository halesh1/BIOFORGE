<?php
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter your name and a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $insert->execute([$name, $email, $hash]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create account | BIOFORGE</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="brand" href="index.php"><span class="brand-mark">B</span> BIOFORGE</a>
        <p class="eyebrow">YOUR PROFILE STARTS HERE</p>
        <h1>Create your account</h1>
        <p class="muted">Build and manage your professional identity in one place.</p>

        <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="POST" action="register.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Full name
                <input type="text" name="name" value="<?= e($name) ?>" placeholder="Enter your full name" required maxlength="100">
            </label>
            <label>Email address
                <input type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required maxlength="150">
            </label>
            <label>Password
                <input type="password" name="password" placeholder="At least 8 characters" required minlength="8">
            </label>
            <label>Confirm password
                <input type="password" name="confirm_password" placeholder="Re-enter your password" required minlength="8">
            </label>
            <button class="btn btn-primary btn-full" type="submit">Create account <span>→</span></button>
        </form>
        <p class="auth-footer">Already have an account? <a href="login.php">Sign in</a></p>
    </main>
</body>
</html>
