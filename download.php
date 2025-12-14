<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('You must be logged in to download files.');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid request.');
}

$note_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT file_path FROM notes WHERE id = ?");
$stmt->bind_param('i', $note_id);
$stmt->execute();
$result = $stmt->get_result();

if ($note = $result->fetch_assoc()) {
    $file_path = $note['file_path'];

    if (file_exists($file_path)) {
        // Increment download count
        $update_stmt = $conn->prepare("UPDATE notes SET downloads = downloads + 1 WHERE id = ?");
        $update_stmt->bind_param('i', $note_id);
        $update_stmt->execute();

        // Serve the file
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    }
}

header('HTTP/1.1 404 Not Found');
exit('File not found.');
?>
