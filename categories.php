<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$feedback = '';
// Handle new category creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['category_name'])) {
    $name = trim($_POST['category_name']);
    // For simplicity, all user-created categories are at the 'topic' level
    $level = 'topic'; 

    $stmt = $conn->prepare("INSERT INTO categories (name, level) VALUES (?, ?)");
    $stmt->bind_param('ss', $name, $level);
    if ($stmt->execute()) {
        $feedback = "Category '".htmlspecialchars($name)."' created successfully!";
    } else {
        $feedback = "Error creating category.";
    }
}

// Fetch all categories to display
$categories = [];
$result = $conn->query("SELECT name, level FROM categories ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <h1>Manage Categories</h1>
        <nav>
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <a href="admin_dashboard.php">Dashboard</a>
            <?php elseif ($_SESSION['role'] == 'faculty'): ?>
                <a href="faculty_dashboard.php">Dashboard</a>
            <?php else: ?>
                <a href="student_dashboard.php">Dashboard</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </nav>

    </header>
    <main>
        <div class="form-container">
            <h2>Create New Category</h2>
            <?php if ($feedback): ?><p><?= $feedback ?></p><?php endif; ?>
            <form action="categories.php" method="post">
                <label for="category_name">Category Name</label>
                <input type="text" name="category_name" id="category_name" required>
                <input type="submit" value="Create Category" class="btn">
            </form>
        </div>

        <div class="category-list">
            <h2>Existing Categories</h2>
            <ul>
                <?php foreach ($categories as $cat): ?>
                    <li><?= htmlspecialchars($cat['name']) ?> (<?= htmlspecialchars($cat['level']) ?>)</li>
                <?php endforeach; ?>
            </ul>
        </div>
    </main>
    <footer><p>&copy; 2025 College Notebook</p></footer>
</body>
</html>
