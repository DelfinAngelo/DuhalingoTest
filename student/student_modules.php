<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

// Fetch modules
$result = $conn->query("SELECT id, name, description FROM modules ORDER BY name");
$modules = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Modules - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Modules</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="study_materials.php">Study Materials</a>
            <a href="shop.php">Shop</a>
            <a href="student_profile.php">Profile</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Modules</h2>
        <?php if (empty($modules)): ?>
            <p>No modules available. 📚</p>
        <?php else: ?>
            <?php foreach ($modules as $module): ?>
                <?php
                // Extract quarter number from module name (e.g., "Quarter 1" -> "1")
                $quarter = preg_match('/Quarter (\d)/i', $module['name'], $matches) ? $matches[1] : '';
                ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($module['name']); ?></strong></p>
                    <p><?php echo htmlspecialchars($module['description'] ?? 'No description'); ?></p>
                    <?php if ($quarter): ?>
                        <a href="student_lessons.php?quarter=<?php echo $quarter; ?>" class="big-button blue">View Lessons</a>
                    <?php else: ?>
                        <p>Invalid quarter for this module.</p>
                    <?php endif; ?>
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