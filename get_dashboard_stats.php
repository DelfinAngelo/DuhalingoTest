<?php
session_start();
header('Content-Type: application/json');

include 'db.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
$user_id = $user['id'];

$response = [];

if ($role === 'student') {
    // Fetch student stats
    // [Modified] Added streak_shields and analytics data
    $stmt = $conn->prepare("SELECT points, streak, streak_shields, completed_lessons FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    $completed_lessons = $result['completed_lessons'] ? json_decode($result['completed_lessons'], true) : [];

    $stmt = $conn->prepare("SELECT COUNT(*) as total_lessons FROM lessons");
    $stmt->execute();
    $total_lessons = $stmt->get_result()->fetch_assoc()['total_lessons'];

    $stmt = $conn->prepare("SELECT COUNT(*) as attempts, AVG(percentage) as avg_percentage FROM quiz_attempts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $quiz_summary = $stmt->get_result()->fetch_assoc();

    $stmt = $conn->prepare("SELECT melc_code, attempts, percent, mastered FROM melc_progress WHERE student_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $melc_progress = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // [New] Fetch analytics for Data Science visualization
    $stmt = $conn->prepare("
        SELECT DATE(attempt_time) as attempt_date, AVG(percentage) as avg_score
        FROM quiz_attempts
        WHERE user_id = ?
        GROUP BY DATE(attempt_time)
        ORDER BY attempt_date ASC
        LIMIT 7
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $analytics = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $progress_percentage = $total_lessons > 0 ? (count($completed_lessons) / $total_lessons) * 100 : 0;

    $response = [
        'name' => $user['name'],
        'points' => $result['points'],
        'streak' => $result['streak'],
        'streak_shields' => $result['streak_shields'],
        'completed_lessons' => count($completed_lessons),
        'total_lessons' => $total_lessons,
        'quiz_attempts' => $quiz_summary['attempts'],
        'avg_quiz_score' => $quiz_summary['attempts'] > 0 ? round($quiz_summary['avg_percentage'], 2) : null,
        'progress_percentage' => round($progress_percentage, 2),
        'melc_progress' => $melc_progress,
        'analytics' => $analytics
    ];

} elseif ($role === 'teacher') {
    // Fetch teacher stats
    $stmt = $conn->prepare("SELECT COUNT(*) as total_students FROM users WHERE role = 'student'");
    $stmt->execute();
    $total_students = $stmt->get_result()->fetch_assoc()['total_students'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total_evaluations FROM evaluations WHERE teacher_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $total_evaluations = $stmt->get_result()->fetch_assoc()['total_evaluations'];

    // [New] Fetch analytics for teacher dashboard
    $stmt = $conn->prepare("
        SELECT l.melc_code, AVG(qa.percentage) as avg_score
        FROM quiz_attempts qa
        JOIN lessons l ON qa.lesson_id = l.id
        GROUP BY l.melc_code
        LIMIT 5
    ");
    $stmt->execute();
    $analytics = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $response = [
        'name' => $user['name'],
        'total_students' => $total_students,
        'total_evaluations' => $total_evaluations,
        'analytics' => $analytics
    ];

} else {
    $response = ['error' => 'Invalid role'];
}

echo json_encode($response);
?>