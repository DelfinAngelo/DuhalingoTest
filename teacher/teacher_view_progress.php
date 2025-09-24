<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
$result = $conn->query("SELECT id, name, points, completed_lessons FROM users WHERE role = 'student'");
$students = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Student Progress - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="container">
        <h1>Student Progress</h1>
        <p>View your students’ learning progress.</p>
        <?php if (empty($students)): ?>
            <p>No students found.</p>
        <?php else: ?>
            <?php foreach ($students as $student): ?>
                <div class="card">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                    <p><strong>Points:</strong> <?php echo htmlspecialchars($student['points']); ?></p>
                    <p><strong>Completed Lessons:</strong> <?php echo count(json_decode($student['completed_lessons'] ?? '[]', true)); ?></p>
                    <a href="teacher_student_profile.php?student_id=<?php echo $student['id']; ?>">View Profile</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><a href="teacher_dashboard.php">← Back to Dashboard</a></p>
    </div>
</body>
</html>