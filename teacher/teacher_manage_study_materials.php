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

// Ensure uploads directory exists
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    if (!is_dir($upload_dir)) {
        $error = "Failed to create uploads directory. Please check permissions.";
    }
}

// Ensure logs directory exists
$log_dir = __DIR__ . '/logs/';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0777, true);
    if (!is_dir($log_dir)) {
        $error = "Failed to create logs directory. Please check permissions.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $file_path = '';

    $allowed_types = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0 && in_array($_FILES['file']['type'], $allowed_types)) {
        $upload_dir = '../uploads/';
        $file_path = basename($_FILES['file']['name']);
        $new_file_path = $upload_dir . 'processed_' . $file_path;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $new_file_path)) {
            $stmt = $conn->prepare("INSERT INTO materials (title, file_path) VALUES (?, ?)");
            if (!$stmt) {
                error_log("Prepare failed for materials insert: " . $conn->error, 3, $log_dir . 'db_errors.log');
                $error = "An error occurred. Please try again later.";
            } else {
                $stmt->bind_param("ss", $title, $new_file_path);
                $stmt->execute();
                $stmt->close();
                $success = "Material uploaded successfully.";
            }
        } else {
            error_log("Failed to upload file: " . $_FILES['file']['error'], 3, $log_dir . 'db_errors.log');
            $error = "Failed to move uploaded file. Please check directory permissions or file system errors.";
        }
    } else {
        $error = "Please upload a valid PDF or DOCX file. Error code: " . ($_FILES['file']['error'] ?? 'No file uploaded');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Materials - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Upload Materials</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_modules.php">Modules</a>
            <a href="teacher_manage_students.php">Students</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($error)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (isset($success)): ?>
            <p style="color: green;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <label>Title: <input type="text" name="title" required></label>
            <label>File (PDF/DOCX): <input type="file" name="file" accept=".pdf,.docx" required></label>
            <button type="submit" class="big-button green">Upload</button>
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