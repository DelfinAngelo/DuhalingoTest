<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch all-time top missed questions
$stmt = $conn->prepare("
    SELECT q.question, COUNT(*) as total_misses, SUM(CASE WHEN qa.correct = 0 THEN 1 ELSE 0 END) as misses, 
           COUNT(qa.id) as total_attempts, 
           ROUND((SUM(CASE WHEN qa.correct = 0 THEN 1 ELSE 0 END) / COUNT(qa.id)) * 100, 2) as miss_rate
    FROM question_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN modules m ON l.module_id = m.id
    WHERE m.teacher_id = ?
    GROUP BY q.id, q.question
    ORDER BY misses DESC
    LIMIT 10
");
if (!$stmt) {
    error_log("Prepare failed for all-time missed questions: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $all_time_missed = [];
} else {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $all_time_missed = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Fetch top missed questions by quarter
$stmt = $conn->prepare("
    SELECT l.quarter, q.question, COUNT(*) as total_misses, SUM(CASE WHEN qa.correct = 0 THEN 1 ELSE 0 END) as misses, 
           COUNT(qa.id) as total_attempts, 
           ROUND((SUM(CASE WHEN qa.correct = 0 THEN 1 ELSE 0 END) / COUNT(qa.id)) * 100, 2) as miss_rate
    FROM question_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN modules m ON l.module_id = m.id
    WHERE m.teacher_id = ?
    GROUP BY l.quarter, q.id, q.question
    ORDER BY l.quarter, misses DESC
");
if (!$stmt) {
    error_log("Prepare failed for quarterly missed questions: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $quarterly_missed = [];
} else {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $quarterly_missed = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Top Missed Questions - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📊 Top Missed Questions</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_modules.php">Modules</a>
            <a href="teacher_create_lesson.php">Create Lesson</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="dashboard">
        <?php if (isset($_SESSION['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <h2>All-Time Top Missed Questions</h2>
        <?php if (empty($all_time_missed)): ?>
            <p>No missed questions data available.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Question</th>
                    <th>Misses</th>
                    <th>Total Attempts</th>
                    <th>Miss Rate (%)</th>
                </tr>
                <?php foreach ($all_time_missed as $missed): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($missed['question']); ?></td>
                        <td><?php echo htmlspecialchars($missed['misses']); ?></td>
                        <td><?php echo htmlspecialchars($missed['total_attempts']); ?></td>
                        <td><?php echo htmlspecialchars($missed['miss_rate']); ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        
        <h2>Top Missed Questions by Quarter</h2>
        <?php if (empty($quarterly_missed)): ?>
            <p>No quarterly missed questions data available.</p>
        <?php else: ?>
            <?php $current_quarter = null; ?>
            <?php foreach ($quarterly_missed as $missed): ?>
                <?php if ($current_quarter !== $missed['quarter']): ?>
                    <?php if ($current_quarter !== null): ?>
                        </table>
                        </div>
                    <?php endif; ?>
                    <h3>Quarter <?php echo htmlspecialchars($missed['quarter']); ?></h3>
                    <div class="card">
                    <table>
                        <tr>
                            <th>Question</th>
                            <th>Misses</th>
                            <th>Total Attempts</th>
                            <th>Miss Rate (%)</th>
                        </tr>
                    <?php $current_quarter = $missed['quarter']; ?>
                <?php endif; ?>
                <tr>
                    <td><?php echo htmlspecialchars($missed['question']); ?></td>
                    <td><?php echo htmlspecialchars($missed['misses']); ?></td>
                    <td><?php echo htmlspecialchars($missed['total_attempts']); ?></td>
                    <td><?php echo htmlspecialchars($missed['miss_rate']); ?>%</td>
                </tr>
            <?php endforeach; ?>
            </table>
            </div>
        <?php endif; ?>
        <p><a href="teacher_dashboard.php" class="big-button blue">Back to Dashboard</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>