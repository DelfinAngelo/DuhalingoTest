<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Fetch custom lessons for the student
$stmt = $conn->prepare("SELECT cl.id, cl.title, cl.content, u.name AS teacher_name 
                        FROM custom_lessons cl 
                        JOIN users u ON cl.teacher_id = u.id 
                        WHERE cl.student_id = ? ORDER BY cl.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$custom_lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Custom Lessons - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📘 Custom Lessons</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="student_lessons.php">Lessons</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Your Custom Lessons</h2>
        <?php if (empty($custom_lessons)): ?>
            <p>No custom lessons assigned yet. Check back later! 📘</p>
        <?php else: ?>
            <?php foreach ($custom_lessons as $lesson): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($lesson['title']); ?></strong></p>
                    <p><?php echo htmlspecialchars($lesson['content']); ?></p>
                    <p><strong>Assigned by:</strong> <?php echo htmlspecialchars($lesson['teacher_name']); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><a href="student_dashboard.php" class="big-button blue">Back to Dashboard</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>