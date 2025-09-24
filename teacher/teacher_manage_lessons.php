<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$module_id = isset($_GET['module_id']) ? (int)$_GET['module_id'] : 0;
$quarter = isset($_GET['quarter']) ? $_GET['quarter'] : '';
$valid_quarters = ['1', '2', '3', '4'];
$error = '';
$success = '';

// Validate quarter
if ($quarter && !in_array($quarter, $valid_quarters)) {
    header("Location: teacher_manage_modules.php?error=invalid_quarter");
    exit;
}

// Fetch modules
$module_data = [];
if ($module_id > 0 && $module_id != 1) { // Exclude module_id=1
    $stmt = $conn->prepare("SELECT id, name, description FROM modules WHERE id = ? AND teacher_id = ?");
    if (!$stmt) {
        error_log("Prepare failed for module fetch: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $error = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("ii", $module_id, $teacher_id);
        $stmt->execute();
        $module = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($module) {
            $stmt = $conn->prepare("SELECT id, title, quarter, melc_code FROM lessons WHERE module_id = ?");
            $stmt->bind_param("i", $module['id']);
            $stmt->execute();
            $lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            foreach ($lessons as &$lesson) {
                $stmt = $conn->prepare("SELECT id, question, question_type, options, correct_answer, points, image_url, explanation, difficulty, pass_threshold, required_selections FROM quizzes WHERE lesson_id = ?");
                $stmt->bind_param("i", $lesson['id']);
                $stmt->execute();
                $lesson['quizzes'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            }
            $module['lessons'] = $lessons;
            $module_data[] = $module;
        } else {
            $error = "Module not found or you do not have permission to access it.";
        }
    }
} else {
    $query = "SELECT m.id, m.name, m.description FROM modules m WHERE m.teacher_id = ? AND m.id != 1"; // Exclude module_id=1
    if ($quarter) {
        $query .= " JOIN lessons l ON m.id = l.module_id WHERE l.quarter = ? AND m.teacher_id = ? AND m.id != 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sii", $quarter, $teacher_id, $teacher_id);
    } else {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $teacher_id);
    }
    $stmt->execute();
    $modules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($modules as $module) {
        $stmt = $conn->prepare("SELECT id, title, quarter, melc_code FROM lessons WHERE module_id = ?");
        $stmt->bind_param("i", $module['id']);
        $stmt->execute();
        $lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($lessons as &$lesson) {
            $stmt = $conn->prepare("SELECT id, question, question_type, options, correct_answer, points, image_url, explanation, difficulty, pass_threshold, required_selections FROM quizzes WHERE lesson_id = ?");
            $stmt->bind_param("i", $lesson['id']);
            $stmt->execute();
            $lesson['quizzes'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
        $module['lessons'] = $lessons;
        $module_data[] = $module;
    }
}

// Handle lesson creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_lesson'])) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $melc_code = trim($_POST['melc_code'] ?? '');
    $quarter = trim($_POST['quarter'] ?? '1');
    if (!empty($title) && $module_id > 0 && $module_id != 1) {
        $stmt = $conn->prepare("SELECT id FROM modules WHERE id = ? AND teacher_id = ?");
        $stmt->bind_param("ii", $module_id, $teacher_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $stmt = $conn->prepare("INSERT INTO lessons (module_id, title, content, quarter, melc_code) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $module_id, $title, $content, $quarter, $melc_code);
            $stmt->execute();
            $stmt->close();
            $success = "Lesson created successfully.";
        } else {
            $error = "Invalid module or you do not have permission to access it.";
        }
    } else {
        $error = "Please fill in all required fields or invalid module.";
    }
}

// Handle quiz creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_quiz'])) {
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    $question = trim($_POST['question'] ?? '');
    $question_type = trim($_POST['question_type'] ?? 'multiple_choice');
    $options = trim($_POST['options'] ?? '');
    $correct_answer = trim($_POST['correct_answer'] ?? '');
    $points = (int)($_POST['points'] ?? 1);
    $explanation = trim($_POST['explanation'] ?? '');
    $difficulty = trim($_POST['difficulty'] ?? 'medium');
    $pass_threshold = (int)($_POST['pass_threshold'] ?? 75);
    $required_selections = (int)($_POST['required_selections'] ?? 1);
    $image_url = '';

    $stmt = $conn->prepare("SELECT l.id FROM lessons l JOIN modules m ON l.module_id = m.id WHERE l.id = ? AND m.teacher_id = ? AND m.id != 1");
    $stmt->bind_param("ii", $lesson_id, $teacher_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $error = "Invalid lesson or you do not have permission to access it.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM quizzes WHERE question = ? AND lesson_id = ?");
        $stmt->bind_param("si", $question, $lesson_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "This question already exists in this lesson.";
        } else {
            if (!empty($_FILES['image']['name'])) {
                $target_dir = "../images/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $image_url = basename($_FILES['image']['name']);
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_url)) {
                    $error = "Failed to upload image.";
                    $image_url = '';
                }
            }
            $stmt = $conn->prepare("INSERT INTO quizzes (lesson_id, question, question_type, options, correct_answer, points, image_url, explanation, difficulty, pass_threshold, required_selections) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssssiii", $lesson_id, $question, $question_type, $options, $correct_answer, $points, $image_url, $explanation, $difficulty, $pass_threshold, $required_selections);
            $stmt->execute();
            $stmt->close();
            $success = "Quiz created successfully.";
        }
    }
}

