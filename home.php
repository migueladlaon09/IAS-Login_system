<?php
include "config.php";
include "jwt_helper.php";


if (!isset($_SESSION['token'])) { 
    header("Location: login.php"); 
    exit(); 
}


// echo $_SESSION['token']; die(); 


$user_data = verify_jwt($_SESSION['token'], "secret");



$user_data = verify_jwt($_SESSION['token'], "secret");
if (!$user_data) { session_destroy(); header("Location: login.php"); exit(); }

$stmt = $conn->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_data['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style> body { display: block; background: #D5DBDB; } #sidebar ul { padding-left: 0; } </style>
</head>
<body>

<div class="wrapper">
    <nav id="sidebar">
        <div class="sidebar-header">
            <h4>IAS-Activity</h4>
        </div>
        <ul class="list-unstyled components">
            <li class="active"><a href="home.php"><i class="fa-solid fa-house me-2"></i> Dashboard</a></li>
            <li><a href="profile.php"><i class="fa-solid fa-user me-2"></i> My Profile</a></li>
            <li><a href="settings.php"><i class="fa-solid fa-gears me-2"></i> Settings</a></li>
            <hr style="border-color: #34495E; margin: 20px;">
            <li><a href="logout.php" class="text-danger"><i class="fa-solid fa-power-off me-2"></i> Logout</a></li>
        </ul>
    </nav>

    <div id="content">
        <h2 class="fw-bold mb-5" style="color: #2C3E50;">Welcome, <?= htmlspecialchars($user['username']) ?>!</h2>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="text-muted small fw-bold">EMAIL ADDRESS</h6>
                    <p class="mb-0 fw-bold"><?= htmlspecialchars($user['email']) ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="text-muted small fw-bold">ACCOUNT ROLE</h6>
                    <p class="mb-0 fw-bold text-primary"><?= strtoupper($user['role']) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>