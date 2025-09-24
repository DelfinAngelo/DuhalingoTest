<?php
session_start();
include '../db.php';
include '../achievements.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$lesson_id = (int)($_GET['lesson_id'] ?? 0);
$quarter = $_GET['quarter'] ?? 'Q1';
$question_index = (int)($_GET['question_index'] ?? 0);

if ($lesson_id <= 0) {
    $_SESSION['error'] = "Invalid lesson selected.";
    header("Location: student_lessons.php?quarter=Q1");
    exit;
}

// Fetch lesson
$stmt = $conn->prepare("SELECT * FROM lessons WHERE id = ? AND quarter = ?");
$stmt->bind_param("is", $lesson_id, $quarter);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();
if (!$lesson) {
    $_SESSION['error'] = "Lesson not found or incorrect quarter.";
    header("Location: student_lessons.php?quarter=Q1");
    exit;
}

// Check if previous lesson is mastered
if ($lesson_id > 1) {
    $prev_id = $lesson_id - 1;
    $stmt = $conn->prepare("SELECT mastered FROM melc_progress WHERE student_id = ? AND lesson_id = ?");
    $stmt->bind_param("ii", $student_id, $prev_id);
    $stmt->execute();
    $prev = $stmt->get_result()->fetch_assoc();
    if (!$prev || $prev['mastered'] == 0) {
        $_SESSION['error'] = "You must pass the previous lesson first.";
        header("Location: student_lessons.php?quarter=Q1");
        exit;
    }
}

// Fetch quizzes
$stmt = $conn->prepare("SELECT * FROM quizzes WHERE lesson_id = ? ORDER BY id");
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$result = $stmt->get_result();
$quizzes = [];
while ($row = $result->fetch_assoc()) {
    $quizzes[] = $row;
}
$stmt->close();

$total_questions = count($quizzes);
if ($total_questions == 0) {
    $_SESSION['error'] = "No questions available for this lesson.";
    header("Location: student_lessons.php?quarter=Q1");
    exit;
}

// Lesson-specific session key
$session_key = 'quiz_attempt_' . $lesson_id;

// Initialize session if not set or resetting
if (!isset($_SESSION[$session_key]) || isset($_GET['reset'])) {
    $_SESSION[$session_key] = [
        'lesson_id' => $lesson_id,
        'answers' => [],
        'score' => 0,
        'total' => $total_questions,
        'current_index' => 0,
        'pass_threshold' => $quizzes[0]['pass_threshold'] ?? 75,
        'feedback' => ''
    ];
}

$attempt = &$_SESSION[$session_key];

// Process submitted answer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $attempt['current_index'] < $total_questions) {
    $selected = $_POST['option'] ?? '';
    $current_quiz = $quizzes[$attempt['current_index']];
    $correct = $selected === $current_quiz['correct_option'];

    // Log the attempt
    $score = $correct ? 1 : 0;
    $percentage = $correct ? 100 : 0;
    $stmt = $conn->prepare("INSERT INTO quiz_attempts (student_id, quiz_id, score, percentage, attempt_time) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iidd", $student_id, $current_quiz['id'], $score, $percentage);
    $stmt->execute();

    // Log detailed question attempt
    $attempt_id = $conn->insert_id;
    $stmt = $conn->prepare("INSERT INTO question_attempts (student_id, quiz_id, attempt_id, selected_option, correct, attempt_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("iisii", $student_id, $current_quiz['id'], $attempt_id, $selected, $correct);
    $stmt->execute();

    // Update session
    if ($correct) {
        $attempt['score']++;
        $attempt['feedback'] = 'Correct! Great job!';
    } else {
        $attempt['feedback'] = 'Incorrect. The correct answer was ' . htmlspecialchars($current_quiz['correct_option']) . '.';
    }
    $attempt['answers'][$attempt['current_index']] = $selected;
    $attempt['current_index']++;

    if ($attempt['current_index'] >= $total_questions) {
        // Quiz complete
        $overall_percentage = ($attempt['score'] / $total_questions) * 100;
        $threshold = $attempt['pass_threshold'];

        // Check if progress exists, insert if not
        $stmt = $conn->prepare("SELECT id FROM melc_progress WHERE student_id = ? AND lesson_id = ?");
        $stmt->bind_param("ii", $student_id, $lesson_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO melc_progress (student_id, lesson_id, mastery_percentage, mastered) VALUES (?, ?, 0, 0)");
            $stmt->bind_param("ii", $student_id, $lesson_id);
            $stmt->execute();
        }

        // Update progress
        $mastered = ($overall_percentage >= $threshold) ? 1 : 0;
        $stmt = $conn->prepare("UPDATE melc_progress SET mastery_percentage = ?, mastered = ? WHERE student_id = ? AND lesson_id = ?");
        $stmt->bind_param("diii", $overall_percentage, $mastered, $student_id, $lesson_id);
        $stmt->execute();

        if ($mastered) {
            unlock_achievement_by_code($conn, $student_id, 'QUIZ_NOVICE');
            header("Location: congratulations.php?lesson_id=$lesson_id&quarter=$quarter");
        } else {
            header("Location: game_over.php?lesson_id=$lesson_id&quarter=$quarter");
        }
        unset($_SESSION[$session_key]);
        exit;
    } else {
        header("Location: student_quiz.php?lesson_id=$lesson_id&quarter=$quarter&question_index=" . ($attempt['current_index'] + 1));
        exit;
    }
}

