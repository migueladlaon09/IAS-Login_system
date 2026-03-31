<?php
include "config.php";
include "jwt_helper.php";

if (!isset($_SESSION['token'])) { header("Location: login.php"); exit(); }
$user_data = verify_jwt($_SESSION['token'], "secret");
if (!$user_data) { session_destroy(); header("Location: login.php"); exit(); }

$uid = $user_data['user_id'];
$update_msg = "";

// --- UPDATE LOGIC ---
if (isset($_POST['update_profile'])) {
    $new_user = trim($_POST['username']);
    $new_email = trim($_POST['email']);

    if (!empty($new_user) && !empty($new_email)) {
        // Check if username/email already exists for another user
        $check = $conn->prepare("SELECT id FROM users WHERE (username=? OR email=?) AND id != ?");
        $check->bind_param("ssi", $new_user, $new_email, $uid);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $update_msg = "<div class='alert alert-danger'>Username or Email already in use.</div>";
        } else {
            $upd = $conn->prepare("UPDATE users SET username=?, email=? WHERE id=?");
            $upd->bind_param("ssi", $new_user, $new_email, $uid);
            if ($upd->execute()) {
                $update_msg = "<div class='alert alert-success'>Profile updated successfully!</div>";
            } else {
                $update_msg = "<div class='alert alert-danger'>Update failed. Please try again.</div>";
            }
        }
    }
}

// Fetch fresh data
$stmt = $conn->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | IAS-Activity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style> 
        body { display: block; background: #D5DBDB; } 
        #sidebar ul { padding-left: 0; }
        #content { display: flex; flex-direction: column; justify-content: center; align-items: center; min-height: 100vh; }
        .profile-card { max-width: 450px; width: 100%; border-radius: 24px; }
    </style>
</head>
<body>
<div class="wrapper">
    <nav id="sidebar">
        <div class="sidebar-header"><h4>IAS-Activity</h4></div>
        <ul class="list-unstyled components">
            <li><a href="<?= $user['role'] == 'admin' ? 'admin.php' : 'home.php' ?>"><i class="fa-solid fa-house me-2"></i> Dashboard</a></li>
            <li class="active"><a href="profile.php"><i class="fa-solid fa-user me-2"></i> My Profile</a></li>
            <li><a href="settings.php"><i class="fa-solid fa-gears me-2"></i> Settings</a></li>
            <hr style="border-color: #34495E; margin: 20px;">
            <li><a href="logout.php" class="text-danger"><i class="fa-solid fa-power-off me-2"></i> Logout</a></li>
        </ul>
    </nav>

    <div id="content">
        <div class="card profile-card border-0 shadow-sm p-4 text-center">
            <h4 class="fw-bold mb-4">Edit Profile</h4>
            
            <?php if ($update_msg): ?>
                <?= $update_msg ?>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3 text-start">
                    <label class="small fw-bold text-muted mb-1">Username</label>
                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                <div class="mb-3 text-start">
                    <label class="small fw-bold text-muted mb-1">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                
                <button type="submit" name="update_profile" class="btn-silver mt-3">Update Information</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>