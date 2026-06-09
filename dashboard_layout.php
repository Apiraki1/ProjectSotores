<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ดึงข้อมูลสถิติ
$total_items_q = mysqli_query($conn, "SELECT COUNT(DISTINCT ID) as total FROM office_tools_combined_db");
$total_items = mysqli_fetch_assoc($total_items_q)['total'];

$total_boxes_q = mysqli_query($conn, "SELECT COUNT(DISTINCT box_id) as total FROM office_tools_combined_db");
$total_boxes = mysqli_fetch_assoc($total_boxes_q)['total'];

$borrowed_items_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_history WHERE status = 'borrowing'");
$borrowed_items = mysqli_fetch_assoc($borrowed_items_q)['total'];

$total_users_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$total_users = mysqli_fetch_assoc($total_users_q)['total'];

// ดึงข้อมูล low stock
$low_stock_q = mysqli_query($conn, "SELECT item_name, amount, box_id FROM office_tools_combined_db WHERE amount <= 2 AND amount > 0 ORDER BY amount ASC LIMIT 5");

// ดึงข้อมูล empty stock
$empty_stock_q = mysqli_query($conn, "SELECT item_name, box_id FROM office_tools_combined_db WHERE amount = 0 LIMIT 5");

// ดึง recent borrowing
$recent_q = mysqli_query($conn, "
    SELECT bh.*, u.fullname, db.item_name
    FROM borrow_history bh
    JOIN users u ON bh.user_id = u.user_id
    LEFT JOIN office_tools_combined_db db ON bh.item_id = db.ID
    ORDER BY bh.borrow_date DESC, bh.borrow_time DESC
    LIMIT 8
");

// ดึง top users
$top_users_q = mysqli_query($conn, "
    SELECT users.fullname, COUNT(*) as count
    FROM borrow_history
    JOIN users ON borrow_history.user_id = users.user_id
    WHERE borrow_history.borrow_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY users.user_id
    ORDER BY count DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Layout - Office System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .dashboard-container {
            padding: 20px;
            background: var(--bg-main);
            min-height: 100vh;
        }

        .dashboard-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
        }

        .dashboard-header h1 {
            font-size: 32px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 5px;
        }

        .dashboard-header p {
            color: var(--text-muted);
            font-size: 14px;
        }

        .grid-container {
            display: flex;
            flex-direction: row;
            gap: 20px;
            flex-wrap: wrap;
            align-content: flex-start;
        }

        .grid-item {
            background: var(--panel-white);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            color: var(--text-main);
        }

        .grid-item:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(0, 217, 255, 0.1);
            transform: translateY(-2px);
        }

        /* Stat Cards */
        .grid-item.stat {
            height: 140px;
            width: calc(25% - 15px);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .stat-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--primary);
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-top: 5px;
        }

        /* Alert Box */
        .grid-item.alerts {
            width: calc(35% - 10px);
            height: 300px;
            overflow-y: auto;
        }

        .grid-item.alerts h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 15px;
        }

        .alert-item {
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 6px;
            border-left: 4px solid;
            font-size: 13px;
        }

        .alert-item.low-stock {
            background: rgba(245, 158, 11, 0.1);
            border-left-color: var(--warning);
            color: var(--warning);
        }

        .alert-item.empty-stock {
            background: rgba(239, 68, 68, 0.1);
            border-left-color: var(--danger);
            color: var(--danger);
        }

        /* Recent Activity */
        .grid-item.recent {
            width: calc(65% - 10px);
            height: 300px;
            overflow-y: auto;
        }

        .grid-item.recent h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 15px;
        }

        .activity-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 30px;
            height: 30px;
            background: var(--primary-light);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 16px;
            flex-shrink: 0;
        }

        .activity-info {
            flex: 1;
        }

        .activity-user {
            font-weight: 600;
            color: var(--text-main);
        }

        .activity-time {
            color: var(--text-muted);
            font-size: 11px;
        }

        /* Top Users */
        .grid-item.top-users {
            width: 100%;
            min-height: 250px;
        }

        .grid-item.top-users h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 15px;
        }

        .user-rank {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .user-rank:last-child {
            border-bottom: none;
        }

        .rank-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .rank-number {
            width: 28px;
            height: 28px;
            background: var(--primary-light);
            color: var(--primary);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
        }

        .rank-name {
            font-weight: 600;
            color: var(--text-main);
        }

        .rank-count {
            background: var(--primary-light);
            color: var(--primary);
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }

        /* Scrollbar */
        .grid-item::-webkit-scrollbar {
            width: 6px;
        }

        .grid-item::-webkit-scrollbar-track {
            background: var(--bg-main);
            border-radius: 10px;
        }

        .grid-item::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }

        .grid-item::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* Action Buttons */
        .dashboard-actions {
            margin-top: 30px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .dashboard-actions .btn {
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 600;
        }

        @media (max-width: 1400px) {
            .grid-item.stat {
                width: calc(33.33% - 15px);
            }
            
            .grid-item.alerts {
                width: 100%;
            }
            
            .grid-item.recent {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .grid-item.stat {
                width: calc(50% - 10px);
            }
            
            .grid-item.alerts,
            .grid-item.recent,
            .grid-item.top-users {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>📊 Dashboard</h1>
        <p>สรุปข้อมูลระบบการยืมอุปกรณ์</p>
    </div>

    <div class="grid-container">
        <!-- Stat Cards -->
        <div class="grid-item stat">
            <div class="stat-icon">📦</div>
            <div class="stat-value"><?php echo $total_items; ?></div>
            <div class="stat-label">อุปกรณ์ทั้งหมด</div>
        </div>

        <div class="grid-item stat">
            <div class="stat-icon">🗂️</div>
            <div class="stat-value"><?php echo $total_boxes; ?></div>
            <div class="stat-label">กล่องทั้งหมด</div>
        </div>

        <div class="grid-item stat">
            <div class="stat-icon">🔄</div>
            <div class="stat-value"><?php echo $borrowed_items; ?></div>
            <div class="stat-label">ยืมอยู่</div>
        </div>

        <div class="grid-item stat">
            <div class="stat-icon">👥</div>
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-label">ผู้ใช้</div>
        </div>

        <!-- Alerts Section -->
        <div class="grid-item alerts">
            <h3>⚠️ แจ้งเตือน</h3>
            
            <?php 
            $has_alerts = false;
            
            if (mysqli_num_rows($low_stock_q) > 0) {
                $has_alerts = true;
                mysqli_data_seek($low_stock_q, 0);
                while($item = mysqli_fetch_assoc($low_stock_q)): 
            ?>
            <div class="alert-item low-stock">
                🔸 <?php echo htmlspecialchars($item['item_name']); ?>
                <br><small>เหลือ <?php echo $item['amount']; ?> ชิ้น</small>
            </div>
            <?php 
                endwhile;
            }
            
            if (mysqli_num_rows($empty_stock_q) > 0) {
                $has_alerts = true;
                mysqli_data_seek($empty_stock_q, 0);
                while($item = mysqli_fetch_assoc($empty_stock_q)): 
            ?>
            <div class="alert-item empty-stock">
                ❌ <?php echo htmlspecialchars($item['item_name']); ?>
                <br><small>ของหมดแล้ว</small>
            </div>
            <?php 
                endwhile;
            }
            
            if (!$has_alerts) {
                echo '<div style="text-align: center; color: var(--success); padding: 20px;">✅ ไม่มีแจ้งเตือน</div>';
            }
            ?>
        </div>

        <!-- Recent Activity Section -->
        <div class="grid-item recent">
            <h3>📋 กิจกรรมล่าสุด</h3>
            
            <?php 
            if (mysqli_num_rows($recent_q) > 0) {
                while($activity = mysqli_fetch_assoc($recent_q)):
                    $is_return = ($activity['status'] == 'returned');
                    $borrow_time = new DateTime($activity['borrow_date'] . ' ' . $activity['borrow_time']);
                    $time_ago = $borrow_time->diff(new DateTime())->format('%dวัน %hชั่วโมง');
            ?>
            <div class="activity-item">
                <div class="activity-icon"><?php echo $is_return ? '✓' : '📦'; ?></div>
                <div class="activity-info">
                    <div class="activity-user"><?php echo htmlspecialchars($activity['fullname']); ?> <?php echo $is_return ? 'คืน' : 'ยืม'; ?></div>
                    <div class="activity-time"><?php echo $time_ago; ?> ที่แล้ว</div>
                </div>
            </div>
            <?php 
                endwhile;
            }
            ?>
        </div>

        <!-- Top Users Section -->
        <div class="grid-item top-users">
            <h3>🏆 ผู้ใช้ยืมเยอะที่สุด (30 วัน)</h3>
            
            <?php 
            if (mysqli_num_rows($top_users_q) > 0) {
                $rank = 1;
                while($user = mysqli_fetch_assoc($top_users_q)):
            ?>
            <div class="user-rank">
                <div class="rank-info">
                    <div class="rank-number">#<?php echo $rank; ?></div>
                    <div class="rank-name"><?php echo htmlspecialchars($user['fullname']); ?></div>
                </div>
                <div class="rank-count"><?php echo $user['count']; ?> ครั้ง</div>
            </div>
            <?php 
                    $rank++;
                endwhile;
            }
            ?>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="dashboard-actions">
        <a href="admin_dashboard.php" class="btn btn-outline">🏠 Dashboard เดิม</a>
        <a href="manage_users.php" class="btn btn-outline">👥 จัดการผู้ใช้</a>
        <a href="history.php?view=admin" class="btn btn-outline">📋 ประวัติการยืม</a>
        <a href="add_item.php" class="btn btn-primary">➕ เพิ่มอุปกรณ์</a>
        <a href="manage_items.php" class="btn btn-primary">🛠️ จัดการระบบ</a>
    </div>
</div>

<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>