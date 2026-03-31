<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
include "config.php";
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
$message = ""; $message_type = "info";

if (isset($_POST['reset'])) {
    $email = trim($_POST['email']);
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $token = bin2hex(random_bytes(50));
        $expire = date("Y-m-d H:i:s", strtotime("+10 minutes"));
        $upd = $conn->prepare("UPDATE users SET reset_token=?, token_expire=? WHERE email=?");
        $upd->bind_param("sss", $token, $expire, $email);
        if ($upd->execute()) {
            $link = "http://localhost/login-system/reset_password.php?token=$token";
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP(); $mail->Host = 'smtp.gmail.com'; $mail->SMTPAuth = true;
                $mail->Username = 'petmalumiguel@gmail.com'; $mail->Password = 'nlle fqta aooz dyvp';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; $mail->Port = 587;
                $mail->setFrom('petmalumiguel@gmail.com', 'System');
                $mail->addAddress($email); $mail->isHTML(true);
                $mail->Subject = 'Reset Password';
                $mail->Body = "<h3>Reset Request</h3><p>Click below:</p><a href='$link'>Reset Password</a>";
                $mail->send();
                $message = "Reset link sent!"; $message_type = "success";
            } catch (Exception $e) { $message = "Error sending email."; $message_type = "danger"; }
        }
    } else { $message = "Email not found."; $message_type = "danger"; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h3>Forgot Password</h3>
    <?php if ($message): ?><div class="alert alert-<?= $message_type; ?>"><?= $message; ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3"><input type="email" name="email" class="form-control" placeholder="Enter Email" required></div>
        <button type="submit" name="reset" class="btn-reset">Send Link</button>
    </form>
    <div class="text-center mt-3"><a href="login.php" class="small text-muted">Back to Login</a></div>
</div>
</body>
</html>