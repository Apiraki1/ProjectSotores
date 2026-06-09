<?php
session_start();
include('connect.php');

$alert_title = "";
$alert_text = "";
$alert_icon = "";
$redirect_to = "";

if (isset($_POST['register'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass_raw = $_POST['password'];

    if (!preg_match('/^[a-zA-Z\s]+$/', $fullname)) {
        $alert_title = "ข้อมูลไม่ถูกต้อง";
        $alert_text = "ชื่อ-นามสกุล ต้องเป็นภาษาอังกฤษเท่านั้น";
        $alert_icon = "error";
    } 
    else if (!preg_match('/^[a-zA-Z0-9]+$/', $user)) {
        $alert_title = "ข้อมูลไม่ถูกต้อง";
        $alert_text = "Username ต้องเป็นภาษาอังกฤษหรือตัวเลข และห้ามมีช่องว่าง";
        $alert_icon = "error";
    }
    else {
        $stmt_check = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $user);
        mysqli_stmt_execute($stmt_check);
        $check = mysqli_stmt_get_result($stmt_check);

        if (mysqli_num_rows($check) > 0) {
            $alert_title = "สมัครไม่สำเร็จ";
            $alert_text = "ชื่อผู้ใช้งานนี้ (Username) มีคนใช้แล้ว";
            $alert_icon = "error";
        } else {
            $pass_hashed = password_hash($pass_raw, PASSWORD_DEFAULT);
            $stmt_ins = mysqli_prepare($conn, "INSERT INTO users (fullname, username, password, role) VALUES (?, ?, ?, 'user')");
            mysqli_stmt_bind_param($stmt_ins, "sss", $fullname, $user, $pass_hashed);
            
            if (mysqli_stmt_execute($stmt_ins)) {
                $alert_title = "สมัครสำเร็จ!";
                $alert_text = "ยินดีต้อนรับคุณ $fullname เข้าสู่ระบบ";
                $alert_icon = "success";
                $redirect_to = "login.php";
            } else {
                $alert_title = "เกิดข้อผิดพลาด";
                $alert_text = "ไม่สามารถลงทะเบียนได้ในขณะนี้";
                $alert_icon = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Office System</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="auth-icon">📝</div>
            <h1 class="auth-title">Sign Up</h1>
            <p class="auth-subtitle">สร้างบัญชีใหม่สำหรับ Office System</p>
        </div>

        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="fullname">ชื่อ-นามสกุล (English)</label>
                <input type="text" id="fullname" name="fullname" placeholder="เช่น John Smith" 
                       pattern="^[a-zA-Z\s]+$" title="ภาษาอังกฤษเท่านั้น" required autofocus>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="ภาษาอังกฤษหรือตัวเลข" 
                       pattern="^[a-zA-Z0-9]+$" title="ภาษาอังกฤษหรือตัวเลขเท่านั้น" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="อย่างน้อย 6 ตัวอักษร" required>
            </div>
            
            <button type="submit" name="register" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 10px;">
                สมัครสมาชิก
            </button>
        </form>

        <div class="auth-footer">
            <p style="font-size: 13px; color: var(--text-muted);">มีบัญชีอยู่แล้ว?<a href="login.php" class="auth-footer-link">เข้าสู่ระบบ</a></p>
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