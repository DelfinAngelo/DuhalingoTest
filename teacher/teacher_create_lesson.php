<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch modules for the teacher
$stmt = $conn->prepare("SELECT id, name FROM modules WHERE teacher_id = ? ORDER BY name");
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

// Handle lesson creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $module_id = (int)($_POST['module_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $melc_code = trim($_POST['melc_code'] ?? '');
    $quarter = (int)($_POST['quarter'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    // Verify module belongs to teacher
    $stmt = $conn->prepare("SELECT id FROM modules WHERE id = ? AND teacher_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for module check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $_SESSION['error'] = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("ii", $module_id, $teacher_id);
        $stmt->execute();
        $module_exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$module_exists) {
            $_SESSION['error'] = "Invalid module or you do not have access to it.";
        } elseif (empty($title) || empty($melc_code) || !in_array($quarter, [1, 2, 3, 4])) {
            $_SESSION['error'] = "Please fill in all required fields and select a valid quarter.";
        } else {
            $stmt = $conn->prepare("INSERT INTO lessons (module_id, title, melc_code, quarter, description) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) {
                error_log("Prepare failed for lesson insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
                $_SESSION['error'] = "An error occurred. Please try again later.";
            } else {
                $stmt->bind_param("issis", $module_id, $title, $melc_code, $quarter, $description);
                $stmt->execute();
                $stmt->close();
                $_SESSION['success'] = "Lesson created successfully!";
                header("Location: teacher_manage_lessons.php?module_id=$module_id");
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Lesson - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📝 Create Lesson</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_modules.php">Modules</a>
            <a href="teacher_quiz_customizer.php">Customize Quizzes</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($_SESSION['error'])): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <p style="color: green;"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <h2>Create New Lesson</h2>
        <form method="post">
            <label>Module:
                <select name="module_id" required>
                    <option value="">Select Module</option>
                    <?php foreach ($modules as $module): ?>
                        <option value="<?php echo $module['id']; ?>"><?php echo htmlspecialchars($module['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Title: <input type="text" name="title" required></label>
            <label>MELC Code: <input type="text" name="melc_code" required></label>
            <label>Quarter:
                <select name="quarter" required>
                    <option value="">Select Quarter</option>
                    <option value="1">1</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="4">4</option>
                </select>
            </label>
            <label>Description: <textarea name="description"></textarea></label>
            <button type="submit" class="big-button green">Create Lesson</button>
        </form>
        <p><a href="teacher_dashboard.php" class="big-button blue">Back to Dashboard</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>