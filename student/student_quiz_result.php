<?php
session_start();
include '../db.php';
include '../achievements.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;
$custom_lesson_id = isset($_GET['custom_lesson_id']) ? (int)$_GET['custom_lesson_id'] : 0;
$score = $_SESSION['score'] ?? 0;
$questions = $_SESSION['questions'] ?? [];
$answers = $_SESSION['answers'] ?? [];
$total = count($questions);
$percentage = ($total > 0) ? ($score / $total) * 100 : 0;
$pass_threshold = 75; // Example threshold

if ($percentage >= $pass_threshold) {
    // Update completed lessons
    $completed = json_decode($conn->query("SELECT completed_lessons FROM users WHERE id = $user_id")->fetch_assoc()['completed_lessons'] ?? '[]', true);
    if (!in_array($lesson_id, $completed)) {
        $completed[] = $lesson_id;
        $stmt = $conn->prepare("UPDATE users SET completed_lessons = ? WHERE id = ?");
        $stmt->bind_param("si", json_encode($completed), $user_id);
        $stmt->execute();
        $stmt->close();
    }
    // Unlock achievement
    unlock_achievement_by_code($conn, $user_id, 'lesson_master');
    // Add points
    $stmt = $conn->prepare("UPDATE users SET points = points + 50 WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

unset($_SESSION['score'], $_SESSION['questions'], $_SESSION['answers'], $_SESSION['current_question']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quiz Result - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>🏆 Quiz Result</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Your Score: <?php echo $score; ?> / <?php echo $total; ?> (<?php echo number_format($percentage, 2); ?>%)</h2>
        <?php if ($percentage >= $pass_threshold): ?>
            <p class="correct-feedback">Great job! You passed! 🎉 +50 points</p>
            <script>confetti({ particleCount: 150, spread: 80, origin: { y: 0.6 } });</script>
        <?php else: ?>
            <p class="incorrect-feedback">Keep trying! You can do better next time. 💪</p>
        <?php endif; ?>
        <h3>Review Answers</h3>
        <?php foreach ($questions as $index => $q): ?>
            <div class="card">
                <p><strong>Question:</strong> <?php echo htmlspecialchars($q['question']); ?></p>
                <p><strong>Your Answer:</strong> <?php echo htmlspecialchars($answers[$index] ?? 'None'); ?></p>
                <p><strong>Correct:</strong> <?php echo htmlspecialchars($q['correct_answer']); ?></p>
                <p><strong>Explanation:</strong> <?php echo htmlspecialchars($q['explanation'] ?? 'N/A'); ?></p>
            </div>
        <?php endforeach; ?>
        <a href="student_quiz.php?lesson_id=<?php echo $lesson_id; ?>&custom_lesson_id=<?php echo $custom_lesson_id; ?>" class="big-button yellow">Retry Quiz</a>
        <a href="student_dashboard.php" class="big-button blue">Back to Dashboard</a>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>