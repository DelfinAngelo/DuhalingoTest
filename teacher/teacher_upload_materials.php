<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $file_path = '';
    $allowed_types = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0 && in_array($_FILES['file']['type'], $allowed_types)) {
        $upload_dir = '../Uploads/';
        $file_path = basename($_FILES['file']['name']);
        move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $file_path);

        $stmt = $conn->prepare("INSERT INTO materials (teacher_id, title, description, file_path) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user['id'], $title, $description, $file_path);
        $stmt->execute();
        $stmt->close();
        $success = "Material uploaded successfully.";
    } else {
        $error = "Please upload a valid PDF or DOCX file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Materials</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="container">
        <h1>Upload Materials</h1>
        <?php if (isset($error)): ?><p style="color:red;"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if (isset($success)): ?><p style="color:green;"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <label>Title: <input type="text" name="title" required></label>
            <label>Description: <textarea name="description"></textarea></label>
            <label>File (PDF/DOCX): <input type="file" name="file" accept=".pdf,.docx" required></label>
            <button type="submit">Upload</button>
        </form>
        <p><a href="teacher_dashboard.php">← Back to Dashboard</a></p>
    </div>
</body>
</html>