// Override current index if specified
if ($question_index > 0 && $question_index <= $total_questions) {
    $attempt['current_index'] = $question_index - 1;
}

$current_index = $attempt['current_index'];
$show_results = $current_index >= $total_questions;
if ($show_results) {
    $overall_percentage = ($attempt['score'] / $total_questions) * 100;
    $threshold = $attempt['pass_threshold'];
    $mastered = $overall_percentage >= $threshold;
} else {
    $current_quiz = $quizzes[$current_index];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>❓ Quiz: <?php echo htmlspecialchars($lesson['title']); ?></h1>
        <div>
            <a href="student_lessons.php?quarter=Q1">Lessons</a>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <?php if ($show_results): ?>
            <h2>Quiz Results for <?php echo htmlspecialchars($lesson['title']); ?></h2>
            <p>You scored <?php echo $attempt['score']; ?> out of <?php echo $total_questions; ?> (<?php echo number_format($overall_percentage, 2); ?>%)</p>
            <p><?php echo $mastered ? '🎉 Congratulations! You passed!' : '😔 You didn\'t pass. Try again!'; ?></p>
            <a href="student_quiz.php?lesson_id=<?php echo $lesson_id; ?>&quarter=Q1&reset=1" class="big-button yellow retry-button">Retry Quiz</a>
            <a href="student_lessons.php?quarter=Q1" class="big-button blue">Back to Lessons</a>
        <?php else: ?>
            <h2>Quiz for <?php echo htmlspecialchars($lesson['title']); ?> (Question <?php echo $current_index + 1; ?> of <?php echo $total_questions; ?>)</h2>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo (($current_index + 1) / $total_questions) * 100; ?>%;"></div>
            </div>
            <div class="question-nav">
                <?php for ($i = 0; $i < $total_questions; $i++): ?>
                    <a href="student_quiz.php?lesson_id=<?php echo $lesson_id; ?>&quarter=Q1&question_index=<?php echo $i + 1; ?>" 
                       class="question-nav-link <?php echo $i === $current_index ? 'current' : (isset($attempt['answers'][$i]) ? 'answered' : ''); ?>">
                        <?php echo $i + 1; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php if (!empty($attempt['feedback'])): ?>
                <div class="<?php echo strpos($attempt['feedback'], 'Correct') === 0 ? 'correct-feedback' : 'incorrect-feedback'; ?>">
                    <?php echo htmlspecialchars($attempt['feedback']); ?>
                </div>
                <?php $attempt['feedback'] = ''; ?>
            <?php endif; ?>
            <div class="quiz-card">
                <p><?php echo htmlspecialchars($current_quiz['question']); ?></p>
                <?php if (!empty($current_quiz['image_url'])): ?>
                    <img src="../images/<?php echo htmlspecialchars($current_quiz['image_url']); ?>" alt="Question Image">
                <?php endif; ?>
                <form method="post">
                    <div class="quiz-option"><label><input type="radio" name="option" value="A" required> <?php echo htmlspecialchars($current_quiz['option_a']); ?></label></div>
                    <div class="quiz-option"><label><input type="radio" name="option" value="B" required> <?php echo htmlspecialchars($current_quiz['option_b']); ?></label></div>
                    <div class="quiz-option"><label><input type="radio" name="option" value="C" required> <?php echo htmlspecialchars($current_quiz['option_c']); ?></label></div>
                    <div class="quiz-option"><label><input type="radio" name="option" value="D" required> <?php echo htmlspecialchars($current_quiz['option_d']); ?></label></div>
                    <button type="submit" class="big-button green">Submit Answer</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
            <?php if (!empty($attempt['feedback'])): ?>
                setTimeout(() => {
                    document.querySelector('.correct-feedback, .incorrect-feedback')?.classList.add('fade-out');
                }, 2000);
            <?php endif; ?>
        });
    </script>
</body>
</html>