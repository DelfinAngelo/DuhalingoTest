<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT u.id, u.name FROM users u WHERE u.role = 'student'");
if (!$stmt) {
    error_log("Prepare failed for users fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $students = [];
} else {
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$MELC_CODES = [
    "MT1LC-Ia-b-1.1" => "Use basic greetings and introductions in Hiligaynon",
    "MT1LC-Ia-b-1.2" => "Recognize common classroom expressions",
    "MT1LC-Ia-b-1.3" => "Identify simple questions and responses"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MELC Tracking - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📊 MELC Tracking</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_modules.php">Modules</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>MELC Tracking</h2>
        <p>Track student mastery of MELC competencies.</p>
        <?php if (isset($_SESSION['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if (empty($students)): ?>
            <p>No students found.</p>
        <?php else: ?>
            <?php foreach ($students as $student): ?>
                <div class="card">
                    <p><strong>Student:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                    <h3>MELC Progress</h3>
                    <?php
                    $stmt = $conn->prepare("SELECT l.melc_code, mp.mastery_percentage, mp.mastered 
                                            FROM melc_progress mp JOIN lessons l ON mp.lesson_id = l.id 
                                            WHERE mp.student_id = ?");
                    if (!$stmt) {
                        error_log("Prepare failed for melc_progress fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
                        echo '<p style="color: red;">Error fetching progress.</p>';
                        continue;
                    }
                    $stmt->bind_param("i", $student['id']);
                    $stmt->execute();
                    $melc_progress = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt->close();

                    if (empty($melc_progress)): ?>
                        <p>No MELC progress yet.</p>
                    <?php else: ?>
                        <?php foreach ($melc_progress as $progress): ?>
                            <?php if (array_key_exists($progress['melc_code'], $MELC_CODES)): ?>
                                <p><strong><?php echo htmlspecialchars($progress['melc_code']); ?>:</strong> 
                                   <?php echo htmlspecialchars($MELC_CODES[$progress['melc_code']]); ?> - 
                                   <?php echo $progress['mastered'] ? 'Mastered' : "In Progress (Score: {$progress['mastery_percentage']}%)"; ?>
                                </p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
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