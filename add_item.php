<?php
session_start();
include('connect.php');

// ตรวจสอบว่าเป็น admin หรือไม่
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('เฉพาะผู้ดูแลระบบเท่านั้นที่เข้าถึงหน้านี้ได้!'); window.location='index.php';</script>";
    exit();
}

// ประมวลผลเมื่อมีการส่งฟอร์ม
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_name = mysqli_real_escape_string($conn, $_POST['item_name']);
    $specification = mysqli_real_escape_string($conn, $_POST['specification']);
    $amount = (int)$_POST['amount'];
    $box_choice = $_POST['box_choice'];
    
    $box_id = '';
    $box_name = '';
    $location = '';
    
    if ($box_choice === 'existing') {
        $box_id = mysqli_real_escape_string($conn, $_POST['existing_box_id']);
    } else {
        // สร้างกล่องใหม่
        $box_id = mysqli_real_escape_string($conn, $_POST['new_box_id']);
        $box_name = mysqli_real_escape_string($conn, $_POST['new_box_name']);
        $location = mysqli_real_escape_string($conn, $_POST['location'] ?? '');
        
        // ตรวจสอบว่ากล่องซ้ำหรือไม่
        $check_box = mysqli_query($conn, "SELECT box_id FROM boxes WHERE box_id = '$box_id' LIMIT 1");
        if (mysqli_num_rows($check_box) == 0) {
            $insert_box = "INSERT INTO boxes (box_id, box_name, location, box_status) 
                          VALUES ('$box_id', '$box_name', '$location', 'available')";
            mysqli_query($conn, $insert_box);
        }
    }
    
    // เพิ่มอุปกรณ์ใหม่ลงในตาราง items
    $insert_item = "INSERT INTO items (box_id, item_name, specification, amount) 
                   VALUES ('$box_id', '$item_name', '$specification', '$amount')";
    
    if (mysqli_query($conn, $insert_item)) {
        // ได้ ID ของอุปกรณ์ที่เพิ่งสร้าง
        $new_item_id = mysqli_insert_id($conn);
        
        // ประมวลผลการอัพโหลดรูปภาพ
        if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
            $file = $_FILES['item_image'];
            $allowed_types = ['image/jpeg', 'image/png'];
            
            if (in_array($file['type'], $allowed_types)) {
                if (!is_dir('img/tools')) {
                    mkdir('img/tools', 0777, true);
                }
                $file_ext = ($file['type'] === 'image/png') ? 'png' : 'jpg';
                $file_path = 'img/tools/' . $new_item_id . '.' . $file_ext;
                move_uploaded_file($file['tmp_name'], $file_path);
            }
        }
        
        echo "<!DOCTYPE html><html lang='th'><head><meta charset='UTF-8'><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><link rel='stylesheet' href='style.css'></head><body><script>
                Swal.fire({
                    title: 'เพิ่มอุปกรณ์สำเร็จ!',
                    text: 'ระบบได้บันทึกอุปกรณ์ใหม่ \"$item_name\" เรียบร้อยแล้ว',
                    icon: 'success',
                    confirmButtonColor: '#27ae60',
                    confirmButtonText: 'ตกลง',
                    timer: 2000,
                    timerProgressBar: true
                }).then(() => {
                    window.location.href = 'add_item.php';
                });
            </script></body></html>";
        exit();
    } else {
        echo "<!DOCTYPE html><html lang='th'><head><meta charset='UTF-8'><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><link rel='stylesheet' href='style.css'></head><body><script>
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด!',
                    text: 'ไม่สามารถเพิ่มอุปกรณ์ได้: " . mysqli_error($conn) . "',
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    confirmButtonText: 'ตกลง'
                }).then(() => {
                    window.location.href = 'add_item.php';
                });
            </script></body></html>";
        exit();
    }
}

