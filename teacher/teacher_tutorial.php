<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Tutorial - Duhalingo</title>
    <link rel="stylesheet" href="../css/teacher.css">
</head>
<body>
    <div class="loading-screen" id="loading-screen">
        <div class="loader"></div>
    </div>
    <nav class="navbar">
        <h1>📖 Teacher Tutorial</h1>
        <div>
            <a href="teacher_dashboard.php">Dashboard</a>
            <a href="teacher_modules.php">Modules</a>
            <a href="teacher_quiz_customizer.php">Customize Quizzes</a>
            <a href="teacher_create_lesson.php">Create Lesson</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="dashboard">
        <h2>Teacher Tutorial</h2>
        <div class="card">
            <h3>How to Use the Teacher Dashboard</h3>
            <p>Welcome to the Duhalingo Teacher Dashboard! Follow these steps to get started:</p>
            <ol>
                <li>
                    <strong>Create or Upload a Lesson</strong><br>
                    Go to <a href="teacher_create_lesson.php">Create Lesson</a>. Upload a PDF or DOCX file, select a quarter, and choose a MELC code to align the lesson with curriculum standards.
                </li>
                <li>
                    <strong>Add Quiz Questions</strong><br>
                    Visit <a href="teacher_quiz_customizer.php">Customize Quizzes</a>. Select a lesson, enter the question, add answer options, set the correct answer, choose a question type (multiple-choice, drag-and-drop, or true/false), and optionally upload an image. Note: You can only add questions, not delete them.
                </li>
                <li>
                    <strong>Students Take Quizzes</strong><br>
                    Students access lessons and quizzes through their dashboard. Each question attempt is automatically logged in the <strong>question_attempts</strong> table, including whether they answered correctly.
                </li>
                <li>
                    <strong>Track Student Struggles</strong><br>
                    On the <a href="teacher_dashboard.php">Teacher Dashboard</a>, check the <strong>Top Missed Questions</strong> panel. This lists the questions students miss most often, including the question text, any images, total misses, attempts, and the miss rate percentage. Use this to identify concepts that need reteaching.
                </li>
                <li>
                    <strong>Understand the Graphs</strong><br>
                    The dashboard includes visual graphs to help you monitor performance:
                    <ul>
                        <li><strong>Class Performance by MELC (Bar Chart):</strong> Shows average student scores for each MELC code, helping you see which curriculum areas are strong or weak.</li>
                        <li><strong>Quiz Difficulty Analytics (Bar Chart):</strong> Displays average scores and time taken for quizzes by difficulty (easy, medium, hard). This helps you gauge if quizzes are appropriately challenging.</li>
                    </ul>
                    These graphs provide a quick overview of class progress and highlight trends, making it easier to plan targeted lessons or reviews.
                </li>
                <li>
                    <strong>Support Student Motivation</strong><br>
                    Students can buy <strong>Retry Pass</strong> (retake a quiz without losing streak) and <strong>Hint Token</strong> (eliminate two wrong answers in a question) from the <strong>shop_items</strong> table using points. When students achieve a perfect quiz score or unlock an achievement, they see confetti and a celebratory popup to keep them motivated.
                </li>
            </ol>
            <p><a href="teacher_dashboard.php">← Back to Dashboard</a></p>
        </div>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
        });
    </script>
</body>
</html>