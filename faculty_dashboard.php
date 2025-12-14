<?php
session_start();
require 'config.php';

// Role-based access control
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'faculty') {
    die('Access Denied. You must be faculty to view this page.');
}

$faculty_id = $_SESSION['user_id'];

// Handle pinning/unpinning action
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['pin_note_id'])) {
        $stmt = $conn->prepare("UPDATE notes SET is_pinned = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $_POST['pin_note_id'], $faculty_id);
        $stmt->execute();
    }
    if (isset($_POST['unpin_note_id'])) {
        $stmt = $conn->prepare("UPDATE notes SET is_pinned = 0 WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $_POST['unpin_note_id'], $faculty_id);
        $stmt->execute();
    }
    header("Location: faculty_dashboard.php");
    exit;
}

// Fetch notes uploaded by this faculty member
$notes_query = $conn->prepare("SELECT id, title, status, is_pinned FROM notes WHERE user_id = ? ORDER BY upload_date DESC");
$notes_query->bind_param('i', $faculty_id);
$notes_query->execute();
$my_notes = $notes_query->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Faculty Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header><h1>Faculty Dashboard</h1><nav><a href="upload.php">Upload Note</a><a href="categories.php">Manage Categories</a><a href="logout.php">Logout</a></nav></header>
    <main>
        <h2>My Uploaded Notes</h2>
        <table>
            <thead><tr><th>Title</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php while($note = $my_notes->fetch_assoc()): ?>
                <tr style="<?= $note['is_pinned'] ? 'background-color:rgba(255,215,0,0.2);' : '' ?>">
                    <td><?= htmlspecialchars($note['title']) ?></td>
                    <td><?= htmlspecialchars($note['status']) ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <?php if ($note['is_pinned']): ?>
                                <input type="hidden" name="unpin_note_id" value="<?= $note['id'] ?>">
                                <button type="submit">Unpin</button>
                            <?php else: ?>
                                <input type="hidden" name="pin_note_id" value="<?= $note['id'] ?>">
                                <button type="submit" class="btn">Pin Note</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </main>
    <footer><p>&copy; 2025 College Notebook</p></footer>
</body>
</html>
