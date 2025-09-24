<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$error = '';
$success = '';

// Ensure logs directory exists
$log_dir = __DIR__ . '/logs/';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0777, true);
    if (!is_dir($log_dir)) {
        $error = "Failed to create logs directory. Please check permissions.";
    }
}

// Handle module deletion
if (isset($_GET['delete'])) {
    $module_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("SELECT id FROM modules WHERE id = ? AND teacher_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for module check: " . $conn->error, 3, $log_dir . 'db_errors.log');
        $_SESSION['error'] = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("ii", $module_id, $teacher_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $_SESSION['error'] = "Invalid module or you do not have access to it.";
        } else {
            $stmt = $conn->prepare("DELETE FROM modules WHERE id = ? AND teacher_id = ?");
            if (!$stmt) {
                error_log("Prepare failed for module delete: " . $conn->error, 3, $log_dir . 'db_errors.log');
                $_SESSION['error'] = "An error occurred. Please try again later.";
            } else {
                $stmt->bind_param("ii", $module_id, $teacher_id);
                $stmt->execute();
                $_SESSION['success'] = "Module deleted successfully!";
            }
        }
        $stmt->close();
    }
    header("Location: teacher_manage_modules.php");
    exit;
}

// Handle file upload for modules
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['module_material'])) {
    $file = $_FILES['module_material'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $module_id = (int)($_POST['module_id'] ?? 0);
        $stmt = $conn->prepare("SELECT id FROM modules WHERE id = ? AND teacher_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $module_id, $teacher_id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $upload_dir = '../Uploads/';
                $file_name = basename($file['name']);
                $target_file = $upload_dir . 'module_' . $module_id . '_' . $file_name;
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    $stmt = $conn->prepare("INSERT INTO module_materials (module_id, teacher_id, file_path, uploaded_at) VALUES (?, ?, ?, NOW())");
                    if ($stmt) {
                        $stmt->bind_param("iis", $module_id, $teacher_id, $target_file);
                        $stmt->execute();
                        $stmt->close();
                        $success = "Material uploaded successfully!";
                    } else {
                        error_log("Prepare failed for module material insert: " . $conn->error, 3, $log_dir . 'db_errors.log');
                        $error = "An error occurred while saving to database.";
                    }
                } else {
                    $error = "Failed to move uploaded file. Please check directory permissions.";
                }
            } else {
                $error = "Invalid module or you do not have access to it.";
            }
            $stmt->close();
        } else {
            error_log("Prepare failed for module check: " . $conn->error, 3, $log_dir . 'db_errors.log');
            $error = "An error occurred. Please try again later.";
        }
    } else {
        $error = "File upload failed with error code " . $file['error'];
    }
}

// Fetch modules
$stmt = $conn->prepare("SELECT id, name, description, quarter FROM modules WHERE teacher_id = ? ORDER BY quarter ASC");
if (!$stmt) {
    error_log("Prepare failed for modules fetch: " . $conn->error, 3, $log_dir . 'db_errors.log');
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
    <title>Manage Modules - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Manage Modules</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_study_materials.php">Study Materials</a>
            <a href="teacher_manage_students.php">Students</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($_SESSION['error']) || $error): ?>
            <p style="color: red;"><?php echo htmlspecialchars($_SESSION['error'] ?? $error); ?></p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['success']) || $success): ?>
            <p style="color: green;"><?php echo htmlspecialchars($_SESSION['success'] ?? $success); ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <h2>Upload Material for Module</h2>
        <form method="post" enctype="multipart/form-data">
            <select name="module_id" required>
                <option value="">Select a Module</option>
                <?php foreach ($modules as $module): ?>
                    <option value="<?php echo $module['id']; ?>"><?php echo htmlspecialchars($module['name']) . ' (Quarter ' . htmlspecialchars($module['quarter']) . ')'; ?></option>
                <?php endforeach; ?>
            </select>
            <input type="file" name="module_material" accept=".pdf" required>
            <button type="submit" class="big-button green">Upload</button>
        </form>
        <h2>Manage Modules</h2>
        <?php if (empty($modules)): ?>
            <p>No modules yet.</p>
        <?php else: ?>
            <?php foreach ($modules as $module): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($module['name'] ?? 'Module ' . $module['id']); ?> (Quarter <?php echo htmlspecialchars($module['quarter']); ?>)</strong></p>
                    <p><?php echo htmlspecialchars($module['description'] ?? 'No description'); ?></p>
                    <a href="teacher_manage_lessons.php?module_id=<?php echo $module['id']; ?>" class="big-button blue">Manage Lessons</a>
                    <a href="teacher_manage_modules.php?delete=<?php echo $module['id']; ?>" class="big-button red" onclick="return confirm('Delete this module?');">Delete</a>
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