<?php
session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- Fetch categories for the filter dropdown ---
$categories = [];
$cat_result = $conn->query("SELECT id, name FROM categories ORDER BY name");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// --- Get filter and sort parameters from URL ---
$filter_category = $_GET['category'] ?? '';
$sort_order = $_GET['sort'] ?? 'pinned';

// Base query
$sql = "SELECT n.id, n.title, n.upload_date, n.downloads, n.is_pinned, c.name AS category_name, u.email AS author_email
        FROM notes n
        JOIN users u ON n.user_id = u.id
        LEFT JOIN categories c ON n.category_id = c.id
        WHERE n.status = 'approved'";

// Determine the ORDER BY clause first
$order_by_sql = " ORDER BY n.is_pinned DESC, n.upload_date DESC"; // Default
if ($sort_order === 'downloads') {
    $order_by_sql = " ORDER BY n.is_pinned DESC, n.downloads DESC";
} elseif ($sort_order === 'rating') {
    // Note: True rating sort is complex. Using downloads as a proxy.
    $order_by_sql = " ORDER BY n.is_pinned DESC, n.downloads DESC";
}

// Check if a valid, numeric category is provided for filtering
if (!empty($filter_category) && is_numeric($filter_category)) {
    // If so, append the WHERE clause and prepare to bind one integer parameter
    $sql .= " AND n.category_id = ?";
    $sql .= $order_by_sql; // Append order by
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $filter_category);
} else {
    // If no category is selected, prepare the query without a category filter
    $sql .= $order_by_sql; // Append order by
    $stmt = $conn->prepare($sql);
    // DO NOT call bind_param here
}

$stmt->execute();
$notes_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="loader"></div>
    <header>
        <h1>Student Dashboard</h1>
        <nav>
            <a href="upload.php">Upload Note</a>
            <a href="categories.php">Manage Categories</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>
    <main class="dashboard-main">
        <h2>All Notes</h2>
        <div class="filter-container">
            <form method="get" action="student_dashboard.php">
                <label for="category">Filter by Category:</label>
                <select name="category" id="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($filter_category == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="submit" value="Filter" class="btn">
            </form>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Author</th>
                    <th>Upload Date</th>
                    <th>Downloads</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($note = $notes_result->fetch_assoc()): ?>
                    <tr>
                        <td><a href="view_note.php?id=<?= $note['id'] ?>"><?= htmlspecialchars($note['title']) ?></a></td>
                        <td><?= htmlspecialchars($note['category_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($note['author_email']) ?></td>
                        <td><?= date('M d, Y', strtotime($note['upload_date'])) ?></td>
                        <td><?= $note['downloads'] ?></td>
                        <td><a href="download.php?id=<?= $note['id'] ?>" class="btn">Download</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
            <?php while($note = $notes_result->fetch_assoc()): ?>
                    <tr style="<?= $note['is_pinned'] ? 'font-weight:bold; background-color:rgba(255,215,0,0.1);' : '' ?>">
                        <td>
                            <?= $note['is_pinned'] ? '📌 ' : '' ?>
                            <a href="view_note.php?id=<?= $note['id'] ?>"><?= htmlspecialchars($note['title']) ?></a>
                        </td>
                        <td><?= htmlspecialchars($note['category_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($note['author_email']) ?></td>
                        <td><?= $note['downloads'] ?></td>
                    </tr>
                <?php endwhile; ?>
        </table>
    </main>
    <footer><p>&copy; 2025 College Notebook</p></footer>
</body>
</html>
