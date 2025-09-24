<?php
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'duhalingoweb';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error, 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo "An error occurred. Please try again later.";
    exit;
}
$conn->set_charset("utf8mb4");
?>