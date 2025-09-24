<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.html");
    exit;
}

$user = $_SESSION['user'];
$lesson_id = $_GET['lesson_id'] ?? '';
$stmt = $conn->prepare("SELECT title FROM lessons WHERE id = ?");
$stmt->bind_param("s", $lesson_id);
$stmt->execute();
$lesson = $stmt->fetch_assoc();

$score = $_SESSION['score'] ?? 0;
$questions = $_SESSION['questions'] ?? [];
$answers = $_SESSION['answers'] ?? [];
$total = count($questions);
$percentage = ($total > 0) ? ($score / $total) * 100 : 0;

if ($percentage >= 70) { // Assuming PASSING_SCORE is 70
    $completed_lessons = json_decode($conn->query("SELECT completed_lessons FROM users WHERE id = {$user['id']}")->fetch_assoc()['completed_lessons'] ?? '[]', true);
    if (!in_array($lesson_id, $completed_lessons)) {
        $completed_lessons[] = $lesson_id;
        $stmt = $conn->prepare("UPDATE users SET completed_lessons = ?, points = points + 50 WHERE id = ?");
        $stmt->bind_param("si", json_encode($completed_lessons), $user['id']);
        $stmt->execute();
    }
}

unset($_SESSION['score'], $_SESSION['questions'], $_SESSION['answers'], $_SESSION['current_question']);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Quiz Results</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="container">
        <h1>Quiz Results</h1>
        <p>Lesson: <?php echo $lesson['title'] ?? 'Unknown'; ?></p>
        <p>Score: <?php echo $score; ?> / <?php echo $total; ?> (<?php echo number_format($percentage, 2); ?>%)</p>
        <p>Status: <?php echo $percentage >= 70 ? 'Passed' : 'Failed'; ?></p>
        <?php if ($percentage >= 70): ?>
            <p>Congratulations! You've earned 50 points! 🌟</p>
        <?php endif; ?>
        <h3>Review</h3>
        <?php foreach ($questions as $index => $question): ?>
            <div>
                <p><strong>Question <?php echo $index + 1; ?>:</strong> <?php echo $question['question']; ?></p>
                <p><strong>Your Answer:</strong> <?php echo $answers[$index] ?? 'No answer'; ?></p>
                <p><strong>Correct Answer:</strong> <?php echo $question['correct_answer']; ?></p>
                <?php if ($question['explanation']): ?>
                    <p><strong>Explanation:</strong> <?php echo $question['explanation']; ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <p><a href="student_modules.php">Back to Modules</a></p>
    </div>
</body>
</html>