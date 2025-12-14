<?php
session_start();
require 'config.php';

// Role-based access control
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Access Denied. You must be an administrator to view this page.');
}

// --- Action Handling ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Approve a note
    if (isset($_POST['approve_note_id'])) {
        $stmt = $conn->prepare("UPDATE notes SET status = 'approved' WHERE id = ?");
        $stmt->bind_param('i', $_POST['approve_note_id']);
        $stmt->execute();
    }
    // Decline a note
    if (isset($_POST['decline_note_id'])) {
        $stmt = $conn->prepare("UPDATE notes SET status = 'declined' WHERE id = ?");
        $stmt->bind_param('i', $_POST['decline_note_id']);
        $stmt->execute();
    }
    // Change user role
    if (isset($_POST['user_id']) && isset($_POST['new_role'])) {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param('si', $_POST['new_role'], $_POST['user_id']);
        $stmt->execute();
    }
    header("Location: admin_dashboard.php"); // Refresh page
    exit;
}

// --- Data Fetching ---
// Fetch pending notes
$pending_notes = $conn->query("SELECT n.id, n.title, u.email FROM notes n JOIN users u ON n.user_id = u.id WHERE n.status = 'pending'");
// Fetch users
$users = $conn->query("SELECT id, email, role FROM users");
// Fetch reported notes
$reports = $conn->query("SELECT r.id, r.reason, n.title, u.email FROM reports r JOIN notes n ON r.note_id = n.id JOIN users u ON r.user_id = u.id WHERE r.status = 'pending'");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    <style> .dashboard-section { margin-bottom: 2rem; } </style>
</head>
<body>
     <div id="page-loader">
        <div class="loader-spinner"></div>
        <div class="loader-text">Loading...</div>
    </div>
    <header><h1>Admin Dashboard</h1><nav><a href="logout.php">Logout</a></nav></header>
    <main>
        <!-- Section for Pending Notes -->
        <section class="dashboard-section">
            <h2>Pending Note Approvals</h2>
            <table>
                <thead><tr><th>Title</th><th>Uploader</th><th>Action</th></tr></thead>
                <tbody>
                    <?php while($note = $pending_notes->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($note['title']) ?></td>
                        <td><?= htmlspecialchars($note['email']) ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="approve_note_id" value="<?= $note['id'] ?>">
                                <button type="submit" class="btn">Approve</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="decline_note_id" value="<?= $note['id'] ?>">
                                <button type="submit" class="btn" style="background-color:#c0392b;">Decline</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>

        <!-- Section for User Management -->
        <section class="dashboard-section">
            <h2>User Management</h2>
            <table>
                 <thead><tr><th>Email</th><th>Current Role</th><th>Change Role</th></tr></thead>
                 <tbody>
                    <?php while($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars($user['role']) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <select name="new_role">
                                    <option value="student" <?= $user['role'] == 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="faculty" <?= $user['role'] == 'faculty' ? 'selected' : '' ?>>Faculty</option>
                                    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                                <button type="submit">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                 </tbody>
            </table>
        </section>
        
        <!-- Section for Reports (Viewing only for now) -->
        <section class="dashboard-section">
            <h2>Content Reports</h2>
            <!-- Table to list reports -->
        </section>
    </main>
    <footer><p>&copy; 2025 College Notebook</p></footer>
</body>
</html>
