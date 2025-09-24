<?php
function unlock_achievement_by_code($conn, $student_id, $achievement_code) {
    $stmt = $conn->prepare("SELECT id FROM achievements WHERE code = ?");
    if (!$stmt) {
        error_log("Prepare failed for achievement check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return false;
    }
    $stmt->bind_param("s", $achievement_code);
    $stmt->execute();
    $achievement = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$achievement) {
        error_log("Achievement code $achievement_code not found", 3, __DIR__ . '/logs/db_errors.log');
        return false;
    }

    $achievement_id = $achievement['id'];
    $stmt = $conn->prepare("SELECT id FROM user_achievements WHERE student_id = ? AND achievement_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for user_achievements check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return false;
    }
    $stmt->bind_param("ii", $student_id, $achievement_id);
    $stmt->execute();
    $existing = $stmt->get_result()->num_rows;
    $stmt->close();

    if ($existing > 0) {
        return false; // Achievement already unlocked
    }

    $stmt = $conn->prepare("INSERT INTO user_achievements (student_id, achievement_id, unlocked_at) VALUES (?, ?, NOW())");
    if (!$stmt) {
        error_log("Prepare failed for user_achievements insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return false;
    }
    $stmt->bind_param("ii", $student_id, $achievement_id);
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        $stmt = $conn->prepare("INSERT INTO unlocked_achievements (student_id, achievement_id, unlocked_at) VALUES (?, ?, NOW())");
        if (!$stmt) {
            error_log("Prepare failed for unlocked_achievements insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
            return false;
        }
        $stmt->bind_param("ii", $student_id, $achievement_id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO notifications (student_id, message, created_at) VALUES (?, ?, NOW())");
        if (!$stmt) {
            error_log("Prepare failed for notifications insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
            return false;
        }
        $message = "Achievement unlocked: $achievement_code! 🎉";
        $stmt->bind_param("is", $student_id, $message);
        $stmt->execute();
        $stmt->close();
    }

    return $success;
}

function grant_surprise_bonus($conn, $student_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as attempt_count FROM quiz_attempts WHERE student_id = ? AND percentage = 100 AND attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    if (!$stmt) {
        error_log("Prepare failed for quiz_attempts check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return;
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $attempt_count = $result['attempt_count'];
    $stmt->close();

    $bonus_points = min($attempt_count * 5, 20);
    if ($bonus_points <= 0) {
        return;
    }

    // Check if backup already exists to prevent duplicates
    $stmt = $conn->prepare("SELECT id FROM quiz_attempts_backup WHERE student_id = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    if (!$stmt) {
        error_log("Prepare failed for quiz_attempts_backup check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return;
    }
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $backup_exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$backup_exists) {
        $stmt = $conn->prepare("INSERT INTO quiz_attempts_backup (id, student_id, quiz_id, score, percentage, attempt_time)
                                SELECT id, student_id, quiz_id, score, percentage, attempt_time FROM quiz_attempts WHERE student_id = ?");
        if (!$stmt) {
            error_log("Prepare failed for quiz_attempts_backup insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
            return;
        }
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO melc_progress_backup (id, student_id, lesson_id, mastery_percentage, mastered, last_updated)
                                SELECT id, student_id, lesson_id, mastery_percentage, mastered, last_updated FROM melc_progress WHERE student_id = ?");
        if (!$stmt) {
            error_log("Prepare failed for melc_progress_backup insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
            return;
        }
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $stmt->close();
    }

    $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id = ?");
    if (!$stmt) {
        error_log("Prepare failed for users update: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return;
    }
    $stmt->bind_param("ii", $bonus_points, $student_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO notifications (student_id, message, created_at) VALUES (?, ?, NOW())");
    if (!$stmt) {
        error_log("Prepare failed for notifications insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        return;
    }
    $message = "You earned $bonus_points bonus points! 🎉";
    $stmt->bind_param("is", $student_id, $message);
    $stmt->execute();
    $stmt->close();
}
?>