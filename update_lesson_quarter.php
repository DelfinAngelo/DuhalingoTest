<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$lesson_id = $_POST['lesson_id'] ?? '';
$quarter = $_POST['quarter'] ?? '';
$error = '';
$success = '';

if ($lesson_id && in_array($quarter, ['1st', '2nd', '3rd', '4th'])) {
    $stmt = $conn->prepare("UPDATE lessons SET quarter = ? WHERE id = ?");
    if (!$stmt) {
        $error = "Prepare failed: " . $conn->error;
    } else {
        $stmt->bind_param("ss", $quarter, $lesson_id);
        $ok = $stmt->execute();
        $stmt->close();
        if ($ok) {
            $success = "Lesson moved to $quarter quarter successfully.";
        } else {
            $error = "Failed to move lesson.";
        }
    }
} else {
    $error = "Invalid lesson ID or quarter.";
}

// Store feedback in session for display on redirect
$_SESSION['update_error'] = $error;
$_SESSION['update_success'] = $success;

header("Location: teacher/teacher_manage_lessons.php");
exit;
?>