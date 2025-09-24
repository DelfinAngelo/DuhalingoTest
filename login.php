<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        header("Location: login.html?error=empty_fields");
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, email, password, role, points, streak_shields, streak, completed_lessons 
                            FROM users 
                            WHERE email = ?");
    if (!$stmt) {
        error_log("SQL prepare failed: " . $conn->error, 3, '../logs/db_errors.log');
        die("SQL prepare failed: " . $conn->error);
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'points' => (int)$user['points'],
            'streak_shields' => (int)$user['streak_shields'],
            'streak' => (int)$user['streak'],
            'completed_lessons' => $user['completed_lessons']
        ];

        // Backwards-compatible session keys
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'student') {
            header("Location: student/student_dashboard.php");
        } elseif ($user['role'] === 'teacher') {
            header("Location: teacher/teacher_dashboard.php");
        } else {
            header("Location: login.html?error=invalid_role");
        }
        exit;
    }

    header("Location: login.html?error=invalid_credentials");
    exit;
}

header("Location: login.html?error=invalid_method");
exit;
?>