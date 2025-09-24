<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch lessons for the teacher
$stmt = $conn->prepare("SELECT l.id, l.title FROM lessons l JOIN modules m ON l.module_id = m.id WHERE m.teacher_id = ?");
if (!$stmt) {
    error_log("Prepare failed for lessons fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $_SESSION['error'] = "An error occurred. Please try again later.";
    $lessons = [];
} else {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    $melc_code = trim($_POST['melc_code'] ?? '');
    $question = trim($_POST['question'] ?? '');
    $options = trim($_POST['options'] ?? '');
    $correct_answer = trim($_POST['correct_answer'] ?? '');
    $explanation = trim($_POST['explanation'] ?? '');
    $question_type = trim($_POST['question_type'] ?? 'multiple_choice');
    $competency = trim($_POST['competency'] ?? '');
    $points = (int)($_POST['points'] ?? 1);
    $difficulty = trim($_POST['difficulty'] ?? 'medium');
    $pass_threshold = (int)($_POST['pass_threshold'] ?? 75);
    $image_url = '';

    // Verify lesson belongs to teacher
    $stmt = $conn->prepare("SELECT l.id FROM lessons l JOIN modules m ON l.module_id = m.id WHERE l.id = ? AND m.teacher_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for lesson check: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $error = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("ii", $lesson_id, $teacher_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $error = "Invalid lesson or you do not have access to it.";
        }
        $stmt->close();
    }

    if (!isset($error)) {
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
                if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                    $upload_dir = '../images/';
                    $image_url = basename($_FILES['image']['name']);
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_url)) {
                        $error = "Failed to upload image.";
                    }
                }
                if (!isset($error)) {
                    $stmt = $conn->prepare("INSERT INTO quizzes (lesson_id, melc_code, question, options, correct_answer, explanation, question_type, competency, image_url, points, difficulty, pass_threshold) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$stmt) {
                        error_log("Prepare failed for quiz insert: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
                        $error = "An error occurred. Please try again later.";
                    } else {
                        $stmt->bind_param("issssssssssi", $lesson_id, $melc_code, $question, $options, $correct_answer, $explanation, $question_type, $competency, $image_url, $points, $difficulty, $pass_threshold);
                        $stmt->execute();
                        $stmt->close();
                        $success = "Question added successfully.";
                    }
                }
            } else {
                $error = "Please fill in all required fields.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quiz Customizer - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>🛠 Quiz Customizer</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_modules.php">Modules</a>
            <a href="teacher_create_lesson.php">Create Lesson</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Add a Quiz Question</h2>
        <?php if (isset($success)): ?>
            <p style="color: green;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" onsubmit="return confirm('Warning: Quiz questions cannot be edited or deleted once saved. Proceed?');">
            <label>Lesson: 
                <select name="lesson_id" required>
                    <option value="">Select Lesson</option>
                    <?php foreach ($lessons as $lesson): ?>
                        <option value="<?php echo $lesson['id']; ?>"><?php echo htmlspecialchars($lesson['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>MELC Code: <input type="text" name="melc_code" required></label>
            <label>Question: <textarea name="question" required></textarea></label>
            <label>Options (comma-separated): <input type="text" name="options" required></label>
            <label>Correct Answer: <input type="text" name="correct_answer" required></label>
            <label>Explanation: <textarea name="explanation"></textarea></label>
            <label>Question Type: 
                <select name="question_type">
                    <option value="multiple_choice">Multiple Choice</option>
                    <option value="true_false">True/False</option>
                    <option value="drag_and_drop">Drag and Drop</option>
                </select>
            </label>
            <label>Competency: <textarea name="competency" required></textarea></label>
            <label>Points: <input type="number" name="points" value="1" min="1"></label>
            <label>Pass Threshold (%): <input type="number" name="pass_threshold" value="75" min="0" max="100"></label>
            <label>Difficulty: 
                <select name="difficulty">
                    <option value="easy">Easy</option>
                    <option value="medium" selected>Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </label>
            <label>Image: <input type="file" name="image" accept="image/*"></label>
            <button type="submit" class="big-button green">Add Question</button>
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