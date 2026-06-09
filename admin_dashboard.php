<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$total_items_q = mysqli_query($conn, "SELECT COUNT(DISTINCT ID) as total FROM office_tools_combined_db");
$total_items = mysqli_fetch_assoc($total_items_q)['total'];

$total_boxes_q = mysqli_query($conn, "SELECT COUNT(DISTINCT box_id) as total FROM office_tools_combined_db");
$total_boxes = mysqli_fetch_assoc($total_boxes_q)['total'];

$borrowed_items_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_history WHERE status = 'borrowing'");
$borrowed_items = mysqli_fetch_assoc($borrowed_items_q)['total'];

$total_users_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$total_users = mysqli_fetch_assoc($total_users_q)['total'];

$low_stock_q = mysqli_query($conn, "SELECT DISTINCT item_name, amount, box_id FROM office_tools_combined_db WHERE amount <= 2 AND amount > 0 ORDER BY amount ASC LIMIT 8");

$empty_stock_q = mysqli_query($conn, "SELECT DISTINCT item_name, box_id FROM office_tools_combined_db WHERE amount = 0 LIMIT 8");

$borrow_stats_q = mysqli_query($conn, "
    SELECT DATE(borrow_date) as date, COUNT(*) as count 
    FROM borrow_history 
    WHERE borrow_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(borrow_date)
    ORDER BY date ASC
");

$borrow_data = [];
while($row = mysqli_fetch_assoc($borrow_stats_q)) {
    $borrow_data[] = $row;
}

$top_users_q = mysqli_query($conn, "
    SELECT users.fullname, COUNT(*) as count
    FROM borrow_history
    JOIN users ON borrow_history.user_id = users.user_id
    WHERE borrow_history.borrow_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY users.user_id
    ORDER BY count DESC
    LIMIT 6
");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Office System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
</head>
<body>
<?php include('navbar.php'); ?>

<div class="container shadow-main">
    <div class="dashboard-header">
        <h1 class="dashboard-title">📊 Dashboard</h1>
    </div>

    <!-- สถิติ 4 ตัว -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-label">อุปกรณ์ทั้งหมด</div>
            <div class="stat-value"><?php echo $total_items; ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🗂️</div>
            <div class="stat-label">กล่องทั้งหมด</div>
            <div class="stat-value"><?php echo $total_boxes; ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🔄</div>
            <div class="stat-label">กำลังยืมอยู่</div>
            <div class="stat-value"><?php echo $borrowed_items; ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-label">จำนวนผู้ใช้</div>
            <div class="stat-value"><?php echo $total_users; ?></div>
        </div>
    </div>

    <!-- กราฟและข้อมูล -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 30px;">
        <div style="background: var(--panel-white); border: 1px solid var(--border-color); border-radius: 12px; padding: 20px;">
            <h3 style="margin-bottom: 20px; color: var(--text-main);">สถิติการยืม (7 วัน)</h3>
            <div style="height: 300px;">
                <canvas id="borrowChart"></canvas>
            </div>
        </div>

        <div style="background: var(--panel-white); border: 1px solid var(--border-color); border-radius: 12px; padding: 20px;">
            <h3 style="margin-bottom: 20px; color: var(--text-main);">ผู้ใช้ยืมเยอะ</h3>
            <?php 
            if (mysqli_num_rows($top_users_q) > 0):
                $rank = 1;
                while($user = mysqli_fetch_assoc($top_users_q)): 
            ?>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                    <span style="color: var(--text-main);"><strong>#<?php echo $rank; ?></strong> <?php echo $user['fullname']; ?></span>
                    <span class="status-badge" style="background: var(--primary-light); color: var(--primary);"><?php echo $user['count']; ?> ครั้ง</span>
                </div>
            <?php 
                $rank++;
                endwhile;
            else:
            ?>
                <p style="text-align: center; color: var(--text-muted);">ไม่มีข้อมูล</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- แจ้งเตือน -->
    <div style="background: var(--panel-white); border: 1px solid var(--border-color); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
        <h3 style="margin-bottom: 20px; color: var(--text-main);">⚠️ แจ้งเตือน</h3>
        
        <?php 
        $has_alerts = false;
        
        if (mysqli_num_rows($low_stock_q) > 0):
            $has_alerts = true;
            mysqli_data_seek($low_stock_q, 0);
            while($item = mysqli_fetch_assoc($low_stock_q)): 
        ?>
            <div style="display: flex; justify-content: space-between; padding: 12px; border-bottom: 1px solid var(--border-color); background: rgba(245, 158, 11, 0.1);">
                <span style="color: var(--warning);">🔸 <?php echo $item['item_name']; ?></span>
                <span class="status-badge" style="background: rgba(245, 158, 11, 0.2); color: var(--warning);">เหลือ <?php echo $item['amount']; ?></span>
            </div>
        <?php 
            endwhile;
        endif;
        
        if (mysqli_num_rows($empty_stock_q) > 0):
            $has_alerts = true;
            mysqli_data_seek($empty_stock_q, 0);
            while($item = mysqli_fetch_assoc($empty_stock_q)): 
        ?>
            <div style="display: flex; justify-content: space-between; padding: 12px; border-bottom: 1px solid var(--border-color); background: rgba(239, 68, 68, 0.1); color: var(--danger);">
                <span style="color: var(--danger);">❌ <?php echo $item['item_name']; ?></span>
                <span class="status-badge" style="background: rgba(239, 68, 68, 0.2); color: var(--danger);">หมดแล้ว</span>
            </div>
        <?php 
            endwhile;
        endif;
        
        if (!$has_alerts):
            echo '<div style="text-align: center; color: var(--success); padding: 10px;">✅ ไม่มีแจ้งเตือน</div>';
        endif;
        ?>
    </div>

    <!-- ปุ่มการดำเนิน -->
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="index.php" class="btn btn-outline">🏠 หน้าหลัก</a>
        <a href="manage_users.php" class="btn btn-outline">👥 จัดการผู้ใช้</a>
        <a href="history.php?view=admin" class="btn btn-outline">📋 ประวัติการยืม</a>
        <a href="add_item.php" class="btn btn-primary">➕ เพิ่มอุปกรณ์</a>
        <a href="manage_items.php" class="btn btn-primary">🛠️ จัดการกล่อง</a>
    </div>
</div>

<script>
const borrowData = <?php echo json_encode($borrow_data); ?>;
const dates = borrowData.map(d => d.date);
const counts = borrowData.map(d => parseInt(d.count));

const ctx = document.getElementById('borrowChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: dates,
        datasets: [{
            label: 'จำนวนการยืม',
            data: counts,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.05)',
            borderWidth: 2,
            pointBackgroundColor: '#2563eb',
            pointRadius: 4,
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                labels: { font: { family: "'Sarabun', sans-serif" } }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#f1f5f9' }
            },
            x: {
                grid: { display: false }
            }
        }
    }
});
</script>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>