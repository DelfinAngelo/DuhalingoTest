<?php
session_start();
include '../db.php';
include '../helpers.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$achievements = get_achievements_for_student($conn, $user_id);

// Fetch user stats
$stmt = $conn->prepare("SELECT name, email, points, streak, streak_shields FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>👤 Profile</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Your Profile</h2>
        <div class="card">
            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Points:</strong> <?php echo $user['points']; ?> ⭐</p>
            <p><strong>Streak:</strong> <?php echo $user['streak']; ?> days 🔥</p>
            <p><strong>Streak Shields:</strong> <?php echo $user['streak_shields']; ?> 🛡️</p>
        </div>
        <h2>Achievements</h2>
        <?php if (empty($achievements)): ?>
            <p>No achievements unlocked yet. Keep learning! 🏆</p>
        <?php else: ?>
            <?php foreach ($achievements as $achievement): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($achievement['name']); ?></strong></p>
                    <p><?php echo htmlspecialchars($achievement['description']); ?></p>
                    <p><strong>Points Earned:</strong> <?php echo $achievement['points_reward']; ?> ⭐</p>
                    <p><strong>Unlocked on:</strong> <?php echo date('Y-m-d H:i:s', strtotime($achievement['unlocked_at'])); ?></p>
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