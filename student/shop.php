<?php
session_start();
session_regenerate_id(true); // Regenerate session ID for security
include '../db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$error = '';
$success = '';

// Fetch available shop items
$stmt = $conn->prepare("SELECT id, name, type, cost, description FROM shop_items ORDER BY cost");
if (!$stmt) {
    error_log("Prepare failed for shop_items query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $error = "An error occurred. Please try again later.";
    $items = [];
} else {
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Fetch user's points
$stmt = $conn->prepare("SELECT points FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$current_points = $user['points'];

// Fetch user's inventory
$stmt = $conn->prepare("SELECT si.name, si.type, si.description, ui.acquired_at 
                        FROM user_inventory ui JOIN shop_items si ON ui.item_id = si.id 
                        WHERE ui.student_id = ?");
if (!$stmt) {
    error_log("Prepare failed for inventory query: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
    $error = "An error occurred while fetching inventory.";
    $inventory = [];
} else {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $inventory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Handle purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy'])) {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $stmt = $conn->prepare("SELECT cost, name FROM shop_items WHERE id = ?");
    if (!$stmt) {
        error_log("Prepare failed for item cost: " . $conn->error, 3, __DIR__ . '/logs/db_errors.log');
        $error = "An error occurred. Please try again later.";
    } else {
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($item) {
            $cost = $item['cost'];
            $item_name = $item['name'];
            if ($current_points >= $cost) {
                $conn->begin_transaction();
                try {
                    // Deduct points
                    $stmt = $conn->prepare("UPDATE users SET points = points - ? WHERE id = ?");
                    $stmt->bind_param("ii", $cost, $user_id);
                    $stmt->execute();
                    $stmt->close();

                    // Add to inventory
                    $stmt = $conn->prepare("INSERT INTO user_inventory (student_id, item_id, acquired_at) VALUES (?, ?, NOW())");
                    $stmt->bind_param("ii", $user_id, $item_id);
                    $stmt->execute();
                    $stmt->close();

                    // Add notification
                    $stmt = $conn->prepare("INSERT INTO notifications (student_id, message, created_at) VALUES (?, ?, NOW())");
                    $message = "You unlocked a new item: " . htmlspecialchars($item_name) . "! 🎉";
                    $stmt->bind_param("is", $user_id, $message);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();
                    $success = "Item purchased successfully!";
                    $_SESSION['user']['points'] = $current_points - $cost; // Update session
                    $current_points = $_SESSION['user']['points']; // Update local variable
                } catch (Exception $e) {
                    $conn->rollback();
                    error_log("Purchase failed: " . $e->getMessage(), 3, __DIR__ . '/logs/db_errors.log');
                    $error = "Failed to purchase item. Please try again.";
                }
            } else {
                $error = "Not enough points.";
            }
        } else {
            $error = "Invalid item.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shop - Duhalingo</title>
    <link rel="stylesheet" href="../css/student.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <div class="loading-screen" id="loading-screen"><div class="loader"></div></div>
    <nav class="navbar">
        <h1>🛒 Shop</h1>
        <div>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="student_progress.php">Progress</a>
            <a href="student_lessons.php">Lessons</a>
            <a href="student_quizzes.php">Quizzes</a>
            <a href="student_achievements.php">Achievements</a>
            <a href="student_notifications.php">Notifications</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    <div class="container">
        <h2>Shop</h2>
        <p><strong>Your Points:</strong> <?php echo htmlspecialchars($current_points); ?> ⭐</p>
        <?php if ($error): ?><p style="color: red;"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p style="color: green;" class="success"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
        
        <h3>Available Items</h3>
        <?php if (empty($items)): ?>
            <p>No items available in the shop.</p>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <div class="card">
                    <p><strong><?php echo htmlspecialchars($item['name']); ?></strong></p>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars($item['type']); ?></p>
                    <p><?php echo htmlspecialchars($item['description']); ?></p>
                    <p><strong>Cost:</strong> <?php echo htmlspecialchars($item['cost']); ?> ⭐</p>
                    <form method="post">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <button type="submit" name="buy" class="big-button green">Buy</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <h3>Your Inventory</h3>
        <?php if (empty($inventory)): ?>
            <p>You haven't purchased any items yet.</p>
        <?php else: ?>
            <div class="card">
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Acquired At</th>
                    </tr>
                    <?php foreach ($inventory as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['type']); ?></td>
                            <td><?php echo htmlspecialchars($item['description']); ?></td>
                            <td><?php echo date('Y-m-d H:i:s', strtotime($item['acquired_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
        <p><a href="student_dashboard.php" class="big-button blue">Back to Dashboard</a></p>
    </div>
    <script>
        window.addEventListener('load', () => {
            document.getElementById('loading-screen').classList.add('hidden');
            <?php if ($success): ?>
                confetti({ particleCount: 100, spread: 70, origin: { y: 0.6 } });
            <?php endif; ?>
        });
    </script>
</body>
</html>