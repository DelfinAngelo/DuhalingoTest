<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$error = '';
$student_data = null;

// Fetch student profile
if ($student_id > 0) {
    $stmt = $conn->prepare("SELECT u.id, u.name, u.email, u.completed_lessons, AVG(mp.mastery_percentage) as avg_progress 
                           FROM users u 
                           LEFT JOIN melc_progress mp ON u.id = mp.student_id 
                           WHERE u.id = ? AND u.role = 'student'");
    if (!$stmt) {
        error_log("Prepare failed for student profile: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $error = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $student_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Profile - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>👤 Student Profile</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_modules.php">Modules</a>
            <a href="teacher_create_lesson.php">Create Lesson</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="dashboard">
        <h2>Student Profile</h2>
        <?php if ($error): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php elseif ($student_id <= 0): ?>
            <p style="color: red;">Invalid student ID.</p>
        <?php elseif (!$student_data): ?>
            <p>No data found for student ID <?php echo htmlspecialchars($student_id); ?>.</p>
        <?php else: ?>
            <div class="card">
                <h3>Student Details</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($student_data['name'] ?? 'N/A'); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($student_data['email'] ?? 'N/A'); ?></p>
                <p><strong>Average Progress:</strong> <?php echo htmlspecialchars(number_format($student_data['avg_progress'] ?? 0, 2)); ?>%</p>
                <p><strong>Completed Lessons:</strong> <?php echo htmlspecialchars($student_data['completed_lessons'] ?? 0); ?></p>
            </div>
        <?php endif; ?>
        <p><a href="teacher_view_progress.php" class="big-button blue">Back to Progress</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>