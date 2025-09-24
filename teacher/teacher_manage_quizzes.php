<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

// Verify lesson belongs to teacher's module
$stmt = $conn->prepare("SELECT l.id, l.module_id FROM lessons l JOIN modules m ON l.module_id = m.id WHERE l.id = ? AND m.teacher_id = ?");
if (!$stmt) {
    error_log("Prepare failed for lesson check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    header("Location: teacher_manage_modules.php");
    exit;
}
$stmt->bind_param("ii", $lesson_id, $teacher_id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$lesson) {
    $_SESSION['error'] = "Invalid lesson or you do not have access to it.";
    header("Location: teacher_manage_modules.php");
    exit;
}
$module_id = $lesson['module_id'];

// Fetch quizzes
$stmt = $conn->prepare("SELECT id, question, question_type, options, correct_answer, explanation, image_url FROM quizzes WHERE lesson_id = ?");
if (!$stmt) {
    error_log("Prepare failed for quizzes fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    header("Location: teacher_manage_lessons.php?module_id=$module_id");
    exit;
}
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle quiz creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $question = trim($_POST['question'] ?? '');
    $question_type = trim($_POST['question_type'] ?? 'multiple_choice');
    $options = trim($_POST['options'] ?? '');
    $correct_answer = trim($_POST['correct_answer'] ?? '');
    $explanation = trim($_POST['explanation'] ?? '');
    $image = null;

    // Check for duplicate question text (case-insensitive)
    $stmt = $conn->prepare("SELECT q.id FROM quizzes q JOIN lessons l ON q.lesson_id = l.id JOIN modules m ON l.module_id = m.id WHERE LOWER(q.question) = LOWER(?) AND m.teacher_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for duplicate question check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $error = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("si", $question, $teacher_id);
        $stmt->execute();
        $duplicate = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($duplicate) {
            $error = "This question already exists in another lesson. Please use a unique question.";
        } elseif (!empty($question) && !empty($options) && !empty($correct_answer)) {
            if (!empty($_FILES['image']['name'])) {
                $target_dir = "../images/";
                $image = basename($_FILES['image']['name']);
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image)) {
                    $error = "Failed to upload image.";
                }
            }
            if (!isset($error)) {
                $stmt = $conn->prepare("INSERT INTO quizzes (lesson_id, question, question_type, options, correct_answer, explanation, image_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                if (!$stmt) {
                    error_log("Prepare failed for quiz insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
                    $error = "An error occurred. Please try again later.";
                } else {
                    $stmt->bind_param("issssss", $lesson_id, $question, $question_type, $options, $correct_answer, $explanation, $image);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['success'] = "Quiz created successfully!";
                    header("Location: teacher_manage_quizzes.php?lesson_id=$lesson_id");
                    exit;
                }
            }
        } else {
            $error = "Please fill in all required fields.";
        }
    }
}

// Handle quiz deletion
if (isset($_GET['delete'])) {
    $quiz_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("SELECT q.id FROM quizzes q JOIN lessons l ON q.lesson_id = l.id JOIN modules m ON l.module_id = m.id WHERE q.id = ? AND l.id = ? AND m.teacher_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for quiz delete check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $_SESSION['error'] = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("iii", $quiz_id, $lesson_id, $teacher_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $_SESSION['error'] = "Invalid quiz or you do not have access to it.";
        } else {
            $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ? AND lesson_id = ?");
            if (!$stmt) {
                error_log("Prepare failed for quiz delete: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
                $_SESSION['error'] = "An error occurred. Please try again later.";
            } else {
                $stmt->bind_param("ii", $quiz_id, $lesson_id);
                $stmt->execute();
                $_SESSION['success'] = "Quiz deleted successfully!";
            }
        }
        $stmt->close();
    }
    header("Location: teacher_manage_quizzes.php?lesson_id=$lesson_id");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Quizzes - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>❓ Manage Quizzes</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_modules.php">Modules</a>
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
        <?php if (isset($error)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <h2>Create New Quiz</h2>
        <form method="post" enctype="multipart/form-data" onsubmit="return confirm('Warning: Quiz questions cannot be edited or deleted once saved. Proceed?');">
            <input type="text" name="question" placeholder="Question" required>
            <select name="question_type">
                <option value="multiple_choice">Multiple Choice</option>
                <option value="true_false">True/False</option>
            </select>
            <textarea name="options" placeholder="Options (comma-separated)" required></textarea>
            <input type="text" name="correct_answer" placeholder="Correct Answer" required>
            <textarea name="explanation" placeholder="Explanation"></textarea>
            <input type="file" name="image" accept="image/*">
            <button type="submit" name="create" class="big-button green">Create Quiz</button>
        </form>
        <h2>Quizzes for Lesson</h2>
        <?php if (empty($quizzes)): ?>
            <p>No quizzes yet. Create one above! 📝</p>
        <?php else: ?>
            <?php foreach ($quizzes as $quiz): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($quiz['question']); ?></strong></p>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars($quiz['question_type']); ?></p>
                    <p><strong>Options:</strong> <?php echo htmlspecialchars($quiz['options']); ?></p>
                    <p><strong>Correct:</strong> <?php echo htmlspecialchars($quiz['correct_answer']); ?></p>
                    <p><strong>Explanation:</strong> <?php echo htmlspecialchars($quiz['explanation'] ?? 'N/A'); ?></p>
                    <?php if ($quiz['image_url']): ?>
                        <img src="../images/<?php echo htmlspecialchars($quiz['image_url']); ?>" alt="Quiz Image">
                    <?php endif; ?>
                    <a href="teacher_manage_quizzes.php?lesson_id=<?php echo $lesson_id; ?>&delete=<?php echo $quiz['id']; ?>" class="big-button red" onclick="return confirm('Delete this quiz?');">Delete</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><a href="teacher_manage_lessons.php?module_id=<?php echo $module_id; ?>" class="big-button blue">Back to Lessons</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>