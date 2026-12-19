<?php
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
$local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost','127.0.0.1','::1'], true);
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (!$local && !$https) {
    http_response_code(403); echo 'Open this site over HTTPS.';
    exit;
}
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true, 'secure' => $https,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!is_file(__DIR__.'/database.php')) exit('Complete database setup using README.md.');
require_once __DIR__ . '/database.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION["csrf_token"]) || !is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request. Please go back and try again.');
    }
}
