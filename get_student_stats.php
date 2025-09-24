<?php
// get_student_stats.php
session_start();
header('Content-Type: application/json');

include 'db.php';

// Safe JSON decode function
function safe_json_decode($s) {
    if (is_null($s) || $s === '') return [];
    $d = json_decode($s, true);
    return is_array($d) ? $d : [];
}

// Accept both session formats for backward compatibility
$user_id = null;
$role = null;
if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'] ?? null;
    $role = $_SESSION['user']['role'] ?? null;
} else {
    $user_id = $_SESSION['user_id'] ?? null;
    $role = $_SESSION['role'] ?? null;
}

if (!$user_id || $role !== 'student') {
    http_response_code(403);
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

// Fetch latest user data
$stmt = $conn->prepare("SELECT points, streak, completed_lessons FROM users WHERE id = ?");
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $conn->error]);
    exit();
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$completed_lessons = safe_json_decode($user_data['completed_lessons'] ?? null);

// Fetch MELC progress
$stmt = $conn->prepare("SELECT melc_code, attempts, percent, mastered FROM melc_progress WHERE student_id = ?");
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $conn->error]);
    exit();
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$melc_progress = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch quiz summary
$stmt = $conn->prepare("SELECT COUNT(*) as attempts, AVG(percentage) as avg_percentage FROM quiz_attempts WHERE user_id = ?");
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $conn->error]);
    exit();
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$quiz_summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch total lessons
$stmt = $conn->prepare("SELECT COUNT(*) as total_lessons FROM lessons");
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $conn->error]);
    exit();
}
$stmt->execute();
$total_lessons = $stmt->get_result()->fetch_assoc()['total_lessons'];
$stmt->close();

$progress_percentage = $total_lessons > 0 ? (count($completed_lessons) / $total_lessons) * 100 : 0;

echo json_encode([
    "points" => (int)$user_data['points'],
    "streak" => (int)$user_data['streak'],
    "completed_lessons" => count($completed_lessons),
    "total_lessons" => (int)$total_lessons,
    "progress_percentage" => number_format($progress_percentage, 2),
    "quiz_attempts" => (int)$quiz_summary['attempts'],
    "avg_percentage" => $quiz_summary['attempts'] > 0 ? number_format($quiz_summary['avg_percentage'], 2) : null,
    "melc_progress" => $melc_progress
]);
?>