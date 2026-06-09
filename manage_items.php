<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('เฉพาะผู้ดูแลระบบเท่านั้นที่เข้าถึงหน้านี้ได้!'); window.location='index.php';</script>";
    exit();
}

// ย้ายตำแหน่งอุปกรณ์
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['item_id'])) {
    $item_id = mysqli_real_escape_string($conn, $_POST['item_id']);
    $new_box_id = mysqli_real_escape_string($conn, $_POST['new_box_id']);

    $get_box = mysqli_query($conn, "SELECT box_name FROM office_tools_combined_db WHERE box_id = '$new_box_id' LIMIT 1");
    $box_info = mysqli_fetch_assoc($get_box);
    $new_box_name = $box_info['box_name'];

    $sql = "UPDATE office_tools_combined_db SET 
            box_id = '$new_box_id', 
            box_name = '$new_box_name' 
            WHERE ID = '$item_id'";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('ย้ายตำแหน่งสำเร็จ!'); window.location='manage_items.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

$box_query = "SELECT DISTINCT box_id, box_name FROM office_tools_combined_db WHERE box_id != 'ยังไม่ระบุ' ORDER BY box_id ASC";
$box_result = mysqli_query($conn, $box_query);
$boxes = [];
while($b = mysqli_fetch_assoc($box_result)) { $boxes[] = $b; }

$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$sql = "SELECT * FROM office_tools_combined_db WHERE item_name LIKE '%$search%' ORDER BY item_name ASC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin: จัดการย้ายอุปกรณ์ - Office System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600&display=swap" rel="stylesheet">
</head>
<body>
<?php include('navbar.php'); ?>
<div class="container shadow-main">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="color: var(--text-main);">🛠️ จัดการตำแหน่งอุปกรณ์ (Admin Only)</h2>
        <form action="" method="GET">
            <input type="text" name="q" placeholder="ค้นหาชื่ออุปกรณ์..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 10px; border-radius: 8px; border: 1px solid var(--border-color); width: 250px; background: var(--panel-white); color: var(--text-main);">
        </form>
    </div>
    
    <hr style="opacity: 0.1; margin-bottom: 20px; border-color: var(--border-color);">

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ชื่ออุปกรณ์</th>
                    <th>กล่องปัจจุบัน</th>
                    <th>ย้ายไปที่กล่อง...</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>
                        <strong style="color: var(--text-main);"><?php echo $row['item_name']; ?></strong><br>
                        <small style="color: var(--text-muted);">ID: <?php echo $row['ID']; ?></small>
                    </td>
                    <td>
                        <span style="background: var(--primary-light); color: var(--primary); padding: 2px 8px; border-radius: 5px; font-weight: 700; font-size: 12px;"><?php echo $row['box_id']; ?></span><br>
                        <small style="color: var(--text-muted);"><?php echo $row['box_name']; ?></small>
                    </td>
                    <td>
                        <form action="" method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="item_id" value="<?php echo $row['ID']; ?>">
                            <select name="new_box_id" required style="padding: 8px; border-radius: 8px; border: 1px solid var(--border-color); flex: 1; background: var(--panel-white); color: var(--text-main);">
                                <option value="">-- เลือกกล่องใหม่ --</option>
                                <?php foreach($boxes as $box): ?>
                                    <option value="<?php echo $box['box_id']; ?>" <?php echo ($row['box_id'] == $box['box_id']) ? 'selected' : ''; ?>>
                                        <?php echo $box['box_id']; ?> - <?php echo $box['box_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary" style="padding: 8px 15px; font-size: 12px;">อัปเดต</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 30px;">
        <a href="admin_dashboard.php" class="btn btn-outline">← กลับ Dashboard</a>
    </div>
</div>
<script src="theme_switcher.js"></script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>