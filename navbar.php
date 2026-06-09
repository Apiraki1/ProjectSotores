<?php
// Detect current page
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar">
    <a href="index.php" class="nav-brand">
        🏢 OFFICE<span>SYSTEM</span>
    </a>
    
    <div class="nav-menu">
        <div class="nav-indicator"></div>
        
        <a href="index.php" class="nav-link <?php echo ($current_page === 'index.php') ? 'active' : ''; ?>">หน้าหลัก</a>
        <a href="history.php?view=my" class="nav-link <?php echo ($current_page === 'history.php' && ($_GET['view'] ?? '') === 'my') ? 'active' : ''; ?>">ประวัติการยืม</a>
        
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="admin_dashboard.php" class="nav-link <?php echo ($current_page === 'admin_dashboard.php') ? 'active' : ''; ?>">Dashboard</a>
            <a href="add_item.php" class="nav-link <?php echo ($current_page === 'add_item.php') ? 'active' : ''; ?>">เพิ่มอุปกรณ์</a>
            <a href="history.php?view=admin" class="nav-link <?php echo ($current_page === 'history.php' && ($_GET['view'] ?? '') === 'admin') ? 'active' : ''; ?>">ประวัติทั้งหมด</a>
            <a href="manage_items.php" class="nav-link <?php echo ($current_page === 'manage_items.php') ? 'active' : ''; ?>">จัดการระบบ</a>
            <a href="manage_users.php" class="nav-link <?php echo ($current_page === 'manage_users.php') ? 'active' : ''; ?>">จัดการผู้ใช้</a>
        <?php endif; ?>
    </div>

    <div class="nav-controls">
        <!-- Theme Switcher -->
        <div class="theme-switcher">
            <button data-theme="light" data-theme-btn class="theme-btn" title="Light" onclick="changeTheme('light')">☀️</button>
            <button data-theme="dark" data-theme-btn class="theme-btn" title="Space" onclick="changeTheme('dark')">🌌</button>
        </div>

        <div class="nav-user">
            <div style="text-align: right; margin-right: 15px;">
                <div style="font-size: 0.85rem; font-weight: 700; color: var(--primary);">
                    <?php echo htmlspecialchars($_SESSION['fullname']); ?>
                </div>
                <div style="font-size: 0.65rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
                    <?php echo ($_SESSION['role'] === 'admin') ? 'Administrator' : 'Staff Member'; ?>
                </div>
            </div>
            <a href="logout.php" class="btn-logout">
                <span>🚪</span> ออกจากระบบ
            </a>
        </div>
    </div>
</nav>

<style>
    .theme-switcher {
        display: flex;
        gap: 8px;
        padding: 8px;
        background: rgba(0, 0, 0, 0.05);
        border-radius: 8px;
    }

    .theme-btn {
        width: 36px;
        height: 36px;
        border: 2px solid transparent;
        background: transparent;
        border-radius: 6px;
        font-size: 18px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .theme-btn:hover {
        background: rgba(0, 0, 0, 0.1);
    }

    .theme-btn.active {
        border-color: var(--primary);
        background: var(--primary-light);
        transform: scale(1.1);
    }

    .nav-controls {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .nav-user {
        display: flex;
        align-items: center;
    }
</style>

<script src="theme_switcher.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('.nav-link');
    const navMenu = document.querySelector('.nav-menu');
    const indicator = document.querySelector('.nav-indicator');
    
    function updateActiveIndicator() {
        const activeLink = document.querySelector('.nav-link.active');
        if (activeLink && indicator) {
            const rect = activeLink.getBoundingClientRect();
            const menuRect = navMenu.getBoundingClientRect();
            indicator.style.width = rect.width + 'px';
            indicator.style.left = (rect.left - menuRect.left) + 'px';
            indicator.style.opacity = '1';
        }
    }
    
    setTimeout(updateActiveIndicator, 100);
    window.addEventListener('resize', updateActiveIndicator);
});
</script>