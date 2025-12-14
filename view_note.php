<?php
session_start();
require 'config.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Validate the note ID from the URL
$note_id = intval($_GET['id'] ?? 0);
if ($note_id <= 0) {
    die('Invalid Note ID provided.');
}

// --- HANDLE POST REQUESTS (for submitting comments, ratings, and reports) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];

    // Handle comment submission
    if (isset($_POST['comment']) && trim($_POST['comment']) !== '') {
        $comment = trim($_POST['comment']);
        $stmt = $conn->prepare('INSERT INTO comments (note_id, user_id, comment) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $note_id, $user_id, $comment);
        $stmt->execute();
        $stmt->close();
    }

    // Handle rating submission
    if (isset($_POST['rating'])) {
        $rating = intval($_POST['rating']);
        // Ensure rating is between 1 and 5
        $rating = max(1, min(5, $rating));
        // Use REPLACE INTO to either insert a new rating or update the user's existing one
        $stmt = $conn->prepare('REPLACE INTO ratings (note_id, user_id, rating) VALUES (?, ?, ?)');
        $stmt->bind_param('iii', $note_id, $user_id, $rating);
        $stmt->execute();
        $stmt->close();
    }

    // Handle report submission
    if (isset($_POST['report_reason']) && trim($_POST['report_reason']) !== '') {
        $reason = trim($_POST['report_reason']);
        $stmt = $conn->prepare('INSERT INTO reports (note_id, user_id, reason) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $note_id, $user_id, $reason);
        $stmt->execute();
        $stmt->close();
    }

    // Redirect to the same page to prevent form resubmission on refresh
    header('Location: view_note.php?id=' . $note_id);
    exit;
}

// --- FETCH DATA FOR DISPLAY ---

// 1. Fetch the main note details
$stmt = $conn->prepare("SELECT n.id, n.title, n.description, n.file_path, n.file_type, c.name AS category_name, u.email AS author_email
                        FROM notes n
                        JOIN users u ON n.user_id = u.id
                        LEFT JOIN categories c ON n.category_id = c.id
                        WHERE n.id = ? AND n.status = 'approved'");
$stmt->bind_param('i', $note_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die('Note not found or not approved.');
}
$note = $result->fetch_assoc();
$stmt->close();

// 2. Increment the view count for the note
$conn->query("UPDATE notes SET views = views + 1 WHERE id = $note_id");

// 3. Fetch all comments for the note
$comments = [];
$stmt = $conn->prepare('SELECT c.comment, u.email, c.created_at FROM comments c JOIN users u ON c.user_id = u.id WHERE c.note_id = ? ORDER BY c.created_at DESC');
$stmt->bind_param('i', $note_id);
$stmt->execute();
$comments_result = $stmt->get_result();
while ($row = $comments_result->fetch_assoc()) {
    $comments[] = $row;
}
$stmt->close();

// 4. Fetch rating data (average rating and the current user's rating)
$avg_rating = 0;
$user_rating = 0;

$rating_stmt = $conn->prepare('SELECT AVG(rating) FROM ratings WHERE note_id = ?');
$rating_stmt->bind_param('i', $note_id);
$rating_stmt->execute();
$rating_stmt->bind_result($avg_rating);
$rating_stmt->fetch();
$rating_stmt->close();

$user_rating_stmt = $conn->prepare('SELECT rating FROM ratings WHERE note_id = ? AND user_id = ?');
$user_rating_stmt->bind_param('ii', $note_id, $_SESSION['user_id']);
$user_rating_stmt->execute();
$user_rating_stmt->bind_result($user_rating);
$user_rating_stmt->fetch();
$user_rating_stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($note['title']) ?> - College Notebook</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .note-details-section { margin-bottom: 2rem; padding: 1rem; background: rgba(0,0,0,0.1); border-radius: 8px; }
        .file-preview { margin: 1rem 0; }
        .comments-list { list-style-type: none; padding: 0; }
        .comments-list li { background: rgba(0,0,0,0.2); padding: 10px; margin-bottom: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="loader"></div>
    <header>
        <h1>Note Details</h1>
        <nav><a href="student_dashboard.php">Dashboard</a><a href="logout.php">Logout</a></nav>
    </header>
    <main>
        <div class="note-details">
            <h2><?= htmlspecialchars($note['title']) ?></h2>
            <p><strong>Category:</strong> <?= htmlspecialchars($note['category_name'] ?? 'N/A') ?></p>
            <p><strong>Uploaded by:</strong> <?= htmlspecialchars($note['author_email']) ?></p>
            <p><strong>Description:</strong><br><?= nl2br(htmlspecialchars($note['description'])) ?></p>
            <a href="download.php?id=<?= $note_id ?>" class="btn">Download File</a>
        </div>

        <div class="file-preview note-details-section">
            <h3>File Preview</h3>
            <?php
            if (file_exists($note['file_path'])) {
                $file_type = mime_content_type($note['file_path']);
                if (strpos($file_type, 'image/') === 0) {
                    echo '<img src="' . htmlspecialchars($note['file_path']) . '" alt="Note Preview" style="max-width:100%; height:auto; border-radius: 8px;">';
                } elseif ($file_type === 'application/pdf') {
                    echo '<iframe src="' . htmlspecialchars($note['file_path']) . '" style="width:100%; height:600px; border:none; border-radius: 8px;"></iframe>';
                } else {
                    echo '<p>No in-browser preview is available for this file type. Please download the file to view it.</p>';
                }
            } else {
                echo '<p>The file associated with this note could not be found.</p>';
            }
            ?>
        </div>

        <div class="ratings-section note-details-section">
            <h3>Rate this Note</h3>
            <p><strong>Average Rating:</strong> <?= $avg_rating ? number_format($avg_rating, 1) : 'Not yet rated' ?> / 5</p>
            <form action="view_note.php?id=<?= $note_id ?>" method="post">
                <label for="rating">Your Rating:</label>
                <select name="rating" id="rating">
                    <option value="">-- Give a Rating --</option>
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <option value="<?= $star ?>" <?= ($user_rating == $star) ? 'selected' : '' ?>><?= $star ?> Star<?= $star > 1 ? 's' : '' ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn">Submit Rating</button>
            </form>
        </div>

        <div class="comments-section note-details-section">
            <h3>Comments</h3>
            <form action="view_note.php?id=<?= $note_id ?>" method="post">
                <textarea name="comment" rows="4" placeholder="Share your thoughts on this note..." required></textarea><br>
                <button type="submit" class="btn">Post Comment</button>
            </form>
            <hr>
            <ul class="comments-list">
                <?php if (empty($comments)): ?>
                    <li>Be the first to comment on this note!</li>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                        <li>
                            <strong><?= htmlspecialchars($c['email']) ?></strong> 
                            <span style="font-size: 0.8em; color: #ccc;">(<?= date('M d, Y h:i A', strtotime($c['created_at'])) ?>)</span>
                            <p><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <div class="report-section note-details-section">
            <h3>Report Note</h3>
            <form action="view_note.php?id=<?= $note_id ?>" method="post">
                <textarea name="report_reason" rows="3" placeholder="Reason for reporting this note (e.g., inappropriate content, spam, etc.)" required></textarea><br>
                <button type="submit" class="btn" style="background-color:#c0392b;">Submit Report</button>
            </form>
        </div>

        <form class="ai_summary" action="summary.php" method="$_FILES">
            <div class="loader"></div>
            <?php 
            $_SESSION['data_key'] =  $note['file_path']; 
            $_SESSION['title'] = $note['title'];
            ?>
            <button type="submit" class="btn" style="background-color:#c0392b;">Ai Summary</button>
        </form>

    </main>
    <footer>
        <p>&copy; 2025 College Notebook</p>
    </footer>
    <script>
        const loaderEls = document.getElementsByClassName("loader");
        const loader = loaderEls[0];
        window.addEventListener("load", () => {
            loader.style.display = "none"
        });
    </script>
</body>
</html>
