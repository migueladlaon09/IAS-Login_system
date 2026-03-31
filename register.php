<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
include "config.php";
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$message = ""; $message_type = "info";

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($password !== $confirm) { $message = "Passwords do not match!"; $message_type = "danger"; } 
    elseif (strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $message = "Password must be 8+ chars with Uppercase & Numbers!"; $message_type = "danger";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username=? OR email=? LIMIT 1");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) { $message = "User already exists."; $message_type = "warning"; } 
        else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            $ins->bind_param("sss", $username, $email, $hash);
            if ($ins->execute()) {
                $message = "Success! Welcome email sent."; $message_type = "success";
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP(); $mail->Host = 'smtp.gmail.com'; $mail->SMTPAuth = true;
                    $mail->Username = 'petmalumiguel@gmail.com'; $mail->Password = 'nlle fqta aooz dyvp';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; $mail->Port = 587;
                    $mail->setFrom('petmalumiguel@gmail.com', 'App System');
                    $mail->addAddress($email); $mail->isHTML(true);
                    $mail->Subject = 'Welcome!'; $mail->Body = "<h2>Welcome $username!</h2><p>Account created.</p>";
                    $mail->send();
                } catch (Exception $e) {}
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h3>Register</h3>
    <?php if ($message): ?><div class="alert alert-<?= $message_type; ?>"><?= $message; ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3"><input type="text" name="username" class="form-control" placeholder="Username" required></div>
        <div class="mb-3"><input type="email" name="email" class="form-control" placeholder="Email" required></div>
        <div class="mb-3 password-container">
            <input type="password" name="password" id="reg_pass" class="form-control" placeholder="Password" required>
            <i class="fa-solid fa-eye toggle-password" onclick="togglePass('reg_pass', this)"></i>
        </div>
        <div class="mb-3 password-container">
            <input type="password" name="confirm_password" id="conf_pass" class="form-control" placeholder="Confirm Password" required>
            <i class="fa-solid fa-eye toggle-password" onclick="togglePass('conf_pass', this)"></i>
        </div>
        <button type="submit" name="register" class="btn-primary">Create Account</button>
        <div class="text-center mt-4"><small class="text-muted">Have an account? <a href="login.php">Login</a></small></div>
    </form>
</div>
<script>
function togglePass(id, icon) {
    const p = document.getElementById(id);
    const isPass = p.type === "password";
    p.type = isPass ? "text" : "password";
    icon.classList.toggle('fa-eye', !isPass);
    icon.classList.toggle('fa-eye-slash', isPass);
}
</script>
</body>
</html>