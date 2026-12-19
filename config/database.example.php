<?php
$host = 'localhost';
$dbname = 'bioforge';
$username = 'root';
$password = ''; // Local XAMPP example only.
try {
    $pdo = new PDO("mysql:host=$host;port=3306;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    http_response_code(503);
    exit('Database connection failed. Check the hosting MySQL settings.');
}
