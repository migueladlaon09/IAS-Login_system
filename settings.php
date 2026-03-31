<?php
include "config.php";
include "jwt_helper.php";

if (!isset($_SESSION['token'])) { header("Location: login.php"); exit(); }
$user_data = verify_jwt($_SESSION['token'], "secret");
if (!$user_data) { session_destroy(); header("Location: login.php"); exit(); }

$stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_data['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings | IAS-Activity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style> 
        body { display: block; background: #D5DBDB; } 
        #sidebar ul { padding-left: 0; }
        #content { display: flex; flex-direction: column; justify-content: center; align-items: center; min-height: 100vh; }
        .settings-card { max-width: 550px; width: 100%; border-radius: 24px; }
    </style>
</head>
<body>
<div class="wrapper">
    <nav id="sidebar">
        <div class="sidebar-header"><h4>IAS-Activity</h4></div>
        <ul class="list-unstyled components">
            <li><a href="<?= $user['role'] == 'admin' ? 'admin.php' : 'home.php' ?>"><i class="fa-solid fa-house me-2"></i> Dashboard</a></li>
            <li><a href="profile.php"><i class="fa-solid fa-user me-2"></i> My Profile</a></li>
            <li class="active"><a href="settings.php"><i class="fa-solid fa-gears me-2"></i> Settings</a></li>
            <hr style="border-color: #34495E; margin: 20px;">
            <li><a href="logout.php" class="text-danger"><i class="fa-solid fa-power-off me-2"></i> Logout</a></li>
        </ul>
    </nav>

    <div id="content">
        <div class="card settings-card border-0 shadow-sm p-4">
            <h3 class="mb-4"><i class="fa-solid fa-sliders me-2"></i> Settings</h3>
            
            <div class="mb-4">
                <h6 class="fw-bold text-muted small mb-3">SECURITY</h6>
                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                    <div>
                        <p class="mb-0 fw-bold">Update Password</p>
                        <small class="text-muted">Redirects to secure reset portal</small>
                    </div>
                    <button onclick="location.href='forgot_password.php'" class="btn btn-dark px-4" style="border-radius:10px;">Update</button>
                </div>
            </div>

            <div class="p-4 border border-danger rounded-3 bg-light">
                <h6 class="text-danger fw-bold">Danger Zone</h6>
                <p class="small text-muted">Once deactivated, you cannot regain access to this account.</p>
                <button onclick="confirmDeactivation()" class="btn btn-danger w-100 fw-bold py-2" style="border-radius:12px;">
                    Deactivate Account
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDeactivation() {
    if (confirm("WARNING: Are you sure you want to permanently delete your account? This cannot be undone.")) {
        window.location.href = "deactivate.php";
    }
}
</script>
</body>
</html>