<?php
include "config.php";
include "jwt_helper.php";

// 1. Session & Token Check
if (!isset($_SESSION['token'])) {
    header("Location: login.php");
    exit();
}

// 2. JWT Verification
$user_data = verify_jwt($_SESSION['token'], "secret");
if (!$user_data || $user_data['role'] !== 'admin') {
    header("Location: home.php?error=unauthorized");
    exit();
}

$admin_id = $user_data['user_id'];
$status_msg = "";

// 3. ACTION LOGIC: Handle Delete or Role Toggle
if (isset($_GET['action']) && isset($_GET['id'])) {
    $target_id = (int)$_GET['id'];

    // Prevent admin from deleting themselves
    if ($target_id === $admin_id) {
        $status_msg = "<div class='alert alert-danger'>You cannot delete or demote yourself!</div>";
    } else {
        if ($_GET['action'] === 'delete') {
            $del = $conn->prepare("DELETE FROM users WHERE id = ?");
            $del->bind_param("i", $target_id);
            if ($del->execute()) {
                $status_msg = "<div class='alert alert-success'>User ID $target_id deleted successfully.</div>";
            }
        } elseif ($_GET['action'] === 'toggle_role') {
            // Get current role to flip it
            $get_role = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $get_role->bind_param("i", $target_id);
            $get_role->execute();
            $current_role = $get_role->get_result()->fetch_assoc()['role'];
            
            $new_role = ($current_role === 'admin') ? 'user' : 'admin';
            
            $upd = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $upd->bind_param("si", $new_role, $target_id);
            if ($upd->execute()) {
                $status_msg = "<div class='alert alert-success'>User ID $target_id is now an $new_role.</div>";
            }
        }
    }
}

// 4. Fetch Admin Info
$stmt = $conn->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

// 5. Fetch All Users for the Admin Table
$user_list = $conn->query("SELECT id, username, email, role, failed_attempts FROM users ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel | IAS-Activity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style> 
        body { display: block; background: #D5DBDB; } 
        #sidebar ul { padding-left: 0; }
        .table-card { background: white; border-radius: 20px; padding: 25px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .table thead th { border: none; color: #7F8C8D; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; }
        .btn-action { border-radius: 8px; transition: 0.2s; }
    </style>
</head>
<body>

<div class="wrapper">
    <nav id="sidebar">
        <div class="sidebar-header">
            <h4>IAS-Activity <span class="badge bg-danger ms-2" style="font-size: 10px;">ADMIN</span></h4>
        </div>
        <ul class="list-unstyled components">
            <li class="active"><a href="admin.php"><i class="fa-solid fa-gauge me-2"></i> Dashboard</a></li>
            <li><a href="profile.php"><i class="fa-solid fa-user me-2"></i> My Profile</a></li>
            <li><a href="settings.php"><i class="fa-solid fa-gears me-2"></i> Settings</a></li>
            <hr style="border-color: #34495E; margin: 20px;">
            <li><a href="logout.php" class="text-danger"><i class="fa-solid fa-power-off me-2"></i> Logout</a></li>
        </ul>
    </nav>

    <div id="content">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold mb-0" style="color: #2C3E50;">Admin Control Center</h2>
                <p class="text-muted small">Manage system users and access levels</p>
            </div>
            <div class="text-end">
                <span class="fw-bold d-block"><?= htmlspecialchars($admin['username']) ?></span>
                <span class="badge bg-dark">Root Administrator</span>
            </div>
        </div>

        <?= $status_msg ?>

        <div class="table-card">
            <h5 class="fw-bold mb-4"><i class="fa-solid fa-users me-2"></i> User Directory</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User Details</th>
                            <th>Role</th>
                            <th class="text-center">Security</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $user_list->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted fw-bold">#<?= $row['id'] ?></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($row['username']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($row['email']) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $row['role'] == 'admin' ? 'bg-danger' : 'bg-secondary' ?>" style="font-size: 0.75rem;">
                                    <?= strtoupper($row['role']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <small class="text-muted">Failures: <?= $row['failed_attempts'] ?></small>
                            </td>
                            <td class="text-end">
                                <a href="admin.php?action=toggle_role&id=<?= $row['id'] ?>" 
                                   class="btn btn-sm btn-outline-dark btn-action me-1" 
                                   title="Toggle Admin/User Role">
                                    <i class="fa-solid fa-arrows-rotate"></i>
                                </a>
                                
                                <a href="javascript:confirmDelete(<?= $row['id'] ?>)" 
                                   class="btn btn-sm btn-outline-danger btn-action" 
                                   title="Delete User">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm("Are you sure you want to delete User ID #" + id + "? This action is permanent.")) {
        window.location.href = "admin.php?action=delete&id=" + id;
    }
}
</script>
</body>
</html>