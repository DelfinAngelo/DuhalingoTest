<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;
$lesson = null;

if ($lesson_id > 0) {
    $stmt = $conn->prepare("SELECT title, competency, melc_code, content, quarter FROM lessons WHERE id = ?");
    $stmt->bind_param("i", $lesson_id);
    $stmt->execute();
    $lesson = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lesson Content - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📝 Lesson Content</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="student_modules.php">Modules</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (!$lesson): ?>
            <p>Lesson not found. 😕</p>
        <?php else: ?>
            <h2><?php echo htmlspecialchars($lesson['title']); ?></h2>
            <p><strong>Competency:</strong> <?php echo htmlspecialchars($lesson['competency'] ?? 'N/A'); ?></p>
            <p><strong>MELC Code:</strong> <?php echo htmlspecialchars($lesson['melc_code'] ?? 'N/A'); ?></p>
            <p><strong>Quarter:</strong> <?php echo htmlspecialchars($lesson['quarter'] ?? 'N/A'); ?></p>
            <div class="card">
                <p><?php echo nl2br(htmlspecialchars($lesson['content'])); ?></p>
            </div>
            <a href="student_quiz.php?lesson_id=<?php echo $lesson_id; ?>" class="big-button yellow">Take Quiz</a>
        <?php endif; ?>
        <p><a href="student_lessons.php?module_id=<?php echo $lesson['module_id'] ?? ''; ?>" class="big-button blue">Back to Lessons</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>