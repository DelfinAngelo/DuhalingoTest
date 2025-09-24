<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch modules
$stmt = $conn->prepare("SELECT id, name, description FROM modules WHERE teacher_id = ? ORDER BY name");
if (!$stmt) {
    error_log("Prepare failed for modules fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $modules = [];
} else {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $modules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Modules - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Modules</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_quiz_customizer.php">Customize Quizzes</a>
            <a href="teacher_create_lesson.php">Create Lesson</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="dashboard">
        <h2>Manage Modules</h2>
        <?php if (isset($_SESSION['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if (empty($modules)): ?>
            <p>No modules available.</p>
        <?php else: ?>
            <?php foreach ($modules as $module): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($module['name'] ?? 'Module ' . $module['id']); ?></strong></p>
                    <p><?php echo htmlspecialchars($module['description'] ?? 'No description'); ?></p>
                    <a href="teacher_manage_lessons.php?module_id=<?php echo $module['id']; ?>" class="big-button blue">Manage Lessons</a>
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