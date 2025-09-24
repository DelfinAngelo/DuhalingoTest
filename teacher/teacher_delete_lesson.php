<?php
// File: teacher/teacher_delete_lesson.php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$module_id = $_GET['module_id'] ?? '';
$error = '';
$success = '';

if ($module_id) {
    $conn->begin_transaction();
    try {
        // Delete from lessons table
        $stmt = $conn->prepare("DELETE FROM lessons WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Prepare failed for lessons deletion: " . $conn->error);
        }
        $stmt->bind_param("i", $module_id);
        $stmt->execute();
        $stmt->close();

        // Delete from custom_lessons table
        $stmt = $conn->prepare("DELETE FROM custom_lessons WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Prepare failed for custom_lessons deletion: " . $conn->error);
        }
        $stmt->bind_param("i", $module_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $success = "Lesson deleted successfully.";
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Lesson deletion failed: " . $e->getMessage(), 3, '../logs/db_errors.log');
        $error = "Failed to delete lesson. Please try again.";
    }
} else {
    $error = "No lesson specified for deletion.";
}

// Store feedback in session for display on redirect
$_SESSION['delete_error'] = $error;
$_SESSION['delete_success'] = $success;

header("Location: teacher_modules.php");
exit;
?>