// ดึงรายการกล่องทั้งหมดจากตารางใหม่
$box_query = "SELECT box_id, box_name FROM boxes ORDER BY box_id ASC";
$box_result = mysqli_query($conn, $box_query);
$boxes = [];
while($b = mysqli_fetch_assoc($box_result)) { 
    $boxes[] = $b; 
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เพิ่มอุปกรณ์ใหม่ - Office System</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="container shadow-main">
    <h2 class="main-title" style="font-size: 28px; font-weight: 800; margin-bottom: 30px;">➕ เพิ่มอุปกรณ์ใหม่</h2>

    <form action="" method="POST" enctype="multipart/form-data">
        
        <!-- ข้อมูลอุปกรณ์ -->
        <div class="form-section">
            <h3 style="color: var(--primary); margin-top: 0; margin-bottom: 20px; font-size: 18px;">📋 ข้อมูลอุปกรณ์</h3>
            
            <div class="form-group">
                <label>ชื่ออุปกรณ์ *</label>
                <input type="text" name="item_name" placeholder="เช่น ไขควง, สว่าน" required>
            </div>

            <div class="form-group">
                <label>รายละเอียด/ข้อมูลเพิ่มเติม</label>
                <textarea name="specification" placeholder="เช่น สเปกหรือยี่ห้อ" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label>จำนวน *</label>
                <input type="number" name="amount" placeholder="จำนวนรวม" min="1" value="1" required>
            </div>
        </div>

        <!-- เลือกกล่อง หรือสร้างกล่องใหม่ -->
        <div class="form-section">
            <h3 style="color: var(--primary); margin-top: 0; margin-bottom: 20px; font-size: 18px;">📦 จัดเก็บในกล่อง</h3>
            
            <div class="toggle-section">
                <label style="margin-bottom: 10px; display: block; cursor: pointer;">
                    <input type="radio" name="box_choice" value="existing" checked onchange="toggleBoxSection()"> 
                    เลือกจากกล่องที่มีอยู่
                </label>

                <div id="existing_box_section">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>เลือกกล่อง *</label>
                        <select name="existing_box_id" required>
                            <option value="">-- เลือกกล่อง --</option>
                            <?php foreach($boxes as $box): ?>
                                <option value="<?php echo $box['box_id']; ?>">
                                    <?php echo $box['box_id']; ?> - <?php echo $box['box_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="toggle-section">
                <label style="margin-bottom: 10px; display: block; cursor: pointer;">
                    <input type="radio" name="box_choice" value="new" onchange="toggleBoxSection()"> 
                    สร้างกล่องใหม่
                </label>

                <div id="new_box_section" class="hidden">
                    <div class="form-group">
                        <label>รหัสกล่องใหม่ (เช่น BOX-01) *</label>
                        <input type="text" name="new_box_id" placeholder="BOX-01">
                    </div>

                    <div class="form-group">
                        <label>ชื่อกล่องใหม่ *</label>
                        <input type="text" name="new_box_name" placeholder="เช่น เครื่องเขียน">
                    </div>

                    <div class="form-group">
                        <label>สถานที่เก็บ</label>
                        <input type="text" name="location" placeholder="เช่น ชั้นที่ 1">
                    </div>
                </div>
            </div>
        </div>

        <!-- อัพโหลดรูปภาพ -->
        <div class="form-section">
            <h3 style="color: var(--primary); margin-top: 0; margin-bottom: 20px; font-size: 18px;">🖼️ รูปภาพอุปกรณ์</h3>
            
            <div class="custom-file-upload">
                <input type="file" name="item_image" accept="image/jpeg,image/png" onchange="previewImage(event)">
                <span class="upload-icon">📸</span>
                <span class="upload-text">คลิกเพื่อเลือกรูปภาพ หรือลากไฟล์มาวาง</span>
                <span class="upload-hint">รองรับไฟล์ JPG, PNG (แนะนำขนาดสี่เหลี่ยมจัตุรัส)</span>
            </div>

            <div class="preview-container">
                <img id="preview" class="preview-img">
            </div>
        </div>

        <!-- ปุ่มบันทึก -->
        <div style="text-align: center; margin-top: 30px; margin-bottom: 20px;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">💾 บันทึกอุปกรณ์ใหม่</button>
            <a href="index.php" class="btn btn-outline" style="margin-left: 15px; padding: 12px 30px; font-size: 16px;">← กลับหน้าหลัก</a>
        </div>
    </form>
</div>

<script>
function toggleBoxSection() {
    const boxChoice = document.querySelector('input[name="box_choice"]:checked').value;
    const existingBox = document.getElementById('existing_box_section');
    const newBox = document.getElementById('new_box_section');
    
    if (boxChoice === 'existing') {
        existingBox.classList.remove('hidden');
        newBox.classList.add('hidden');
        document.querySelector('select[name="existing_box_id"]').required = true;
        document.querySelector('input[name="new_box_id"]').required = false;
        document.querySelector('input[name="new_box_name"]').required = false;
    } else {
        existingBox.classList.add('hidden');
        newBox.classList.remove('hidden');
        document.querySelector('select[name="existing_box_id"]').required = false;
        document.querySelector('input[name="new_box_id"]').required = true;
        document.querySelector('input[name="new_box_name"]').required = true;
    }
}

function previewImage(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('preview');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}
</script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>