<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$lesson_id = (int)($_GET['lesson_id'] ?? 0);
$quarter = $_GET['quarter'] ?? 'Q1';
$score = (int)($_GET['score'] ?? 0);
$total = (int)($_GET['total'] ?? 0);
$threshold = (int)($_GET['threshold'] ?? 75);

// Fetch lesson title for display
$stmt = $conn->prepare("SELECT title FROM lessons WHERE id = ?");
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();
$lesson_title = $lesson['title'] ?? 'Unknown Lesson';
$stmt->close();

$percentage = ($total > 0) ? ($score / $total) * 100 : 0;
$needed_to_pass = ceil($total * ($threshold / 100));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Congratulations! - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>🎉 Congratulations!</h1>
        <div>
            <a href="student_lessons.php?quarter=<?php echo htmlspecialchars($quarter); ?>">Lessons</a>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <div class="modal">
            <h2>🎉 You Passed: <?php echo htmlspecialchars($lesson_title); ?>!</h2>
            <p>Your score: <?php echo $score; ?> / <?php echo $total; ?> (<?php echo number_format($percentage, 2); ?>%)</p>
            <p>Needed to pass: <?php echo $needed_to_pass; ?> correct answers</p>
            <button class="big-button blue" onclick="window.location.href='student_lessons.php?quarter=<?php echo htmlspecialchars($quarter); ?>'">Continue to Next Lesson</button>
        </div>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
            confetti({ particleCount: 150, spread: 80, origin: { y: 0.6 } });
        });
    </script>
</body>
</html>