<?php
include "config.php";
include "jwt_helper.php";

$message = "";
$is_locked = false; 
$user_input = isset($_POST['user']) ? trim($_POST['user']) : '';

// 1. Lockout Pre-check
if ($user_input !== '') {
    $check = $conn->prepare("SELECT lock_until FROM users WHERE username=? OR email=? LIMIT 1");
    $check->bind_param("ss", $user_input, $user_input);
    $check->execute();
    $res = $check->get_result()->fetch_assoc();
    
    if ($res && $res['lock_until'] && strtotime($res['lock_until']) > time()) {
        $is_locked = true;
        $diff = strtotime($res['lock_until']) - time();
        $message = "Account locked for security. Try again in " . floor($diff/60) . "m " . ($diff%60) . "s.";
    }
}

// 2. Login Logic
if (isset($_POST['login']) && !$is_locked) {
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? OR email=? LIMIT 1");
    $stmt->bind_param("ss", $user_input, $user_input);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if ($data) {
        if (password_verify($password, $data['password'])) {
            // SUCCESS: Reset attempts and clear lock
            $conn->query("UPDATE users SET failed_attempts=0, lock_until=NULL WHERE id=" . $data['id']);
            
            $payload = [
                "user_id" => $data['id'], 
                "username" => $data['username'],
                "role" => $data['role'], 
                "exp" => time() + 3600
            ];
            
            $_SESSION['token'] = create_jwt($payload, "secret");
            header("Location: home.php");
            exit();
        } else {
            // FAILURE: Increment attempts
            $attempts = $data['failed_attempts'] + 1;
            
            if ($attempts >= 3) {
                // FIXED LOCKOUT: 30 Minutes
                $is_locked = true;
                $lock_time = date("Y-m-d H:i:s", strtotime("+60 Seconds")); 
                
                $upd = $conn->prepare("UPDATE users SET failed_attempts=?, lock_until=? WHERE id=?");
                $upd->bind_param("isi", $attempts, $lock_time, $data['id']);
                $message = "Too many failed attempts. Account locked for 1 minute.";
            } else {
                // Not locked yet, just show remaining tries
                $upd = $conn->prepare("UPDATE users SET failed_attempts=?, lock_until=NULL WHERE id=?");
                $upd->bind_param("ii", $attempts, $data['id']);
                $message = "Incorrect password. Attempt $attempts of 3.";
            }
            $upd->execute();
        }
    } else { 
        $message = "User not found."; 
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign In | Secure Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="card">
    <h3>Sign In</h3>
    
    <?php if ($message): ?>
        <div class="alert alert-danger"><?= $message; ?></div>
    <?php endif; ?>
    
    <form method="POST" autocomplete="off">
        <div class="mb-3">
            <input type="text" name="user" class="form-control w-100" placeholder="Username or Email" required 
                   value="<?= htmlspecialchars($user_input) ?>">
        </div>

        <div class="mb-2">
            <div class="password-container">
                <input type="password" name="password" id="pass" class="form-control w-100" 
                       placeholder="<?= $is_locked ? 'Locked' : 'Password' ?>" 
                       <?= $is_locked ? 'disabled' : '' ?> required>
                
                <?php if (!$is_locked): ?>
                    <i class="fa-solid fa-eye toggle-password" onclick="togglePass('pass', this)"></i>
                <?php endif; ?>
            </div>
            <div class="text-end mt-2">
                <a href="forgot_password.php" style="font-size: 0.8rem; color: #7F8C8D; text-decoration: none;">Forgot Password?</a>
            </div>
        </div>
        
        <button type="submit" name="login" class="btn-silver" <?= $is_locked ? 'disabled' : '' ?>>
            <?= $is_locked ? 'Access Denied' : 'Login' ?>
        </button>

        <div class="text-center mt-4 text-muted">
            <small>New here? <a href="register.php">Create Account</a></small>
        </div>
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