// Handle quiz update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quiz'])) {
    $quiz_id = (int)($_POST['quiz_id'] ?? 0);
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    $question = trim($_POST['question'] ?? '');
    $question_type = trim($_POST['question_type'] ?? 'multiple_choice');
    $options = trim($_POST['options'] ?? '');
    $correct_answer = trim($_POST['correct_answer'] ?? '');
    $points = (int)($_POST['points'] ?? 1);
    $explanation = trim($_POST['explanation'] ?? '');
    $difficulty = trim($_POST['difficulty'] ?? 'medium');
    $pass_threshold = (int)($_POST['pass_threshold'] ?? 75);
    $required_selections = (int)($_POST['required_selections'] ?? 1);
    $image_url = $_POST['existing_image'] ?? '';

    $stmt = $conn->prepare("SELECT q.id FROM quizzes q JOIN lessons l ON q.lesson_id = l.id JOIN modules m ON l.module_id = m.id WHERE q.id = ? AND l.id = ? AND m.teacher_id = ? AND m.id != 1");
    $stmt->bind_param("iii", $quiz_id, $lesson_id, $teacher_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $error = "Invalid quiz or you do not have permission to access it.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM quizzes WHERE question = ? AND lesson_id = ? AND id != ?");
        $stmt->bind_param("sii", $question, $lesson_id, $quiz_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "This question already exists in this lesson.";
        } else {
            if (!empty($_FILES['image']['name'])) {
                $target_dir = "../images/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $image_url = basename($_FILES['image']['name']);
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_url)) {
                    $error = "Failed to upload image.";
                    $image_url = $_POST['existing_image'] ?? '';
                }
            }
            $stmt = $conn->prepare("UPDATE quizzes SET question = ?, question_type = ?, options = ?, correct_answer = ?, points = ?, image_url = ?, explanation = ?, difficulty = ?, pass_threshold = ?, required_selections = ? WHERE id = ?");
            $stmt->bind_param("sssssssisii", $question, $question_type, $options, $correct_answer, $points, $image_url, $explanation, $difficulty, $pass_threshold, $required_selections, $quiz_id);
            $stmt->execute();
            $stmt->close();
            $success = "Quiz updated successfully.";
        }
    }
}

// Handle lesson deletion
if (isset($_GET['delete_lesson'])) {
    $lesson_id = (int)$_GET['delete_lesson'];
    $stmt = $conn->prepare("SELECT l.id FROM lessons l JOIN modules m ON l.module_id = m.id WHERE l.id = ? AND m.teacher_id = ? AND m.id != 1");
    $stmt->bind_param("ii", $lesson_id, $teacher_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM lessons WHERE id = ?");
        $stmt->bind_param("i", $lesson_id);
        $stmt->execute();
        $stmt->close();
        $success = "Lesson deleted successfully.";
    } else {
        $error = "Invalid lesson or you do not have permission to access it.";
    }
}

