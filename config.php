<?php
$dbHost = 'localhost';
$dbUser = 'root'; 
$dbPass = ''; 
$dbName = 'college_notebook';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');
?>
