<?php
session_start(); // Start the session
if (isset($_SESSION['data_key'])) {
    $received_data = $_SESSION['data_key'];
} else {
    $received_data = "uploads/2025-12/693d071670664-prompt_library_en_revised.pdf";
}
if (isset($_SESSION['title'])) {
    $title = $_SESSION['title'];
}
set_time_limit(0);      // Unlimited execution time
ini_set('max_execution_time', 0);
$argdata = escapeshellarg($received_data);
$cmnd = escapeshellcmd("python aisummary.py " . $argdata);
$output = shell_exec($cmnd);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA_Compatible" content="IE=edge" />
    <title>AI Summary</title>
    <link rel="stylesheet" href="styles.css" />
    <style>
        .summary {
            overflow-x: hidden;
            text-align: left;
            margin-bottom: 2rem;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }

        .summary pre {
            overflow-wrap: break-word;
            white-space: pre-wrap;
            word-wrap: break-word;
            font-size: 15px;
        }

        .summary pre h1 {
            font-size: 28px;
        }

        .summary pre h2 {
            font-size: 25px;
        }

        .summary pre h3 {
            font-size: 22px;
        }

        .summary pre h4 {
            font-size: 20px;
        }

        .summary pre h5 {
            font-size: 18px;
        }

        .summary pre h6 {
            font-size: 16px;
            color: #555;
        }
    </style>
</head>

<body>
    <header>
        <h1>Student Dashboard</h1>
        <nav>
            <a href="student_dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>
    <main>
        <h1><?php echo $title ?></h1>
        <div class="summary">
            <pre>
                <?php
                    if ($output === null) {
                        echo "shell_exec returned null";
                    } else {
                        echo $output;
                    }
                ?>
            </pre>
        </div>
    </main>
</body>

</html>