<?php
session_start();
require 'config.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = false;

// --- FIX: Fetch categories for the dropdown on every page load ---
$categories = [];
$result = $conn->query("SELECT id, name FROM categories ORDER BY name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}
// --- END FIX ---

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = intval($_POST['category']); // Capture the selected category ID
    $user_id = $_SESSION['user_id'];

    if (empty($title)) $errors[] = 'Title is required.';
    if (empty($category_id)) $errors[] = 'Category is required.'; // Validate category selection

    // File handling logic...
    if (isset($_FILES['note_file']) && $_FILES['note_file']['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/msword', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'image/jpeg', 'image/png', 'application/zip'];
        
        if (in_array($_FILES['note_file']['type'], $allowed_types)) {
            $upload_dir = 'uploads/' . date('Y-m');
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_name = uniqid() . '-' . basename($_FILES['note_file']['name']);
            $target_path = $upload_dir . '/' . $file_name;

            if (move_uploaded_file($_FILES['note_file']['tmp_name'], $target_path)) {
                // --- FIX: Include category_id in the INSERT statement ---
                $stmt = $conn->prepare('INSERT INTO notes (user_id, title, description, category_id, file_path, file_type) VALUES (?, ?, ?, ?, ?, ?)');
                $file_type = $_FILES['note_file']['type'];
                $stmt->bind_param('ississ', $user_id, $title, $description, $category_id, $target_path, $file_type);
                // --- END FIX ---

                if ($stmt->execute()) {
                    $success = true;
                } else {
                    $errors[] = 'Failed to save note details to the database.';
                    unlink($target_path); 
                }
            } else {
                $errors[] = 'Failed to move the uploaded file.';
            }
        } else {
            $errors[] = 'Invalid file type.';
        }
    } else {
        $errors[] = 'A file is required for upload.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Note - College Notebook</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <h1>Upload Note</h1>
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
            <h2>Share Your Notes</h2>
            <?php if ($success): ?>
                <p style="color: #4CAF50;">File uploaded successfully!</p>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div style="color: #F44336; margin-bottom: 15px;">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form action="upload.php" method="post" enctype="multipart/form-data">
                <label for="title">Note Title</label>
                <input type="text" name="title" id="title" required>

                <label for="description">Description (Optional)</label>
                <textarea name="description" id="description" rows="3"></textarea>
                
                <label for="category">Category</label>
                <select name="category" id="category" required>
                    <option value="">-- Select a Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="note_file">Select File</label>
                <input type="file" name="note_file" id="note_file" accept=".pdf,.doc,.docx,.ppt,.pptx" required>

                <input type="submit" value="Upload Note" class="btn">
            </form>
        </div>
    </main>
    <footer><p>&copy; 2025 College Notebook</p></footer>
</body>
</html>
