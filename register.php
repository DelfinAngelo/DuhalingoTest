<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if (empty($name) || empty($email) || empty($password) || !in_array($role, ['student', 'teacher'])) {
        header("Location: register.html?error=invalid_input");
        exit;
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    if (!$stmt) {
        error_log("Prepare failed for email check: " . $conn->error, 3, 'logs/db_errors.log');
        header("Location: register.html?error=database");
        exit;
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $stmt->close();
        header("Location: register.html?error=email_exists");
        exit;
    }
    $stmt->close();

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
    if (!$stmt) {
        error_log("Prepare failed for user insert: " . $conn->error, 3, 'logs/db_errors.log');
        header("Location: register.html?error=database");
        exit;
    }
    $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        header("Location: login.html?msg=registered");
    } else {
        header("Location: register.html?error=registration_failed");
    }
    exit;
}

header("Location: register.html?error=invalid_method");
exit;
?>