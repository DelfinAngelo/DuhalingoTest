<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

// Verify quiz belongs to teacher's lesson
$stmt = $conn->prepare("SELECT q.id, q.question, q.question_type, q.options, q.correct_answer, q.points, q.image_url, q.explanation, q.difficulty, q.pass_threshold, q.required_selections, l.module_id 
                        FROM quizzes q 
                        JOIN lessons l ON q.lesson_id = l.id 
                        JOIN modules m ON l.module_id = m.id 
                        WHERE q.id = ? AND l.id = ? AND m.teacher_id = ?");
$stmt->bind_param("iii", $quiz_id, $lesson_id, $teacher_id);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quiz) {
    header("Location: teacher_manage_lessons.php?error=invalid_quiz");
    exit;
}

$module_id = $quiz['module_id'];

// Handle quiz update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $question = trim($_POST['question'] ?? '');
    $question_type = trim($_POST['question_type'] ?? 'multiple_choice');
    $options = trim($_POST['options'] ?? '');
    $correct_answer = trim($_POST['correct_answer'] ?? '');
    $points = (int)($_POST['points'] ?? 1);
    $explanation = trim($_POST['explanation'] ?? '');
    $difficulty = trim($_POST['difficulty'] ?? 'medium');
    $pass_threshold = (int)($_POST['pass_threshold'] ?? 75);
    $required_selections = (int)($_POST['required_selections'] ?? 1);
    $image_url = $quiz['image_url'];

    // Check for duplicate question
    $stmt = $conn->prepare("SELECT id FROM quizzes WHERE question = ? AND lesson_id = ? AND id != ?");
    $stmt->bind_param("sii", $question, $lesson_id, $quiz_id);
    $stmt->execute();
    $duplicate = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($duplicate) {
        $error = "This question already exists in this lesson.";
    } else {
        if (!empty($_FILES['image']['name'])) {
            $target_dir = "../images/";
            $image_url = basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_url);
        }
        $stmt = $conn->prepare("UPDATE quizzes SET question = ?, question_type = ?, options = ?, correct_answer = ?, points = ?, image_url = ?, explanation = ?, difficulty = ?, pass_threshold = ?, required_selections = ? WHERE id = ?");
        $stmt->bind_param("ssssisssiii", $question, $question_type, $options, $correct_answer, $points, $image_url, $explanation, $difficulty, $pass_threshold, $required_selections, $quiz_id);
        $stmt->execute();
        $stmt->close();
        header("Location: teacher_manage_lessons.php?module_id=$module_id&msg=quiz_updated");
        exit;
    }
}

// Handle quiz deletion
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ? AND lesson_id = ?");
    $stmt->bind_param("ii", $quiz_id, $lesson_id);
    $stmt->execute();
    $stmt->close();
    header("Location: teacher_manage_lessons.php?module_id=$module_id&msg=quiz_deleted");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Quiz - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>✏️ Edit Quiz</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_modules.php">Modules</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if (isset($error)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <h2>Edit Quiz Question</h2>
        <form method="post" enctype="multipart/form-data">
            <label>Question: <textarea name="question" required><?php echo htmlspecialchars($quiz['question']); ?></textarea></label>
            <label>Question Type: 
                <select name="question_type">
                    <option value="multiple_choice" <?php echo $quiz['question_type'] === 'multiple_choice' ? 'selected' : ''; ?>>Multiple Choice</option>
                    <option value="true_false" <?php echo $quiz['question_type'] === 'true_false' ? 'selected' : ''; ?>>True/False</option>
                    <option value="drag_and_drop" <?php echo $quiz['question_type'] === 'drag_and_drop' ? 'selected' : ''; ?>>Drag and Drop</option>
                </select>
            </label>
            <label>Options (comma-separated): <textarea name="options" required><?php echo htmlspecialchars($quiz['options']); ?></textarea></label>
            <label>Correct Answer(s) (comma-separated): <input type="text" name="correct_answer" value="<?php echo htmlspecialchars($quiz['correct_answer']); ?>" required></label>
            <label>Points: <input type="number" name="points" value="<?php echo $quiz['points']; ?>" min="1" required></label>
            <label>Explanation: <textarea name="explanation"><?php echo htmlspecialchars($quiz['explanation']); ?></textarea></label>
            <label>Difficulty: 
                <select name="difficultyursal Verification truncated for brevity)