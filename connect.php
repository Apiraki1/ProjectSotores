<?php
$conn = mysqli_connect("localhost:3307", "root", "", "office_tools_system");
if (!$conn) { 
    die("Connection failed: " . mysqli_connect_error()); 
}
mysqli_set_charset($conn, "utf8mb4");

// 2. รับค่า ID และเช็คสถานะ (ต้องอยู่หลังการเชื่อมต่อ $conn)
if (isset($_GET['id'])) {
    $box_id = mysqli_real_escape_string($conn, $_GET['id']); 
    
    $check_box = mysqli_query($conn, "SELECT box_status FROM office_tools_combined_db WHERE id = '$box_id'");
    
    if ($check_box && mysqli_num_rows($check_box) > 0) {
        $box_row = mysqli_fetch_assoc($check_box);
        // เช็คว่าสถานะเป็น borrowed หรือไม่
        $is_borrowed = ($box_row['box_status'] == 'borrowed');
    } else {
        $is_borrowed = false;
    }
} else {
    $is_borrowed = false;
}

// --- ฟังก์ชันแจ้งเตือน LINE (Messaging API แทนที่ Line Notify) ---
function sendLineNotify($message) {
    // นำ Channel Access Token จาก LINE Developers มาใส่ที่นี่
    $accessToken = 'Yd9HtSQoKQ9KopTkrQVZWjYkDJNRVsNuw2zNA53bt/2kgAN0CXagjcEVlaOlpIHBzDNJjAjV0wXsVOMlLYoaatzpba3eSCFJ1vQPg5JwmrEtcZ1dNOPfYiVnpuYLngSNRllt9ikfD/NXKn5cwIt3SgdB04t89/1O/w1cDnyilFU='; 
    
    // นำ User ID (รหัสที่ขึ้นต้นด้วย U...) มาใส่ที่นี่
    $userId = 'U733fcea0d9fa82eaa6d7bf89de18e97a'; 

    $messages = [
        [
            'type' => 'text',
            'text' => $message
        ]
    ];
    $post_data = [
        'to' => $userId,
        'messages' => $messages
    ];

    $ch = curl_init('https://api.line.me/v2/bot/message/push');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    $result = curl_exec($ch);
    if ($result === false) {
        $error = curl_error($ch);
        error_log("Line Notify CURL Error: " . $error);
    } else {
        error_log("Line Notify Response: " . $result);
    }
    curl_close($ch);
    return $result;
}
?>