<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_evaluation'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    $score = (float)($_POST['score'] ?? 0);
    $comments = trim($_POST['comments'] ?? '');
    $melc_code = trim($_POST['melc_code'] ?? '');

    if ($student_id <= 0 || $lesson_id <= 0 || $score < 0 || $score > 100 || empty($melc_code)) {
        $error = "Invalid input.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM evaluations WHERE student_id = ? AND lesson_id = ?");
        $stmt->bind_param("ii", $student_id, $lesson_id);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $error = "Evaluation already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO evaluations (student_id, lesson_id, score, comments, melc_code, teacher_id, evaluation_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("iidsis", $student_id, $lesson_id, $score, $comments, $melc_code, $user['id']);
            if ($stmt->execute()) {
                $stmt_notify = $conn->prepare("INSERT INTO notifications (student_id, message, created_at) VALUES (?, ?, NOW())");
                $lesson_title_stmt = $conn->prepare("SELECT title FROM lessons WHERE id = ?");
                $lesson_title_stmt->bind_param("i", $lesson_id);
                $lesson_title_stmt->execute();
                $lesson_title = $lesson_title_stmt->get_result()->fetch_assoc()['title'];
                $lesson_title_stmt->close();
                $message = "Your attempt for " . htmlspecialchars($lesson_title) . " has been evaluated. Score: $score!";
                $stmt_notify->bind_param("is", $student_id, $message);
                $stmt_notify->execute();
                $stmt_notify->close();
                $success = "Evaluation added!";
            } else {
                $error = "Failed to add evaluation.";
            }
        }
        $stmt->close();
    }
}

$students = $conn->query("SELECT id, name FROM users WHERE role = 'student' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$lessons = $conn->query("SELECT id, title, melc_code FROM lessons ORDER BY title")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Evaluation - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen"><div class="loader"></div></div>
    <nav class="navbar">
        <h1>📝 Add Evaluation</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_view_evaluations.php">View Evaluations</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Add Evaluation</h2>
        <?php if ($error): ?><p style="color: red;"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p style="color: green;"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
        <form method="post">
            <label>Student: <select name="student_id" required>
                <option value="">Select Student</option>
                <?php foreach ($students as $student): ?>
                    <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name']); ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Lesson: <select name="lesson_id" required>
                <option value="">Select Lesson</option>
                <?php foreach ($lessons as $lesson): ?>
                    <option value="<?php echo $lesson['id']; ?>" data-melc="<?php echo htmlspecialchars($lesson['melc_code']); ?>">
                        <?php echo htmlspecialchars($lesson['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select></label>
            <label>MELC Code: <input type="text" name="melc_code" id="melc_code" readonly></label>
            <label>Score (0-100): <input type="number" name="score" min="0" max="100" required></label>
            <label>Comments: <textarea name="comments"></textarea></label>
            <button type="submit" name="create_evaluation" class="big-button green">Submit</button>
        </form>
        <p><a href="teacher_dashboard.php" class="big-button blue">Back</a></p>
    </div>
    <script>
        window.addEventListener('load', () => { document.getElementById('loading-screen').classList.add('hidden'); });
        document.querySelector('select[name="lesson_id"]').addEventListener('change', function() {
            document.getElementById('melc_code').value = this.options[this.selectedIndex].dataset.melc || '';
        });
    </script>
</body>
</html>