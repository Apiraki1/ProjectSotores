<?php
/**
 * ค้นหาและส่งคืน path ของรูปภาพ
 * ตรวจสอบทุก extension (jpg, jpeg, png และตัวพิมพ์ใหญ่)
 * 
 * @param string $item_id - ID ของอุปกรณ์
 * @param string $fallback - รูปภาพทดแทน (ค่าเริ่มต้น: img/no-image.jpeg)
 * @return string - path ของรูปภาพ
 */
function getImagePath($item_id, $fallback = 'img/no-image.jpeg') {
    if (empty($item_id)) {
        return $fallback;
    }

    // ลิสต์ extension ที่ต้องตรวจสอบ
    $extensions = ['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG', 'gif', 'GIF'];
    
    foreach ($extensions as $ext) {
        $image_path = "img/tools/" . $item_id . "." . $ext;
        
        // ตรวจสอบไฟล์
        if (file_exists(__DIR__ . "/" . $image_path)) {
            return $image_path;
        }
    }
    
    // ถ้าไม่พบรูปใด ให้ใช้ fallback
    return $fallback;
}

/**
 * สร้าง HTML สำหรับแสดงรูปภาพพร้อม fallback
 * 
 * @param string $item_id - ID ของอุปกรณ์
 * @param string $alt_text - alt text สำหรับรูป
 * @param string $class - CSS class (ค่าเริ่มต้น: item-img)
 * @return string - HTML tag <img>
 */
function imageTag($item_id, $alt_text = 'Equipment Photo', $class = 'item-img') {
    $image_path = getImagePath($item_id);
    $fallback_path = 'img/no-image.jpeg';
    
    return sprintf(
        '<img src="%s" alt="%s" class="%s" onerror="this.src=\'%s\'">',
        htmlspecialchars($image_path),
        htmlspecialchars($alt_text),
        htmlspecialchars($class),
        htmlspecialchars($fallback_path)
    );
}
?>
