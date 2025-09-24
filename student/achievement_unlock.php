<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';
include '../achievements.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$achievement_code = $_GET['code'] ?? '';
$student_id = $_SESSION['user']['id'];

if (!$achievement_code) {
    $error = "No achievement code provided.";
} else {
    // Check if achievement code exists
    $stmt = $conn->prepare("SELECT id FROM achievements WHERE code = ?");
    if (!$stmt) {
        error_log("Prepare failed for achievement check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $error = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("s", $achievement_code);
        $stmt->execute();
        $achievement = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$achievement) {
            $error = "Invalid achievement code.";
        } else {
            $unlocked = unlock_achievement_by_code($conn, $student_id, $achievement_code);
            if ($unlocked) {
                $stmt = $conn->prepare("SELECT name, description, points_reward FROM achievements WHERE code = ?");
                if (!$stmt) {
                    error_log("Prepare failed for achievement details: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
                    $error = "An error occurred. Please try again later.";
                } else {
                    $stmt->bind_param("s", $achievement_code);
                    $stmt->execute();
                    $achievement = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                }
            } else {
                $error = "Achievement already unlocked or invalid.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Achievement Unlocked - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>🏆 Achievement Unlocked</h1>
        <div>
            <a href="student/student_dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($error)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php elseif (isset($achievement) && $unlocked): ?>
            <div class="modal" id="achievement-modal">
                <img src="../images/badge.png" alt="Badge" style="width: 60px;">
                <h2>🎉 Achievement Unlocked!</h2>
                <p><strong><?php echo htmlspecialchars($achievement['name']); ?></strong></p>
                <p><?php echo htmlspecialchars($achievement['description']); ?></p>
                <p><strong>Points Earned:</strong> <?php echo $achievement['points_reward']; ?> ⭐</p>
                <button class="big-button blue" onclick="document.getElementById('achievement-modal').classList.add('hidden')">Close</button>
            </div>
        <?php else: ?>
            <p>No achievement unlocked or already unlocked.</p>
        <?php endif; ?>
        <p><a href="student/student_dashboard.php" class="big-button blue">Back to Dashboard</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
            <?php if (isset($achievement) && $unlocked): ?>
                confetti({ particleCount: 150, spread: 80, origin: { y: 0.6 } });
            <?php endif; ?>
        });
    </script>
</body>
</html>