// Handle quiz deletion
if (isset($_GET['delete_quiz'])) {
    $quiz_id = (int)$_GET['delete_quiz'];
    $lesson_id = (int)$_GET['lesson_id'];
    $stmt = $conn->prepare("SELECT q.id FROM quizzes q JOIN lessons l ON q.lesson_id = l.id JOIN modules m ON l.module_id = m.id WHERE q.id = ? AND l.id = ? AND m.teacher_id = ? AND m.id != 1");
    $stmt->bind_param("iii", $quiz_id, $lesson_id, $teacher_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ?");
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $stmt->close();
        $success = "Quiz deleted successfully.";
    } else {
        $error = "Invalid quiz or you do not have permission to access it.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Lessons - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Manage Lessons</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_manage_modules.php">Modules</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if ($error): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if ($success): ?>
            <p style="color: green;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
        <h2>Filter by Quarter</h2>
        <form method="get" action="teacher_manage_lessons.php">
            <input type="hidden" name="module_id" value="<?php echo $module_id; ?>">
            <select name="quarter">
                <option value="">All Quarters</option>
                <?php foreach ($valid_quarters as $q): ?>
                    <option value="<?php echo $q; ?>" <?php echo $quarter === $q ? 'selected' : ''; ?>>Quarter <?php echo $q; ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="big-button blue">Filter</button>
        </form>
        <?php if ($module_id > 0 && $module_id != 1 && !$error): ?>
            <h2>Create New Lesson</h2>
            <form method="post">
                <input type="text" name="title" placeholder="Lesson Title" required>
                <textarea name="content" placeholder="Lesson Content"></textarea>
                <input type="text" name="melc_code" placeholder="MELC Code">
                <select name="quarter">
                    <option value="1">1st Quarter</option>
                    <option value="2" <?php echo $module_id == 2 ? 'selected' : ''; ?>>2nd Quarter</option>
                    <option value="3">3rd Quarter</option>
                    <option value="4">4th Quarter</option>
                </select>
                <button type="submit" name="create_lesson" class="big-button green">Create Lesson</button>
            </form>
        <?php endif; ?>
        <h2>Modules and Lessons</h2>
        <?php if (empty($module_data)): ?>
            <p>No modules found.</p>
        <?php else: ?>
            <?php foreach ($module_data as $module): ?>
                <div class="card">
                    <h3><?php echo htmlspecialchars($module['name'] ?? 'Module ' . $module['id']); ?></h3>
                    <p><?php echo htmlspecialchars($module['description'] ?? 'No description'); ?></p>
                    <?php if (!empty($module['lessons'])): ?>
                        <h4>Lessons</h4>
                        <?php foreach ($module['lessons'] as $lesson): ?>
                            <div class="card">
                                <p><strong><?php echo htmlspecialchars($lesson['title']); ?></strong> (Quarter: <?php echo htmlspecialchars($lesson['quarter']); ?>, MELC: <?php echo htmlspecialchars($lesson['melc_code'] ?? 'N/A'); ?>)</p>
                                <a href="teacher_manage_lessons.php?delete_lesson=<?php echo $lesson['id']; ?>&module_id=<?php echo $module['id']; ?>" class="big-button red" onclick="return confirm('Delete this lesson?');">Delete Lesson</a>
                                <h4>Quizzes</h4>
                                <?php if (empty($lesson['quizzes'])): ?>
                                    <p>No quizzes yet. Add one below!</p>
                                <?php else: ?>
                                    <?php foreach ($lesson['quizzes'] as $quiz): ?>
                                        <div class="card">
                                            <p><strong>Question:</strong> <?php echo htmlspecialchars($quiz['question']); ?></p>
                                            <p><strong>Type:</strong> <?php echo htmlspecialchars($quiz['question_type']); ?></p>
                                            <p><strong>Options:</strong> <?php echo htmlspecialchars($quiz['options']); ?></p>
                                            <p><strong>Correct Answer(s):</strong> <?php echo htmlspecialchars($quiz['correct_answer']); ?></p>
                                            <p><strong>Points:</strong> <?php echo $quiz['points']; ?></p>
                                            <p><strong>Explanation:</strong> <?php echo htmlspecialchars($quiz['explanation'] ?? 'N/A'); ?></p>
                                            <p><strong>Difficulty:</strong> <?php echo htmlspecialchars($quiz['difficulty']); ?></p>
                                            <p><strong>Pass Threshold:</strong> <?php echo $quiz['pass_threshold']; ?>%</p>
                                            <p><strong>Required Selections:</strong> <?php echo $quiz['required_selections']; ?></p>
                                            <?php if ($quiz['image_url']): ?>
                                                <img src="../images/<?php echo htmlspecialchars($quiz['image_url']); ?>" alt="Quiz Image" style="max-width: 200px;">
                                            <?php endif; ?>
                                            <form method="post" enctype="multipart/form-data">
                                                <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">
                                                <input type="hidden" name="lesson_id" value="<?php echo $lesson['id']; ?>">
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
                                                    <select name="difficulty">
                                                        <option value="easy" <?php echo $quiz['difficulty'] === 'easy' ? 'selected' : ''; ?>>Easy</option>
                                                        <option value="medium" <?php echo $quiz['difficulty'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                                        <option value="hard" <?php echo $quiz['difficulty'] === 'hard' ? 'selected' : ''; ?>>Hard</option>
                                                    </select>
                                                </label>
                                                <label>Pass Threshold (%): <input type="number" name="pass_threshold" value="<?php echo $quiz['pass_threshold']; ?>" min="0" max="100" required></label>
                                                <label>Required Selections: <input type="number" name="required_selections" value="<?php echo $quiz['required_selections']; ?>" min="1" required></label>
                                                <label>Image: <input type="file" name="image" accept="image/*"></label>
                                                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($quiz['image_url']); ?>">
                                                <button type="submit" name="update_quiz" class="big-button green">Update Quiz</button>
                                            </form>
                                            <a href="teacher_manage_lessons.php?delete_quiz=<?php echo $quiz['id']; ?>&lesson_id=<?php echo $lesson['id']; ?>&module_id=<?php echo $module['id']; ?>" class="big-button red" onclick="return confirm('Delete this quiz?');">Delete Quiz</a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <h4>Add New Quiz</h4>
                                <form method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="lesson_id" value="<?php echo $lesson['id']; ?>">
                                    <label>Question: <textarea name="question" required></textarea></label>
                                    <label>Question Type: 
                                        <select name="question_type">
                                            <option value="multiple_choice">Multiple Choice</option>
                                            <option value="true_false">True/False</option>
                                            <option value="drag_and_drop">Drag and Drop</option>
                                        </select>
                                    </label>
                                    <label>Options (comma-separated): <textarea name="options" required></textarea></label>
                                    <label>Correct Answer(s) (comma-separated): <input type="text" name="correct_answer" required></label>
                                    <label>Points: <input type="number" name="points" value="1" min="1" required></label>
                                    <label>Explanation: <textarea name="explanation"></textarea></label>
                                    <label>Difficulty: 
                                        <select name="difficulty">
                                            <option value="easy">Easy</option>
                                            <option value="medium" selected>Medium</option>
                                            <option value="hard">Hard</option>
                                        </select>
                                    </label>
                                    <label>Pass Threshold (%): <input type="number" name="pass_threshold" value="75" min="0" max="100" required></label>
                                    <label>Required Selections: <input type="number" name="required_selections" value="1" min="1" required></label>
                                    <label>Image: <input type="file" name="image" accept="image/*"></label>
                                    <button type="submit" name="create_quiz" class="big-button green">Add Quiz</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No lessons yet. Create one above!</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><a href="teacher_manage_modules.php" class="big-button blue">Back to Modules</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>