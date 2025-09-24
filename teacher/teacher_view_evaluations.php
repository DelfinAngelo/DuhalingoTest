<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT e.*, u.name AS student_name, l.title AS lesson_title, l.melc_code, l.competency AS lesson_competency 
                        FROM evaluations e 
                        JOIN users u ON e.student_id = u.id 
                        JOIN lessons l ON e.lesson_id = l.id 
                        WHERE e.teacher_id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$evaluations = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Evaluations - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="container">
        <h1>View Evaluations</h1>
        <p>Review all evaluations you've submitted.</p>
        <?php if (empty($evaluations)): ?>
            <p>No evaluations found.</p>
        <?php else: ?>
            <?php foreach ($evaluations as $evaluation): ?>
                <div class="card">
                    <p><strong>Student:</strong> <?php echo htmlspecialchars($evaluation['student_name']); ?></p>
                    <p><strong>Lesson:</strong> <?php echo htmlspecialchars($evaluation['lesson_title']); ?></p>
                    <p><strong>MELC:</strong> <?php echo htmlspecialchars($evaluation['melc_code'] ?? 'N/A'); ?></p>
                    <p><strong>Competency:</strong> <?php echo htmlspecialchars($evaluation['lesson_competency']); ?></p>
                    <p><strong>Score:</strong> <?php echo htmlspecialchars($evaluation['score']); ?></p>
                    <p><strong>Feedback:</strong> <?php echo htmlspecialchars($evaluation['feedback'] ?? 'N/A'); ?></p>
                    <p><strong>Remarks:</strong> <?php echo htmlspecialchars($evaluation['remarks'] ?? 'N/A'); ?></p>
                    <p><strong>Competency Tags:</strong> <?php echo htmlspecialchars($evaluation['competency_tags'] ?: 'None'); ?></p>
                    <p><strong>Date:</strong> <?php echo date('Y-m-d H:i:s', strtotime($evaluation['created_at'])); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><a href="teacher_dashboard.php">← Back to Dashboard</a></p>
    </div>
</body>
</html>