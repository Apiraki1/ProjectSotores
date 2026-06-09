<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$u_id = (int)$_SESSION['user_id'];
$u_role = $_SESSION['role'];
$view = isset($_GET['view']) ? $_GET['view'] : 'my';

// ตรวจสอบสิทธิ์สำหรับหน้า Admin
if ($view == 'admin' && $u_role !== 'admin') {
    header("Location: history.php?view=my");
    exit();
}

// ข้อมูลอ้างอิงสำหรับหน้า Item
$item_data = null;
if ($view == 'item') {
    if (!isset($_GET['id'])) {
        header("Location: index.php");
        exit();
    }
    $item_id_param = mysqli_real_escape_string($conn, $_GET['id']);
    $item_q = mysqli_query($conn, "SELECT item_name, specification, box_id FROM office_tools_combined_db WHERE ID = '$item_id_param'");
    $item_data = mysqli_fetch_assoc($item_q);
}

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php 
        if($view == 'admin') echo "ประวัติการยืมทั้งหมด - Admin";
        elseif($view == 'item') echo "ประวัติอุปกรณ์ - " . ($item_data['item_name'] ?? '');
        else echo "ประวัติการยืมของฉัน";
    ?> - Office System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="container shadow-main">
    
    <?php if($view == 'my'): ?>
        <!-- ================= MY HISTORY ================= -->
        <div class="page-header">
            <div class="page-title">
                <h1>📋 ประวัติการยืมของฉัน</h1>
                <p class="page-subtitle">ติดตามสถานะและประวัติการยืม-คืนอุปกรณ์ของคุณ</p>
            </div>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>อุปกรณ์</th>
                        <th>วันที่ยืม</th>
                        <th>วันที่คืน</th>
                        <th style="text-align:center;">สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT bh.*, db.item_name, db.specification, db.box_id, db.box_name
                            FROM borrow_history bh
                            LEFT JOIN office_tools_combined_db db ON bh.item_id = db.ID
                            WHERE bh.user_id = $u_id
                            ORDER BY bh.borrow_date DESC, bh.borrow_time DESC";
                    $res = mysqli_query($conn, $sql);
                    if (mysqli_num_rows($res) > 0) {
                        while($row = mysqli_fetch_assoc($res)) {
                            $item_id = $row['item_id'];
                            $borrow_dt = $row['borrow_date'] . " " . $row['borrow_time'];
                            $return_dt = ($row['return_date'] && $row['return_date'] != '0000-00-00') ? $row['return_date'] . " " . $row['return_time'] : null;
                            
                            if (!is_numeric($item_id) || strpos($item_id, 'BOX') !== false) {
                                $box_q = mysqli_query($conn, "SELECT box_name FROM office_tools_combined_db WHERE box_id = '$item_id' LIMIT 1");
                                $box_info = mysqli_fetch_assoc($box_q);
                                $display_name = "📦 " . ($box_info['box_name'] ?? $item_id);
                                $display_sub = "ยืมทั้งกล่อง รหัส: " . $item_id;
                            } else {
                                $display_name = "🔧 " . ($row['item_name'] ?? "รหัส #$item_id");
                                $display_sub = $row['specification'] ?? '';
                            }
                    ?>
                    <tr>
                        <td>
                            <strong style="color: var(--text-main);"><?php echo $display_name; ?></strong><br>
                            <small style="color: var(--text-muted); font-size: 11px;"><?php echo $display_sub; ?></small>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($borrow_dt)); ?></td>
                        <td><?php echo $return_dt ? date('d/m/Y H:i', strtotime($return_dt)) : '<span style="color: var(--warning); font-weight: 600;">กำลังยืม</span>'; ?></td>
                        <td style="text-align:center;">
                            <?php if ($row['status'] == 'borrowing'): ?>
                                <button type="button" onclick="confirmReturn(<?php echo $row['history_id']; ?>, '<?php echo htmlspecialchars($display_name); ?>')" class="btn btn-primary" style="font-size: 12px; padding: 6px 15px;">คืนของ</button>
                            <?php else: ?>
                                <span class="status-badge status-available">คืนแล้ว</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php } 
                    } else { ?>
                        <tr><td colspan="4" style="text-align:center; padding: 40px; color: var(--text-muted);">ไม่พบประวัติการยืมของคุณ</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    <?php elseif($view == 'admin'): ?>
        <!-- ================= ADMIN HISTORY ================= -->
        <h2 style="color: var(--primary); border-left: 5px solid var(--primary); padding-left: 15px; margin-bottom: 20px;">📋 ประวัติการยืมทั้งหมด (Admin)</h2>

        <div style="display: flex; gap: 10px; margin-bottom: 20px; align-items: center; background: var(--bg-main); padding: 15px; border-radius: 10px; border: 1px solid var(--border-color);">
            <label style="font-weight: 600; color: var(--text-main);">🔍 ฟิลเตอร์:</label>
            <select id="filter_status" onchange="filterTable()" style="padding: 8px; border-radius: 5px; border: 1px solid var(--border-color); background: var(--panel-white); color: var(--text-main);">
                <option value="">-- ทั้งหมด --</option>
                <option value="borrowing">กำลังยืม</option>
                <option value="returned">คืนแล้ว</option>
            </select>
            <input type="text" id="filter_user" placeholder="ค้นหาชื่อผู้ใช้..." onkeyup="filterTable()" style="padding: 8px; border-radius: 5px; border: 1px solid var(--border-color); flex: 1; background: var(--panel-white); color: var(--text-main);">
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ผู้ใช้งาน</th>
                        <th>อุปกรณ์/กล่อง</th>
                        <th>วันที่ยืม</th>
                        <th>วันที่คืน</th>
                        <th>สถานะ</th>
                        <th style="text-align: center;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody id="history_table">
                    <?php
                    $sql = "SELECT bh.*, u.fullname, i.item_name, i.specification, b.box_name as box_title
                            FROM borrow_history bh
                            JOIN users u ON bh.user_id = u.user_id 
                            LEFT JOIN items i ON bh.item_id = CAST(i.id AS CHAR)
                            LEFT JOIN boxes b ON bh.item_id = b.box_id
                            ORDER BY bh.borrow_date DESC, bh.borrow_time DESC";
                    $res = mysqli_query($conn, $sql);
                    if (mysqli_num_rows($res) > 0) {
                        while($row = mysqli_fetch_assoc($res)) {
                            $item_id = $row['item_id'];
                            $borrow_dt = $row['borrow_date'] . " " . $row['borrow_time'];
                            $return_dt = ($row['return_date'] && $row['return_date'] != '0000-00-00') ? $row['return_date'] . " " . $row['return_time'] : null;
                            
                            if (!is_numeric($item_id) || strpos($item_id, 'BOX') !== false) {
                                $display_name = "📦 " . ($row['box_title'] ?? $item_id);
                                $display_sub = "รหัส: " . $item_id;
                            } else {
                                $display_name = "🔧 " . ($row['item_name'] ?? 'ไม่พบข้อมูล');
                                $display_sub = $row['specification'] ?? '';
                            }
                    ?>
                    <tr class="history-row" data-status="<?php echo $row['status']; ?>" data-user="<?php echo strtolower($row['fullname']); ?>">
                        <td><strong><?php echo $row['fullname']; ?></strong></td>
                        <td><strong><?php echo $display_name; ?></strong><br><small style="color: var(--text-muted); font-size: 11px;"><?php echo $display_sub; ?></small></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($borrow_dt)); ?></td>
                        <td><?php echo $return_dt ? date('d/m/Y H:i', strtotime($return_dt)) : '-'; ?></td>
                        <td>
                            <span class="status-badge <?php echo ($row['status'] == 'returned') ? 'status-available' : 'status-borrowed'; ?>">
                                <?php echo ($row['status'] == 'returned') ? 'คืนแล้ว' : 'กำลังยืม'; ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($row['status'] == 'borrowing'): ?>
                                <button type="button" class="btn btn-primary" style="font-size: 11px; padding: 5px 10px;" onclick="confirmAdminReturn(<?php echo $row['history_id']; ?>, '<?php echo htmlspecialchars($row['fullname']); ?>', '<?php echo htmlspecialchars($display_name); ?>')">✓ คืน</button>
                            <?php else: ?>
                                <span style="color: var(--success); font-weight: 600;">✓ คืนแล้ว</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php } 
                    } else { ?>
                        <tr><td colspan='6' style='text-align:center; padding: 30px; color: var(--text-muted);'>ไม่มีประวัติการยืม</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    <?php elseif($view == 'item'): ?>
        <!-- ================= ITEM HISTORY ================= -->
        <h2>📜 ประวัติการใช้งาน: <?php echo htmlspecialchars($item_data['item_name'] ?? 'ไม่พบชื่อ'); ?></h2>
        <p style="margin-bottom: 20px; color: var(--text-muted);">รายละเอียด: <?php echo htmlspecialchars($item_data['specification'] ?? '-'); ?></p>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ผู้ใช้งาน</th>
                        <th>รายการ</th>
                        <th>วันที่ยืม/เวลายืม</th>
                        <th>วันที่คืน/เวลาคืน</th>
                        <th>สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $item_id_param = mysqli_real_escape_string($conn, $_GET['id']);
                    $box_id_ref = $item_data['box_id'] ?? '';
                    $sql = "SELECT bh.*, u.fullname FROM borrow_history bh 
                            JOIN users u ON bh.user_id = u.user_id 
                            WHERE bh.item_id = '$item_id_param' OR bh.item_id = '$box_id_ref' 
                            ORDER BY bh.borrow_date DESC, bh.borrow_time DESC";
                    $res = mysqli_query($conn, $sql);
                    if ($res && mysqli_num_rows($res) > 0) {
                        while($row = mysqli_fetch_assoc($res)) {
                            $borrow_dt = $row['borrow_date'] . " " . $row['borrow_time'];
                            $return_dt = ($row['return_date'] && $row['return_date'] != '0000-00-00') ? $row['return_date'] . " " . $row['return_time'] : null;
                            $is_box_entry = (!is_numeric($row['item_id']));
                    ?>
                    <tr>
                        <td><?php echo $row['fullname']; ?></td>
                        <td>
                            <?php if ($is_box_entry): ?>
                                <span style="color: var(--warning); font-weight: bold;">📦 ยืมทั้งกล่อง (<?php echo $row['item_id']; ?>)</span>
                            <?php else: ?>
                                <span>📄 ยืมรายชิ้น</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($borrow_dt)); ?></td>
                        <td><?php echo $return_dt ? date('d/m/Y H:i', strtotime($return_dt)) : '-'; ?></td>
                        <td>
                            <span class="status-badge <?php echo ($row['status'] == 'returned') ? 'status-available' : 'status-borrowed'; ?>">
                                <?php echo ($row['status'] == 'returned') ? 'คืนแล้ว' : 'กำลังยืม'; ?>
                            </span>
                        </td>
                    </tr>
                    <?php } 
                    } else { ?>
                        <tr><td colspan='5' style='text-align:center; padding: 30px;'>ยังไม่มีประวัติการใช้งานอุปกรณ์ชิ้นนี้</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div style="margin-top: 30px;">
        <a href="index.php" class="btn btn-outline">← กลับหน้าหลัก</a>
    </div>
</div>

<script src="theme_switcher.js"></script>
<script>
function confirmReturn(historyId, itemName) {
    Swal.fire({
        title: 'คืนอุปกรณ์?',
        text: 'คุณต้องการคืน ' + itemName + ' ใช่หรือไม่?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ใช่, คืนของ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: 'var(--primary)',
        cancelButtonColor: 'var(--secondary)'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'actions.php?act=return&history_id=' + historyId;
        }
    });
}

function confirmAdminReturn(historyId, userName, itemName) {
    Swal.fire({
        title: 'ยืนยันการคืน?',
        text: 'คืน ' + itemName + ' ของ ' + userName + ' ใช่หรือไม่',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--primary)',
        cancelButtonColor: 'var(--secondary)'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'actions.php?act=admin_return&history_id=' + historyId;
        }
    });
}

function filterTable() {
    const statusFilter = document.getElementById('filter_status').value.toLowerCase();
    const userFilter = document.getElementById('filter_user').value.toLowerCase();
    const rows = document.querySelectorAll('.history-row');
    
    rows.forEach(row => {
        const statusMatch = statusFilter === '' || row.getAttribute('data-status') === statusFilter;
        const userMatch = row.getAttribute('data-user').includes(userFilter);
        row.style.display = (statusMatch && userMatch) ? '' : 'none';
    });
}
</script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>tch) ? '' : 'none';
    });
}
</script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>