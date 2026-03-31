<?php
include "config.php";
include "jwt_helper.php";

if (!isset($_SESSION['token'])) { header("Location: login.php"); exit(); }
$user_data = verify_jwt($_SESSION['token'], "secret");

if ($user_data) {
    $uid = $user_data['user_id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $uid);
    
    if ($stmt->execute()) {
        session_destroy();
        header("Location: login.php?msg=deleted");
        exit();
    }
}
header("Location: settings.php?err=failed");
exit();