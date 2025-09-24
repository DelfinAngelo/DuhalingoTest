<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];

// Fetch study materials
try {
    $stmt = $conn->prepare("SELECT id, title, file_path FROM materials ORDER BY title");
    $stmt->execute();
    $materials = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log("Error fetching materials: " . $e->getMessage());
    $materials = [];
    $_SESSION['error_message'] = "Error loading study materials: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Study Materials - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Study Materials</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="student_modules.php">Modules</a>
            <a href="shop.php">Shop</a>
            <a href="student_profile.php">Profile</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Study Materials</h2>
        <p>Download or view additional resources to aid your learning!</p>
        <?php if (isset($_SESSION['error_message'])): ?>
            <p class="error-feedback"><?php echo htmlspecialchars($_SESSION['error_message']); ?></p>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        <?php if (empty($materials)): ?>
            <p>No study materials available yet. 📖</p>
        <?php else: ?>
            <?php foreach ($materials as $material): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($material['title']); ?></strong></p>
                    <a href="../Uploads/<?php echo htmlspecialchars($material['file_path']); ?>" class="big-button blue" download>Download</a>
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