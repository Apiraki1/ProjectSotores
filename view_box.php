<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$box_id = isset($_GET['box_id']) ? mysqli_real_escape_string($conn, $_GET['box_id']) : '';

// ดึงข้อมูลอุปกรณ์ในกล่องจากตารางใหม่
$sql = "SELECT * FROM items WHERE box_id = '$box_id'";
$res = mysqli_query($conn, $sql);

// ดึงข้อมูลกล่องจากตาราง boxes
$box_info_q = mysqli_query($conn, "SELECT box_name, location, box_status FROM boxes WHERE box_id = '$box_id' LIMIT 1");
$box_info = mysqli_fetch_assoc($box_info_q);
$is_box_borrowed = ($box_info && $box_info['box_status'] === 'borrowed');
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>อุปกรณ์ในกล่อง <?php echo htmlspecialchars($box_id); ?></title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .drawer-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 25px;
        }

        .drawer-item {
            background: var(--panel-white);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            gap: 24px;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .drawer-item:hover {
            transform: translateX(10px);
            border-color: var(--primary);
            box-shadow: var(--shadow-lg);
        }

        .drawer-item.borrowed {
            background: var(--status-borrow-bg);
            border-color: var(--danger);
            opacity: 0.9;
        }

        .drawer-item.borrowed::after {
            background: var(--danger) !important;
        }

        .drawer-item.borrowed .drawer-title,
        .drawer-item.borrowed .drawer-spec,
        .drawer-item.borrowed .stat-tag span,
        .drawer-item.borrowed .stat-tag strong {
            color: var(--status-borrow-text) !important;
        }

        .drawer-item.borrowed:hover {
            transform: none;
            box-shadow: var(--shadow-sm);
        }

        .drawer-item::after {
            content: '';
            position: absolute;
            left: 0; top: 0; height: 100%; width: 6px;
            background: var(--primary);
            opacity: 0.8;
        }

        .drawer-image-box {
            width: 120px;
            height: 120px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            cursor: pointer;
            border: 1px solid var(--border-color);
            position: relative;
        }

        .drawer-image-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .drawer-image-box:hover img {
            transform: scale(1.1);
        }

        .image-overlay {
            position: absolute;
            bottom: 0; left: 0; width: 100%;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            font-size: 10px;
            text-align: center;
            padding: 4px 0;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .drawer-image-box:hover .image-overlay {
            opacity: 1;
        }

        .drawer-content {
            flex: 1;
        }

        .drawer-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .drawer-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-main);
        }

        .drawer-spec {
            font-size: 14px;
            color: var(--text-muted);
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .drawer-stats {
            display: flex;
            gap: 20px;
            font-size: 13px;
        }

        .stat-tag {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-main);
        }

        .drawer-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 140px;
        }

        .drawer-empty-state {
            text-align: center;
            padding: 80px;
            background: var(--panel-white);
            border-radius: 20px;
            border: 1px dashed var(--border-color);
        }

        @media (max-width: 768px) {
            .drawer-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .drawer-image-box {
                width: 100%;
                height: 200px;
            }
            .drawer-actions {
                width: 100%;
                flex-direction: row;
            }
            .drawer-actions .btn {
                flex: 1;
            }
        }
    </style>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="container">
    <div class="page-header">
        <div class="page-title">
            <h1>📦 กล่อง: <?php echo htmlspecialchars($box_info['box_name'] ?? $box_id); ?></h1>
            <p class="page-subtitle">📍 สถานที่: <?php echo htmlspecialchars($box_info['location'] ?? 'ไม่ระบุ'); ?> | รหัสกล่อง: <?php echo htmlspecialchars($box_id); ?></p>
        </div>
        <div class="header-actions">
            <?php if(!$is_box_borrowed): ?>
                <button onclick="confirmBorrowBox('<?php echo $box_id; ?>', '<?php echo htmlspecialchars($box_info['box_name']); ?>')" class="btn btn-primary">🤝 ยืมทั้งกล่อง</button>
            <?php else: ?>
                <button class="btn btn-outline" disabled style="cursor: not-allowed; opacity: 0.7; color: var(--status-borrow-text); border-color: var(--status-borrow-text);">❌ กล่องถูกยืมแล้ว</button>
            <?php endif; ?>
            <a href="index.php" class="btn btn-outline">← กลับหน้าหลัก</a>
        </div>
    </div>

    <h2 style="color: var(--text-main);">🔧 รายการอุปกรณ์ (แบบลิ้นชัก)</h2>
    
    <div class="drawer-container">
        <?php 
        if ($res && mysqli_num_rows($res) > 0):
            while($row = mysqli_fetch_assoc($res)): 
                $is_empty = ($row['amount'] <= 0 || $is_box_borrowed);
                $img_path = "img/tools/" . $row['ID'] . ".jpg";
                if(!file_exists($img_path)) $img_path = "img/no-image.jpeg";
        ?>
        <div class="drawer-item <?php echo $is_empty ? 'borrowed' : ''; ?>">
            <!-- โซนรูปภาพ (คลิกขยายได้) -->
            <div class="drawer-image-box" onclick="<?php echo !$is_empty ? "viewImage('$img_path', '".htmlspecialchars($row['item_name'])."')" : "void(0)"; ?>" style="<?php echo $is_empty ? 'cursor: default;' : ''; ?>">
                <img src="<?php echo $img_path; ?>" alt="Tool Image" style="<?php echo $is_empty ? 'filter: grayscale(1) opacity(0.6);' : ''; ?>">
                <?php if(!$is_empty): ?>
                    <div class="image-overlay">🖼️ คลิกดูรูปภาพ</div>
                <?php endif; ?>
            </div>

            <!-- โซนข้อมูล -->
            <div class="drawer-content">
                <div class="drawer-header">
                    <div class="drawer-title"><?php echo htmlspecialchars($row['item_name']); ?></div>
                    <span class="status-badge <?php echo $is_empty ? 'status-borrowed' : 'status-available'; ?>">
                        <?php echo $is_empty ? ($is_box_borrowed ? 'กล่องถูกยืม' : 'ของหมด') : 'ว่าง'; ?>
                    </span>
                </div>
                
                <div class="drawer-spec">
                    <?php echo htmlspecialchars($row['specification'] ?: 'ไม่มีรายละเอียดเพิ่มเติม'); ?>
                </div>

                <div class="drawer-stats">
                    <div class="stat-tag">
                        <span style="color: var(--text-muted);">คงเหลือ:</span>
                        <strong style="color: <?php echo $is_empty ? 'var(--status-borrow-text)' : 'var(--success)'; ?>; font-size: 16px;">
                            <?php echo $row['amount']; ?>
                        </strong>
                        <span style="font-size: 11px; color: var(--text-muted);">ชิ้น</span>
                    </div>
                    <div class="stat-tag">
                        <span style="color: var(--text-muted);">ID:</span>
                        <span style="font-family: monospace;"><?php echo $row['ID']; ?></span>
                    </div>
                </div>
            </div>

            <!-- โซนปุ่มกด -->
            <div class="drawer-actions">
                <?php if(!$is_empty): ?>
                    <button onclick="confirmBorrow(<?php echo $row['ID']; ?>, '<?php echo htmlspecialchars($row['item_name']); ?>')" class="btn btn-primary">🤝 ยืมของ</button>
                <?php else: ?>
                    <button class="btn btn-outline" disabled style="opacity: 0.7; cursor: not-allowed; color: var(--status-borrow-text); border-color: var(--status-borrow-text);">❌ ไม่ว่าง</button>
                <?php endif; ?>
                <a href="history.php?view=item&id=<?php echo $row['ID']; ?>" class="btn btn-outline">🕒 ดูประวัติ</a>
            </div>
        </div>
        <?php 
            endwhile; 
        else:
        ?>
            <div class="drawer-empty-state">
                <div style="font-size: 64px; margin-bottom: 20px;">📦</div>
                <h3 style="color: var(--text-main);">ไม่พบอุปกรณ์ในกล่องนี้</h3>
                <p style="color: var(--text-muted);">กล่องนี้อาจจะยังไม่มีการเพิ่มอุปกรณ์ลงไป</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="theme_switcher.js"></script>
<script>
function viewImage(path, title) {
    Swal.fire({
        title: title,
        imageUrl: path,
        imageAlt: title,
        confirmButtonText: 'ปิด',
        confirmButtonColor: 'var(--primary)'
    });
}

function confirmBorrow(itemId, itemName) {
    Swal.fire({
        title: 'ยืนยันการยืม?',
        text: 'คุณต้องการยืม ' + itemName + ' ใช่หรือไม่',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--primary)',
        cancelButtonColor: 'var(--secondary)',
        confirmButtonText: 'ใช่, ยืมของ'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'actions.php?act=borrow&id=' + itemId;
        }
    });
}

function confirmBorrowBox(boxId, boxName) {
    Swal.fire({
        title: 'ยืมทั้งกล่อง?',
        text: 'ยืมอุปกรณ์ทั้งหมดใน ' + boxName + ' ใช่หรือไม่',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--warning)',
        cancelButtonColor: 'var(--secondary)',
        confirmButtonText: 'ใช่, ยืมทั้งกล่อง'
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
</html>tml>