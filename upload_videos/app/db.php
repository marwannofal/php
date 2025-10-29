<?php
// Database config
$DB_HOST = getenv('MYSQL_HOST') ?: 'localhost';
$DB_PORT = getenv('MYSQL_PORT') ?: '3306';
$DB_NAME = getenv('MYSQL_DATABASE') ?: 'video_portal';
$DB_USER = getenv('MYSQL_USER') ?: 'marwan';
$DB_PASS = getenv('MYSQL_PASSWORD') ?: '1234';

// Try to connect using PDO
$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo "DB connection failed.";
    exit;
}
