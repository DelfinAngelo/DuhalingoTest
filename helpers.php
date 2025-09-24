<?php
function get_user_stats($conn, $student_id) {
    $stmt = $conn->prepare("SELECT name, points, streak, completed_lessons FROM users WHERE id = ? AND role = 'student'");
    if (!$stmt) {
        error_log("Prepare failed for user stats: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        throw new Exception("Unable to fetch user stats");
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        throw new Exception("User not found");
    }
    return $user;
}

function get_achievements_for_student($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT a.name, a.description, a.points_reward, ua.unlocked_at
        FROM user_achievements ua
        JOIN achievements a ON ua.achievement_id = a.id
        WHERE ua.student_id = ?
        ORDER BY ua.unlocked_at DESC
    ");
    if (!$stmt) {
        error_log("Prepare failed for achievements fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        throw new Exception("Unable to fetch achievements");
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $achievements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $achievements;
}
?>