<?php
session_start();
date_default_timezone_set('Asia/Manila'); // Set to your local timezone

$host = "localhost";
$user = "root";
$pass = "";
$db   = "login_system"; // CHANGE THIS to your DB name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>