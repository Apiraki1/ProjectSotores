<?php
/**
 * Debug tool สำหรับตรวจสอบสถานะของรูปภาพ
 */

// ตรวจสอบ folder
$folders_ok = true;
$folders_status = [];

if (is_dir('img')) {
    $folders_status['img'] = '✅ มี';
} else {
    $folders_status['img'] = '❌ ไม่มี';
    $folders_ok = false;
}

if (is_dir('img/tools')) {
    $folders_status['img/tools'] = '✅ มี';
} else {
    $folders_status['img/tools'] = '❌ ไม่มี';
    $folders_ok = false;
}

// ดูไฟล์รูปทั้งหมดใน img/tools
$images = [];
if (is_dir('img/tools')) {
    $files = scandir('img/tools');
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && is_file('img/tools/' . $file)) {
            $images[] = [
                'name' => $file,
                'size' => filesize('img/tools/' . $file),
                'type' => mime_content_type('img/tools/' . $file)
            ];
        }
    }
}

// ดูรูป no-image
$no_image_ok = file_exists('img/no-image.jpeg');

// ดูข้อมูลจากฐานข้อมูล
include('connect.php');
$result = mysqli_query($conn, "SELECT ID, item_name FROM office_tools_combined_db LIMIT 10");
$db_items = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $id = $row['ID'];
        // ตรวจสอบว่ามีรูปไหม
        $has_image = false;
        $image_ext = '';
        
        foreach (['jpg', 'jpeg', 'png', 'gif'] as $ext) {
            if (file_exists('img/tools/' . $id . '.' . $ext)) {
                $has_image = true;
                $image_ext = $ext;
                break;
            }
        }
        
        $db_items[] = [
            'id' => $id,
            'name' => $row['item_name'],
            'has_image' => $has_image,
            'extension' => $image_ext
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Images</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Sarabun', Arial, sans-serif;
            background: #fafafa;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            color: #dc2626;
            margin-bottom: 20px;
            font-size: 28px;
        }
        .section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #e5e7eb;
        }
        .section h2 {
            color: #1f2937;
            font-size: 18px;
            margin-bottom: 15px;
            border-bottom: 2px solid #fee2e2;
            padding-bottom: 10px;
        }
        .status-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .status-item:last-child {
            border-bottom: none;
        }
        .status-item strong {
            color: #1f2937;
        }
        .status-ok { color: #16a34a; }
        .status-error { color: #dc2626; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background: #f9fafb;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #6b7280;
            border-bottom: 2px solid #e5e7eb;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #f3f4f6;
        }
        tr:hover td {
            background: #fef2f2;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-ok {
            background: #dcfce7;
            color: #166534;
        }
        .badge-error {
            background: #fee2e2;
            color: #991b1b;
        }
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Image System</h1>
        
        <!-- Folder Status -->
        <div class="section">
            <h2>📂 Folder Status</h2>
            <?php foreach ($folders_status as $folder => $status): ?>
                <div class="status-item">
                    <strong><?php echo htmlspecialchars($folder); ?></strong>
                    <span class="<?php echo strpos($status, '✅') !== false ? 'status-ok' : 'status-error'; ?>">
                        <?php echo $status; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- No Image File -->
        <div class="section">
            <h2>📌 Fallback Image</h2>
            <div class="status-item">
                <strong>img/no-image.jpeg</strong>
                <span class="<?php echo $no_image_ok ? 'status-ok' : 'status-error'; ?>">
                    <?php echo $no_image_ok ? '✅ มี' : '❌ ไม่มี'; ?>
                </span>
            </div>
            <?php if (!$no_image_ok): ?>
                <div class="alert alert-error" style="margin-top: 10px;">
                    ⚠️ ต้องมีไฟล์ img/no-image.jpeg สำหรับการแสดงรูปทดแทน
                </div>
            <?php endif; ?>
        </div>

        <!-- Images in Folder -->
        <div class="section">
            <h2>🖼️ Images in img/tools (<?php echo count($images); ?> files)</h2>
            <?php if (!empty($images)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Size</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($images as $img): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($img['name']); ?></code></td>
                                <td><?php echo round($img['size'] / 1024, 2); ?> KB</td>
                                <td><?php echo htmlspecialchars($img['type']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-error">
                    ⚠️ ยังไม่มีรูปภาพในโฟลเดอร์ img/tools
                </div>
            <?php endif; ?>
        </div>

        <!-- Database Items -->
        <div class="section">
            <h2>💾 Database Items (10 Latest)</h2>
            <?php if (!empty($db_items)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item Name</th>
                            <th>Has Image?</th>
                            <th>Extension</th>
                            <th>Expected Path</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($db_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['id']); ?></td>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td>
                                    <span class="badge <?php echo $item['has_image'] ? 'badge-ok' : 'badge-error'; ?>">
                                        <?php echo $item['has_image'] ? '✓ Yes' : '✗ No'; ?>
                                    </span>
                                </td>
                                <td><?php echo $item['extension'] ?: '-'; ?></td>
                                <td><code>img/tools/<?php echo htmlspecialchars($item['id']); ?>.<?php echo htmlspecialchars($item['extension']); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-error">
                    ⚠️ ไม่พบข้อมูลในฐานข้อมูล
                </div>
            <?php endif; ?>
        </div>

        <!-- Summary -->
        <div class="section">
            <h2>📊 Summary</h2>
            <div class="alert <?php echo ($folders_ok && $no_image_ok) ? 'alert-success' : 'alert-error'; ?>">
                <?php
                $messages = [];
                if (!$folders_ok) {
                    $messages[] = '❌ Folder structure ไม่สมบูรณ์';
                } else {
                    $messages[] = '✅ Folder structure OK';
                }
                
                if (!$no_image_ok) {
                    $messages[] = '❌ ไม่มี no-image.jpeg';
                } else {
                    $messages[] = '✅ no-image.jpeg OK';
                }
                
                $messages[] = count($images) . ' รูปภาพอยู่ใน img/tools';
                
                echo implode('<br>', $messages);
                ?>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="setup_image_folders.php" class="btn" style="display: inline-block; padding: 10px 20px; background: #dc2626; color: white; text-decoration: none; border-radius: 6px; margin-right: 10px;">🔧 Setup Folders</a>
            <a href="index.php" style="display: inline-block; padding: 10px 20px; background: #6b7280; color: white; text-decoration: none; border-radius: 6px;">← Back to Home</a>
        </div>
    </div>
<!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
</html>
