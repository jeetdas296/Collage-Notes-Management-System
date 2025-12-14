<?php
session_start();
require 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: student_dashboard.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];

    if (!$email || !$password) $errors[] = 'Email and password are required.';

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id, email, password_hash, role FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password_hash'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] == 'admin') {
                    header('Location: admin_dashboard.php');
                } elseif ($user['role'] == 'faculty') {
                    header('Location: faculty_dashboard.php');
                } else {
                    header('Location: student_dashboard.php');
                }
                exit;
            }
        }
        $errors[] = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - College Notebook</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <h1>College Notebook</h1>
        <nav>
            <a href="index.html">Home</a>
            <a href="register.php">Register</a>
        </nav>
    </header>
    <main>
        <div class="form-container">
            <h2>Login</h2>
            <?php if (!empty($errors)): ?>
                <div class="error-messages" style="color:red; margin-bottom:15px;">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="post">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required>

                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>

                <input type="submit" value="Login" class="btn">
            </form>
        </div>
    </main>
    <footer>
        <p>&copy; 2025 College Notebook</p>
    </footer>
</body>
</html>
