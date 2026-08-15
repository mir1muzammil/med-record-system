<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "medical_record_system";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}
?>
