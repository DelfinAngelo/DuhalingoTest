<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch students
$stmt = $conn->prepare("SELECT id, name, email, points, streak, completed_lessons FROM users WHERE role = 'student' ORDER BY name");
if (!$stmt) {
    error_log("Prepare failed for students fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $students = [];
} else {
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>👩‍🎓 Manage Students</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_modules.php">Modules</a>
            <a href="teacher_manage_study_materials.php">Study Materials</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($_SESSION['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <h2>Your Students</h2>
        <?php if (empty($students)): ?>
            <p>No students registered yet. 😔</p>
        <?php else: ?>
            <?php foreach ($students as $student): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($student['name']); ?></strong> (<?php echo htmlspecialchars($student['email']); ?>)</p>
                    <p><strong>Points:</strong> <?php echo htmlspecialchars($student['points']); ?> ⭐</p>
                    <p><strong>Streak:</strong> <?php echo htmlspecialchars($student['streak']); ?> days 🔥</p>
                    <p><strong>Completed Lessons:</strong> <?php echo htmlspecialchars($student['completed_lessons']); ?> 📘</p>
                </div>
            <?php endforeach; ?>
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