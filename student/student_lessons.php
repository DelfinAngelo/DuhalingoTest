<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$quarter = isset($_GET['quarter']) ? trim($_GET['quarter']) : '';

// Validate quarter
$valid_quarters = ['1', '2', '3', '4'];
$query = "SELECT id, title, content, quarter, melc_code, competency FROM lessons";
$params = [];
if (in_array($quarter, $valid_quarters)) {
    if ($quarter == '1') {
        $query .= " WHERE quarter IS NULL OR quarter = ?";
        $params[] = $quarter;
    } else {
        $query .= " WHERE quarter = ?";
        $params[] = $quarter;
    }
}
$query .= " ORDER BY quarter ASC, id ASC"; // Changed to order by quarter then id

// Fetch lessons
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param("s", $quarter);
}
$stmt->execute();
$lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch student's progress for locking and retake button
$stmt = $conn->prepare("SELECT lesson_id, mastered FROM melc_progress WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$progress = [];
while ($row = $result->fetch_assoc()) {
    $progress[$row['lesson_id']] = $row;
}
$stmt->close();

// Map quarter to display format
$display_quarter_map = [
    '1' => '1st Quarter',
    '2' => '2nd Quarter',
    '3' => '3rd Quarter',
    '4' => '4th Quarter',
    '' => 'All Quarters'
];
$display_quarter = $display_quarter_map[$quarter] ?? 'All Quarters';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lessons - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📚 Lessons - <?php echo htmlspecialchars($display_quarter); ?></h1>
        <div>
            <a href="student_modules.php">Modules</a>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Your Lessons - <?php echo htmlspecialchars($display_quarter); ?></h2>
        <div>
            <a href="student_lessons.php" class="big-button blue">All Lessons</a>
            <a href="student_lessons.php?quarter=1" class="big-button blue">1st Quarter</a>
            <a href="student_lessons.php?quarter=2" class="big-button blue">2nd Quarter</a>
            <a href="student_lessons.php?quarter=3" class="big-button blue">3rd Quarter</a>
            <a href="student_lessons.php?quarter=4" class="big-button blue">4th Quarter</a>
        </div>
        <?php if (empty($lessons)): ?>
            <p>No lessons available for <?php echo htmlspecialchars($display_quarter); ?>. 😔</p>
        <?php else: ?>
            <?php foreach ($lessons as $lesson): 
                $locked = false;
                if ($lesson['id'] > 1) {
                    $prev_id = $lesson['id'] - 1;
                    $locked = !isset($progress[$prev_id]) || $progress[$prev_id]['mastered'] == 0;
                }
            ?>
                <div class="card <?php if ($locked) echo 'locked'; ?>">
                    <?php if ($locked): ?>
                        <div class="overlay">🔒 Locked (Pass previous lesson first)</div>
                    <?php endif; ?>
                    <p><strong><?php echo htmlspecialchars($lesson['title']); ?></strong></p>
                    <p><strong>Quarter:</strong> <?php echo htmlspecialchars($display_quarter_map[$lesson['quarter']] ?? $lesson['quarter'] ?? '1st Quarter'); ?></p>
                    <p><strong>MELC Code:</strong> <?php echo htmlspecialchars($lesson['melc_code'] ?? 'N/A'); ?></p>
                    <p><strong>Competency:</strong> <?php echo htmlspecialchars($lesson['competency'] ?? 'N/A'); ?></p>
                    <p><?php echo htmlspecialchars($lesson['content'] ?? 'No content'); ?></p>
                    <?php if (!$locked): ?>
                        <a href="student_quiz.php?lesson_id=<?php echo $lesson['id']; ?>&quarter=1" class="big-button blue">
                            <?php echo isset($progress[$lesson['id']]) && $progress[$lesson['id']]['mastered'] ? 'Retake Quiz' : 'Take Quiz'; ?>
                        </a>
                    <?php else: ?>
                        <button disabled class="big-button gray">Locked</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><a href="student_dashboard.php" class="big-button blue">Back to Dashboard</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>