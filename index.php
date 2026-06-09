<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$stmt_u = mysqli_prepare($conn, "SELECT fullname, role FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_u, "i", $user_id);
mysqli_stmt_execute($stmt_u);
$user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));

// รับค่าการค้นหา
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$is_searching = !empty($search);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office System - Inventory</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="container">
    <!-- Header Section -->
    <div class="page-header">
        <div class="page-title">
            <h1>📦 ระบบจัดการอุปกรณ์</h1>
            <p class="page-subtitle">ยินดีต้อนรับคุณ <span style="color: var(--primary); font-weight: 700;"><?php echo htmlspecialchars($user_data['fullname']); ?></span> (<?php echo strtoupper($user_data['role']); ?>)</p>
        </div>
        <div class="header-actions">
            <a href="history.php?view=my" class="btn btn-outline">🕒 ประวัติของฉัน</a>
            <?php if($user_data['role'] == 'admin'): ?>
                <a href="admin_dashboard.php" class="btn btn-primary">⚙️ จัดการระบบ</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Search Section -->
    <div class="search-section">
        <form action="" method="GET" class="search-form">
            <input type="text" name="search" placeholder="ค้นหาชื่ออุปกรณ์, รายละเอียด หรือรหัสกล่อง..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">🔍 ค้นหา</button>
            <?php if($is_searching): ?>
                <a href="index.php" class="clear-btn">ล้างการค้นหา</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if(!$is_searching): ?>
        <!-- Mode: Show Boxes -->
        <h2 style="margin-bottom: 25px; color: var(--text-main);">📂 รายการกล่องอุปกรณ์</h2>
        <div class="grid">
            <?php
            $box_sql = "SELECT b.box_id, b.box_name, b.location, b.box_status, COUNT(i.id) as item_count 
                       FROM boxes b
                       LEFT JOIN items i ON b.box_id = i.box_id
                       GROUP BY b.box_id 
                       ORDER BY b.box_id ASC";
            $box_res = mysqli_query($conn, $box_sql);
            while($box = mysqli_fetch_assoc($box_res)):
                $display_id = $box['box_id'];
                $is_box_borrowed = ($box['box_status'] === 'borrowed');
            ?>
            <div class="card <?php echo $is_box_borrowed ? 'borrowed' : ''; ?>">
                <div class="card-header">
                    <div class="card-title"><?php echo htmlspecialchars($box['box_name']); ?></div>
                    <span class="status-badge <?php echo $is_box_borrowed ? 'status-borrowed' : 'status-available'; ?>">
                        <?php echo $is_box_borrowed ? 'ถูกยืมแล้ว' : 'เปิดใช้งาน'; ?>
                    </span>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed var(--border-color);">
                        <span style="color: var(--text-muted); font-size: 13px;">รหัสกล่อง</span>
                        <span style="font-weight: 700; color: <?php echo $is_box_borrowed ? 'var(--status-borrow-text)' : 'var(--primary)'; ?>;"><?php echo htmlspecialchars($display_id); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed var(--border-color);">
                        <span style="color: var(--text-muted); font-size: 13px;">สถานที่</span>
                        <span style="color: var(--text-main);"><?php echo htmlspecialchars($box['location']); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0;">
                        <span style="color: var(--text-muted); font-size: 13px;">ของในกล่อง</span>
                        <span style="font-weight: 700; color: var(--text-main);"><?php echo $box['item_count']; ?> รายการ</span>
                    </div>
                </div>

                <div style="display: flex; gap: 8px; margin-top: auto;">
                    <?php if(!$is_box_borrowed): ?>
                        <a href="view_box.php?box_id=<?php echo urlencode($box['box_id']); ?>" class="btn btn-outline" style="flex: 1;">📦 ดูของ</a>
                        <button onclick="confirmBorrowBox('<?php echo $box['box_id']; ?>', '<?php echo htmlspecialchars($box['box_name']); ?>')" class="btn btn-primary" style="flex: 1.5;">🤝 ยืมยกกล่อง</button>
                    <?php else: ?>
                        <button class="btn btn-outline" disabled style="flex: 1; cursor: not-allowed; opacity: 0.7;">📦 ถูกยืมแล้ว</button>
                        <button class="btn btn-outline" disabled style="flex: 1.5; cursor: not-allowed; opacity: 0.7;">❌ ไม่ว่าง</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

    <?php else: ?>
        <!-- Mode: Show Search Results -->
        <h2 style="margin-bottom: 25px; color: var(--text-main);">🔍 ผลการค้นหาสำหรับ: "<?php echo htmlspecialchars($search); ?>"</h2>
        <div class="grid">
            <?php
            $search_sql = "SELECT i.*, b.box_name 
                          FROM items i
                          JOIN boxes b ON i.box_id = b.box_id
                          WHERE i.item_name LIKE '%$search%' 
                          OR i.specification LIKE '%$search%' 
                          OR b.box_id LIKE '%$search%'
                          OR b.box_name LIKE '%$search%'";
            $search_res = mysqli_query($conn, $search_sql);
            
            if(mysqli_num_rows($search_res) > 0):
                while($row = mysqli_fetch_assoc($search_res)):
                    $is_empty = ($row['amount'] <= 0);
                    $img_path = "img/tools/" . $row['id'] . ".jpg";
                    if(!file_exists($img_path)) $img_path = "img/no-image.jpeg";
            ?>
            <div class="card <?php echo $is_empty ? 'borrowed' : ''; ?>">
                <img src="<?php echo $img_path; ?>" class="card-img" alt="Tool Image" style="<?php echo $is_empty ? 'filter: grayscale(1) opacity(0.6);' : ''; ?>">
                <div class="card-header">
                    <div class="card-title"><?php echo htmlspecialchars($row['item_name']); ?></div>
                    <span class="status-badge <?php echo $is_empty ? 'status-borrowed' : 'status-available'; ?>">
                        <?php echo $is_empty ? 'ของหมด' : 'ว่าง'; ?>
                    </span>
                </div>
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 10px;"><?php echo htmlspecialchars($row['specification'] ?: 'ไม่มีรายละเอียด'); ?></p>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: auto; padding-top: 15px; border-top: 1px solid var(--border-color);">
                    <span style="color: var(--text-muted); font-size: 12px;">ในกล่อง: <?php echo htmlspecialchars($row['box_name']); ?></span>
                    <span style="font-weight: 700; color: <?php echo $is_empty ? 'var(--status-borrow-text)' : 'var(--success)'; ?>">
                        คงเหลือ: <?php echo $row['amount']; ?>
                    </span>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <?php if(!$is_empty): ?>
                        <button onclick="confirmBorrow(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['item_name']); ?>')" class="btn btn-primary" style="flex: 1;">🤝 ยืมของ</button>
                    <?php else: ?>
                        <button class="btn btn-outline" disabled style="flex: 1; cursor: not-allowed; opacity: 0.7; color: var(--status-borrow-text); border-color: var(--status-borrow-text);">❌ ของหมด</button>
                    <?php endif; ?>
                    <a href="history.php?view=item&id=<?php echo $row['id']; ?>" class="btn btn-outline" title="ดูประวัติ">📋</a>
                </div>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 80px 0;">
                <div style="font-size: 64px; margin-bottom: 20px;">🔍</div>
                <h3 style="color: var(--text-main);">ไม่พบข้อมูลที่คุณค้นหา</h3>
                <p style="color: var(--text-muted);">ลองใช้คำค้นหาอื่น หรือตรวจสอบตัวสะกดอีกครั้ง</p>
            </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script src="theme_switcher.js"></script>
<script>
function confirmBorrow(itemId, itemName) {
    Swal.fire({
        title: 'ยืนยันการยืม?',
        text: 'คุณต้องการยืม ' + itemName + ' ใช่หรือไม่?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ยืนยันการยืม',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: 'var(--primary)',
        cancelButtonColor: 'var(--secondary)',
        reverseButtons: true
    }).then(result => {
        if (result.isConfirmed) {
            window.location.href = 'actions.php?act=borrow&id=' + itemId;
        }
    });
}

function confirmBorrowBox(boxId, boxName) {
    Swal.fire({
        title: 'ยืมทั้งกล่อง?',
        text: 'ต้องการยืมอุปกรณ์ทั้งหมดใน ' + boxName + ' ใช่หรือไม่',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--primary)',
        cancelButtonColor: 'var(--secondary)',
        confirmButtonText: 'ใช่, ยืมทั้งกล่อง',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'actions.php?act=borrow&all_box_id=' + boxId;
        }
    });
}
</script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>