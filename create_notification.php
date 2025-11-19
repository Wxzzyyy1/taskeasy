<?php
// ฟังก์ชันสร้างการแจ้งเตือนใหม่
function createNotification($userId, $taskId = null, $title = '', $message = '', $type = 'system') {
    global $conn;
    
    // ตรวจสอบข้อมูลนำเข้า
    if (empty($userId)) {
        return false;
    }
    
    $query = "INSERT INTO notifications (user_id, task_id, title, message, type) 
              VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($query);
    
    // ตรวจสอบการเตรียม statement
    if (!$stmt) {
        error_log("เตรียม statement ล้มเหลว: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("iisss", 
        $userId, 
        $taskId, 
        $title, 
        $message, 
        $type
    );
    
    $result = $stmt->execute();
    
    if (!$result) {
        error_log("การดำเนินการล้มเหลว: " . $stmt->error);
    }
    
    return $result;
}

// ฟังก์ชันนับการแจ้งเตือนที่ยังไม่ได้อ่าน
function countUnreadNotifications($userId) {
    global $conn;
    
    $query = "SELECT COUNT(*) as unread_count 
              FROM notifications 
              WHERE user_id = ? AND is_read = FALSE";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        error_log("เตรียม statement ล้มเหลว: " . $conn->error);
        return 0;
    }
    
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['unread_count'] ?? 0;
}

// ฟังก์ชันดึงการแจ้งเตือนล่าสุด
function getLatestNotifications($userId, $limit = 10) {
    global $conn;
    
    $query = "SELECT * FROM notifications 
              WHERE user_id = ? 
              ORDER BY created_at DESC 
              LIMIT ?";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        error_log("เตรียม statement ล้มเหลว: " . $conn->error);
        return [];
    }
    
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// ฟังก์ชันทำเครื่องหมายการแจ้งเตือนทั้งหมดว่าอ่านแล้ว
function markAllNotificationsAsRead($userId) {
    global $conn;
    
    $query = "UPDATE notifications SET is_read = TRUE WHERE user_id = ?";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        error_log("เตรียม statement ล้มเหลว: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("i", $userId);
    return $stmt->execute();
}

// ฟังก์ชันลบการแจ้งเตือนเก่า
function cleanupOldNotifications($userId, $daysToKeep = 30) {
    global $conn;
    
    $query = "DELETE FROM notifications 
              WHERE user_id = ? AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        error_log("เตรียม statement ล้มเหลว: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("ii", $userId, $daysToKeep);
    return $stmt->execute();
}