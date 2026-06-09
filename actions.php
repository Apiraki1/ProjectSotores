<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$u_id = $_SESSION['user_id'];
$u_role = $_SESSION['role'];
$u_fullname = $_SESSION['fullname'];
$d = date("Y-m-d");
$t = date("H:i:s");

$action = isset($_GET['act']) ? $_GET['act'] : '';

// --- ฟังก์ชันส่ง Line Notify (ถ้ามีใน connect.php หรือประกาศไว้) ---
// ถ้าไม่มีฟังก์ชันนี้ในระบบเดิม อาจจะทำให้ error ได้ ต้องเช็คว่ามีประกาศที่ไหน
// ใน borrow_action.php มีการเรียกใช้ sendLineNotify($msg)

if ($action == 'borrow') {
    $title = "เกิดข้อผิดพลาด";
    $text = "ไม่สามารถดำเนินการได้";
    $redirect = "index.php";

    if (isset($_GET['all_box_id'])) {
        $box_id = mysqli_real_escape_string($conn, $_GET['all_box_id']);
        
        $stmt_box = mysqli_prepare($conn, "UPDATE boxes SET box_status = 'borrowed' WHERE box_id = ?");
        mysqli_stmt_bind_param($stmt_box, "s", $box_id);
        mysqli_stmt_execute($stmt_box);

        $stmt_history = mysqli_prepare($conn, "INSERT INTO borrow_history (item_id, user_id, borrow_date, borrow_time, status) VALUES (?, ?, ?, ?, 'borrowing')");
        mysqli_stmt_bind_param($stmt_history, "siss", $box_id, $u_id, $d, $t);
        
        if (mysqli_stmt_execute($stmt_history)) {
            if (function_exists('sendLineNotify')) {
                $msg = "\n🚀 [มีการยืมของ]\n👤 ผู้ยืม: $u_fullname\n📦 รหัสกล่อง: $box_id\n📅 วันเวลา: $d $t";
                sendLineNotify($msg);
            }
            $title = "ยืมทั้งกล่องสำเร็จ!";
            $text = "ระบบได้บันทึกประวัติการยืมกล่องรหัส $box_id เรียบร้อยแล้ว";
        }
    } 
    else if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        
        $stmt_check = mysqli_prepare($conn, "SELECT amount, item_name FROM items WHERE id = ?");
        mysqli_stmt_bind_param($stmt_check, "i", $id);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);
        $item_data = mysqli_fetch_assoc($res_check);

        if ($item_data && $item_data['amount'] > 0) {
            $stmt_update = mysqli_prepare($conn, "UPDATE items SET amount = amount - 1 WHERE id = ?");
            mysqli_stmt_bind_param($stmt_update, "i", $id);
            mysqli_stmt_execute($stmt_update);

            $stmt_ins_h = mysqli_prepare($conn, "INSERT INTO borrow_history (item_id, user_id, borrow_date, borrow_time, status) VALUES (?, ?, ?, ?, 'borrowing')");
            $item_id_str = (string)$id;
            mysqli_stmt_bind_param($stmt_ins_h, "siss", $item_id_str, $u_id, $d, $t);
            mysqli_stmt_execute($stmt_ins_h);

            if (function_exists('sendLineNotify')) {
                $msg = "\n🛠️ [มีการยืมอุปกรณ์]\n👤 ผู้ยืม: $u_fullname\n🆔 รหัสของ: $id\n📅 วันเวลา: $d $t";
                sendLineNotify($msg);
            }
            $title = "ยืมอุปกรณ์สำเร็จ!";
            $text = "ระบบได้บันทึกข้อมูลการยืมของคุณเรียบร้อยแล้ว";
        } else {
            $title = "ของหมด!";
            $text = "อุปกรณ์นี้ถูกยืมไปหมดแล้ว ไม่สามารถทำรายการได้";
        }
    }
    show_swal($title, $text, ($title == "เกิดข้อผิดพลาด" ? "error" : "success"), $redirect);
}

else if ($action == 'return' || $action == 'admin_return') {
    if (!isset($_GET['history_id'])) {
        header("Location: index.php");
        exit();
    }

    $h_id = (int)$_GET['history_id'];
    $redirect = ($action == 'admin_return') ? 'history.php?view=admin' : 'history.php?view=my';

    // ตรวจสอบสิทธิ์
    if ($action == 'admin_return' && $u_role !== 'admin') {
        die("Access Denied: ไม่มีสิทธิ์ทำรายการนี้");
    }

    $stmt_check = mysqli_prepare($conn, "SELECT item_id, user_id FROM borrow_history WHERE history_id = ? AND status = 'borrowing'");
    mysqli_stmt_bind_param($stmt_check, "i", $h_id);
    mysqli_stmt_execute($stmt_check);
    $res_check = mysqli_stmt_get_result($stmt_check);

    if ($row_h = mysqli_fetch_assoc($res_check)) {
        // ถ้าไม่ใช่แอดมิน ต้องเป็นเจ้าของเท่านั้น
        if ($u_role !== 'admin' && $row_h['user_id'] != $u_id) {
            die("Access Denied: ไม่มีสิทธิ์ทำรายการนี้");
        }

        $item_id = $row_h['item_id'];

        $stmt_up_h = mysqli_prepare($conn, "UPDATE borrow_history SET status = 'returned', return_date = ?, return_time = ? WHERE history_id = ?");
        mysqli_stmt_bind_param($stmt_up_h, "ssi", $d, $t, $h_id);

        if (mysqli_stmt_execute($stmt_up_h)) {
            if (function_exists('sendLineNotify')) {
                $msg = "\n✅ [มีการคืนของ]\n👤 ผู้คืน: $u_fullname\n🆔 รหัสของ/กล่อง: $item_id\n📅 วันเวลา: $d $t";
                sendLineNotify($msg);
            }

            if (!is_numeric($item_id) || strpos($item_id, 'BOX') !== false) {
                $stmt_unlock = mysqli_prepare($conn, "UPDATE boxes SET box_status = 'available' WHERE box_id = ?");
                mysqli_stmt_bind_param($stmt_unlock, "s", $item_id);
                mysqli_stmt_execute($stmt_unlock);
            } else {
                $stmt_inc = mysqli_prepare($conn, "UPDATE items SET amount = amount + 1 WHERE id = ?");
                $item_id_int = (int)$item_id;
                mysqli_stmt_bind_param($stmt_inc, "i", $item_id_int);
                mysqli_stmt_execute($stmt_inc);
            }

            show_swal("คืนเรียบร้อย!", "ระบบได้บันทึกการคืนเรียบร้อยแล้ว", "success", $redirect);
        }
    } else {
        show_swal("เกิดข้อผิดพลาด!", "ไม่พบข้อมูลการยืมหรือถูกคืนไปแล้ว", "error", $redirect);
    }
}

function show_swal($title, $text, $icon, $redirect) {
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <script>
            Swal.fire({
                title: '<?php echo $title; ?>',
                text: '<?php echo $text; ?>',
                icon: '<?php echo $icon; ?>',
                confirmButtonColor: '#803d47',
                confirmButtonText: 'ตกลง',
                timer: 2000,
                timerProgressBar: true
            }).then(() => {
                window.location.href = '<?php echo $redirect; ?>';
            });
        </script>
    </body>
    </html>
    <?php
    exit();
}
?>