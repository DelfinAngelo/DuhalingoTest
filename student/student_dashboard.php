<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
$user_id = $user['id'];

// Fetch user's points
$stmt = $conn->prepare("SELECT points FROM users WHERE id = ?");
if (!$stmt) {
    error_log("Prepare failed for points query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $points = 0;
} else {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $points = $result['points'] ?? 0;
    $stmt->close();
}

// Fetch additional user details (e.g., email, created_at) if available
$stmt = $conn->prepare("SELECT email, created_at FROM users WHERE id = ?");
if (!$stmt) {
    error_log("Prepare failed for user details query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $email = 'Not available';
    $created_at = null;
} else {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_details = $stmt->get_result()->fetch_assoc();
    $email = $user_details['email'] ?? 'Not available';
    $created_at = $user_details['created_at'] ?? null;
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>🎓 Duhalingo Dashboard</h1>
        <div>
            <a href="student_lessons.php">Lessons</a>
            <a href="student_modules.php">Modules</a>
            <a href="student_quiz.php">Quizzes</a>
            <a href="achievements.php">Achievements</a>
            <a href="shop.php">Shop</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h2>
        <p><strong>Your Points:</strong> <?php echo htmlspecialchars($points); ?> ⭐</p>
        <div class="card">
            <h3>Your Profile</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
            <p><strong>Points:</strong> <?php echo htmlspecialchars($points); ?> ⭐</p>
            <?php if ($created_at): ?>
                <p><strong>Account Created:</strong> <?php echo date('Y-m-d H:i:s', strtotime($created_at)); ?></p>
            <?php endif; ?>
            <p><strong>Last Updated:</strong> 05:47 PM PST, Wednesday, September 24, 2025</p>
        </div>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>