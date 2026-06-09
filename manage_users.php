<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if (isset($_POST['change_role'])) {
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $new_role = mysqli_real_escape_string($conn, $_POST['new_role']);
    
    if ($new_role === 'admin' || $new_role === 'user') {
        mysqli_query($conn, "UPDATE users SET role = '$new_role' WHERE user_id = '$user_id'");
        $success = true;
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
if ($search) {
    $users_q = mysqli_query($conn, "SELECT user_id, username, fullname, role FROM users WHERE fullname LIKE '%$search%' OR username LIKE '%$search%' ORDER BY role DESC, fullname ASC");
} else {
    $users_q = mysqli_query($conn, "SELECT user_id, username, fullname, role FROM users ORDER BY role DESC, fullname ASC");
}

$admin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE role = 'admin'"))['c'];
$user_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE role = 'user'"))['c'];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการผู้ใช้ - Office System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .user-cell { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 35px; height: 35px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #475569; }
        .user-fullname { font-weight: 600; color: var(--text-main); }
        .user-username { font-size: 12px; color: var(--text-muted); }
        .role-btn { border: none; padding: 5px 12px; border-radius: 5px; font-size: 11px; font-weight: 700; cursor: pointer; transition: 0.2s; }
        .make-admin { background: #dcfce7; color: #166534; }
        .make-user { background: #f1f5f9; color: #475569; }
        .role-btn:hover { opacity: 0.8; transform: translateY(-1px); }
    </style>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="container shadow-main">
    <div class="page-header">
        <h1 class="page-title">จัดการผู้ใช้</h1>
        <div style="display: flex; gap: 15px;">
            <div style="text-align: center;">
                <div style="font-size: 18px; font-weight: 800;"><?php echo $admin_count + $user_count; ?></div>
                <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">ทั้งหมด</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 18px; font-weight: 800;"><?php echo $admin_count; ?></div>
                <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Admin</div>
            </div>
        </div>
    </div>

    <div class="search-section">
        <input type="text" id="searchInput" placeholder="ค้นหาชื่อหรือ Username..." onkeyup="filterTable()" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px;">
    </div>

    <table>
        <thead>
            <tr>
                <th>ชื่อผู้ใช้</th>
                <th>Role</th>
                <th style="text-align: right;">จัดการ</th>
            </tr>
        </thead>
        <tbody id="tableBody">
            <?php 
            if (mysqli_num_rows($users_q) > 0) {
                while($user = mysqli_fetch_assoc($users_q)): 
                    $initials = substr($user['fullname'], 0, 1);
                    $is_admin = ($user['role'] === 'admin');
            ?>
                <tr data-fullname="<?php echo strtolower($user['fullname']); ?>" data-username="<?php echo strtolower($user['username']); ?>">
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar"><?php echo $initials; ?></div>
                            <div>
                                <div class="user-fullname"><?php echo $user['fullname']; ?></div>
                                <div class="user-username">@<?php echo $user['username']; ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $is_admin ? 'status-borrowed' : 'status-available'; ?>" style="font-size: 10px;">
                            <?php echo $is_admin ? 'Administrator' : 'User'; ?>
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <form action="manage_users.php" method="POST" style="display: inline;">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <input type="hidden" name="new_role" value="<?php echo $is_admin ? 'user' : 'admin'; ?>">
                            <input type="hidden" name="change_role" value="1">
                            <button type="button" class="role-btn <?php echo $is_admin ? 'make-user' : 'make-admin'; ?>" onclick="confirmChange(this, '<?php echo $user['fullname']; ?>', '<?php echo $is_admin ? 'User' : 'Admin'; ?>')">
                                <?php echo $is_admin ? 'ลดเป็น User' : 'เป็น Admin'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php 
                endwhile;
            } ?>
        </tbody>
    </table>

    <div style="margin-top: 30px;">
        <a href="admin_dashboard.php" class="btn btn-outline">← กลับ Dashboard</a>
    </div>
</div>

<script>
function filterTable() {
    const input = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#tableBody tr');
    
    rows.forEach(row => {
        const fullname = row.getAttribute('data-fullname');
        const username = row.getAttribute('data-username');
        
        if (fullname.includes(input) || username.includes(input)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function confirmChange(btn, fullname, newRole) {
    Swal.fire({
        title: 'เปลี่ยน Role?',
        text: fullname + ' → ' + newRole,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ตกลง',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: newRole === 'Admin' ? '#10b981' : '#64748b'
    }).then(result => {
        if (result.isConfirmed) {
            btn.closest('form').submit();
        }
    });
}
</script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>