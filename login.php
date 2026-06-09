<?php
session_start();
include('connect.php');

$alert_title = "";
$alert_text = "";
$alert_icon = "";
$redirect_to = "";

if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if (password_verify($pass, $row['password'])) {
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['fullname'] = $row['fullname'];
            $_SESSION['role'] = $row['role']; 
            
            $alert_title = "สำเร็จ!";
            $alert_text = "เข้าสู่ระบบเรียบร้อย";
            $alert_icon = "success";
            $redirect_to = "index.php";
        } else {
            $alert_title = "ผิดพลาด";
            $alert_text = "รหัสผ่านไม่ถูกต้อง";
            $alert_icon = "error";
        }
    } else { 
        $alert_title = "ไม่พบข้อมูล";
        $alert_text = "ไม่พบชื่อผู้ใช้งานนี้";
        $alert_icon = "warning";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Office System</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="auth-icon">🏢</div>
            <h1 class="auth-title">Sign In</h1>
            <p class="auth-subtitle">ระบบจัดการอุปกรณ์สำนักงาน</p>
        </div>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="ชื่อผู้ใช้งาน" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="รหัสผ่าน" required>
            </div>
            
            <button type="submit" name="login" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 10px;">
                เข้าสู่ระบบ
            </button>
        </form>

        <div class="auth-footer">
            <p style="font-size: 13px; color: var(--text-muted);">ยังไม่มีบัญชี?<a href="register.php" class="auth-footer-link">สมัครสมาชิก</a></p>
        </div>
    </div>

    <?php if ($alert_title != ""): ?>
    <script>
        Swal.fire({
            title: '<?php echo $alert_title; ?>',
            text: '<?php echo $alert_text; ?>',
            icon: '<?php echo $alert_icon; ?>',
            confirmButtonColor: '#2563eb',
            background: '#ffffff',
            color: '#1e293b'
        }).then(() => {
            <?php if ($redirect_to != ""): ?>
                window.location.href = '<?php echo $redirect_to; ?>';
            <?php endif; ?>
        });
    </script>
    <?php endif; ?>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>