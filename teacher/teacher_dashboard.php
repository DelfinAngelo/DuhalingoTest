<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch module count
$stmt = $conn->prepare("SELECT COUNT(*) as module_count FROM modules WHERE teacher_id = ?");
if (!$stmt) {
    error_log("Prepare failed for module count: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $module_count = 0;
} else {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $module_count = $stmt->get_result()->fetch_assoc()['module_count'];
    $stmt->close();
}

// Fetch student count
$stmt = $conn->prepare("SELECT COUNT(*) as student_count FROM users WHERE role = 'student'");
if (!$stmt) {
    error_log("Prepare failed for student count: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $student_count = 0;
} else {
    $stmt->execute();
    $student_count = $stmt->get_result()->fetch_assoc()['student_count'];
    $stmt->close();
}

// Fetch recent activity
$stmt = $conn->prepare("
    SELECT u.name, l.title, qa.score, qa.percentage, qa.attempt_time
    FROM quiz_attempts qa
    JOIN users u ON qa.student_id = u.id
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN modules m ON l.module_id = m.id
    WHERE m.teacher_id = ?
    ORDER BY qa.attempt_time DESC
    LIMIT 5
");
if (!$stmt) {
    error_log("Prepare failed for recent activity: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $recent_activity = [];
} else {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $recent_activity = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>🏫 Teacher Dashboard</h1>
        <div>
            <a href="teacher_modules.php">Modules</a>
            <a href="teacher_manage_students.php">Students</a>
            <a href="teacher_manage_study_materials.php">Study Materials</a>
            <a href="teacher_melc_tracking.php">MELC Tracking</a>
            <a href="teacher_top_missed_questions.php">Missed Questions</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="dashboard">
        <?php if (isset($_SESSION['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user']['name']); ?>!</h2>
        <div class="card">
            <h3>Overview</h3>
            <p><strong>Modules Created:</strong> <?php echo htmlspecialchars($module_count); ?></p>
            <p><strong>Students Enrolled:</strong> <?php echo htmlspecialchars($student_count); ?></p>
        </div>
        <div class="card">
            <h3>Recent Student Activity</h3>
            <?php if (empty($recent_activity)): ?>
                <p>No recent activity.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Student</th>
                        <th>Lesson</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Date</th>
                    </tr>
                    <?php foreach ($recent_activity as $activity): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($activity['name']); ?></td>
                            <td><?php echo htmlspecialchars($activity['title']); ?></td>
                            <td><?php echo htmlspecialchars($activity['score']); ?></td>
                            <td><?php echo htmlspecialchars($activity['percentage']); ?>%</td>
                            <td><?php echo htmlspecialchars($activity['attempt_time']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
        <p><a href="teacher_manage_modules.php" class="big-button blue">Manage Modules</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>