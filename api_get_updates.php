<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include 'db.php';
include 'helpers.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$student_id = (int)($_GET['student_id'] ?? 0);
if ($student_id !== $_SESSION['user']['id']) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$data = [];

try {
    $data['user'] = get_user_stats($conn, $student_id);
} catch (Exception $e) {
    error_log("Error fetching user stats: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to fetch user data']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT e.evaluation_date, e.score, e.comments, e.melc_code, l.title AS lesson_title 
                            FROM evaluations e JOIN lessons l ON e.lesson_id = l.id 
                            WHERE e.student_id = ? ORDER BY e.evaluation_date DESC LIMIT 5");
    if (!$stmt) {
        error_log("Prepare failed for evaluations query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        throw new Exception('Unable to fetch evaluations');
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $data['evaluations'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching evaluations: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to fetch evaluations']);
    exit;
}

try {
    $data['achievements'] = get_achievements_for_student($conn, $student_id);
} catch (Exception $e) {
    error_log("Error fetching achievements: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to fetch achievements']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT message, created_at FROM notifications 
                            WHERE student_id = ? ORDER BY created_at DESC LIMIT 5");
    if (!$stmt) {
        error_log("Prepare failed for notifications query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        throw new Exception('Unable to fetch notifications');
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $data['notifications'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching notifications: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to fetch notifications']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT si.name, si.type, si.description 
                            FROM user_inventory ui JOIN shop_items si ON ui.item_id = si.id 
                            WHERE ui.student_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for inventory query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        throw new Exception('Unable to fetch inventory');
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $data['inventory'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching inventory: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to fetch inventory']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT l.title, mp.mastery_percentage, mp.mastered 
                            FROM melc_progress mp JOIN lessons l ON mp.lesson_id = l.id 
                            WHERE mp.student_id = ? ORDER BY mp.last_updated DESC LIMIT 5");
    if (!$stmt) {
        error_log("Prepare failed for melc_progress query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        throw new Exception('Unable to fetch MELC progress');
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $data['melc_progress'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching MELC progress: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to fetch MELC progress']);
    exit;
}

echo json_encode($data);
exit;