<?php
/**
 * ตรวจสอบและสร้าง folder สำหรับเก็บรูป
 * โดยตรวจสอบ permissions
 */

function setupImageFolders() {
    $folders = [
        'img',
        'img/tools'
    ];
    
    $results = [];
    
    foreach ($folders as $folder) {
        if (!is_dir($folder)) {
            // ไม่มี folder - สร้างใหม่
            if (mkdir($folder, 0755, true)) {
                $results[$folder] = [
                    'status' => 'created',
                    'message' => "✅ สร้าง folder '$folder' สำเร็จ"
                ];
            } else {
                $results[$folder] = [
                    'status' => 'error',
                    'message' => "❌ ไม่สามารถสร้าง folder '$folder'"
                ];
            }
        } else {
            // มี folder แล้ว
            $results[$folder] = [
                'status' => 'exists',
                'message' => "✓ Folder '$folder' มีอยู่แล้ว"
            ];
        }
    }
    
    return $results;
}

// ถ้าถูกเรียกจาก CLI หรือเป็น direct access
if (php_sapi_name() === 'cli' || basename($_SERVER['PHP_SELF'] ?? '') === 'setup_image_folders.php') {
    $results = setupImageFolders();
    
    if (php_sapi_name() === 'cli') {
        // CLI output
        echo "=== Image Folder Setup ===\n";
        foreach ($results as $folder => $result) {
            echo $result['message'] . "\n";
        }
    } else {
        // Web output
        ?>
        <!DOCTYPE html>
        <html lang="th">
        <head>
            <meta charset="UTF-8">
            <title>Setup Image Folders</title>
            <style>
                body {
                    font-family: 'Sarabun', Arial, sans-serif;
                    max-width: 600px;
                    margin: 50px auto;
                    padding: 20px;
                    background: #fafafa;
                }
                .setup-container {
                    background: white;
                    border-radius: 10px;
                    padding: 30px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                }
                .setup-container h1 {
                    color: #dc2626;
                    text-align: center;
                }
                .result-item {
                    padding: 12px;
                    margin: 10px 0;
                    border-radius: 6px;
                    border-left: 4px solid #e5e7eb;
                }
                .result-item.created {
                    background: #dcfce7;
                    border-left-color: #16a34a;
                    color: #166534;
                }
                .result-item.exists {
                    background: #dbeafe;
                    border-left-color: #0284c7;
                    color: #0c4a6e;
                }
                .result-item.error {
                    background: #fee2e2;
                    border-left-color: #dc2626;
                    color: #991b1b;
                }
                .btn {
                    display: inline-block;
                    margin-top: 20px;
                    padding: 10px 20px;
                    background: #dc2626;
                    color: white;
                    text-decoration: none;
                    border-radius: 6px;
                    text-align: center;
                }
                .btn:hover {
                    background: #b91c1c;
                }
            </style>
        </head>
        <body>
            <div class="setup-container">
                <h1>🖼️ Setup Image Folders</h1>
                
                <?php foreach ($results as $folder => $result): ?>
                    <div class="result-item <?php echo $result['status']; ?>">
                        <?php echo $result['message']; ?>
                    </div>
                <?php endforeach; ?>
                
                <div style="text-align: center;">
                    <a href="index.php" class="btn">← กลับหน้าหลัก</a>
                </div>
            </div>
        <!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js"></script>
<!-- impeccable-live-end -->
</body>
        </html>
        <?php
    }
}
?>
