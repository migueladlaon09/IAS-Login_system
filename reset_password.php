<?php
include "config.php";
if(!isset($_GET['token'])){ die("Invalid Token."); }
$token = $_GET['token'];
$stmt = $conn->prepare("SELECT * FROM users WHERE reset_token=?");
$stmt->bind_param("s", $token); $stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if(!$data || strtotime($data['token_expire']) < time()){ die("Link Expired."); }
$message = ""; $success = false;

if(isset($_POST['update'])){
    $password = $_POST['password'];
    if (strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $message = "Complexity requirement not met.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, token_expire=NULL WHERE id=?");
        $upd->bind_param("si", $hash, $data['id']);
        if($upd->execute()){ $message = "Password updated!"; $success = true; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h3>New Password</h3>
    <?php if ($message): ?><div class="alert alert-<?= $success ? 'success' : 'danger'; ?>"><?= $message; ?></div><?php endif; ?>
    <?php if (!$success): ?>
        <form method="POST">
            <div class="mb-4 password-container">
                <input type="password" name="password" id="reset_p" class="form-control" placeholder="New Password" required>
                <i class="fa-solid fa-eye toggle-password" onclick="togglePass('reset_p', this)"></i>
            </div>
            <button type="submit" name="update" class="btn-primary">Update</button>
        </form>
    <?php else: ?><a href="login.php" class="btn-primary text-center d-block" style="text-decoration:none">Go to Login</a><?php endif; ?>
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