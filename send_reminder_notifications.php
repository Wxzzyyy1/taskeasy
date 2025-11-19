<?php
include 'config.php'; // เชื่อมต่อฐานข้อมูล

// ดึงรายการงานที่ครบกำหนดใน 1 วัน
$sql = "SELECT id, user_id, title, deadline FROM tasks 
        WHERE deadline >= NOW() AND deadline <= DATE_ADD(NOW(), INTERVAL 1 DAY) 
        AND status != 'completed'";

$result = $conn->query($sql);

while ($task = $result->fetch_assoc()) {
    $taskId = $task['id'];
    $userId = $task['user_id'];
    $title = $task['title'];

    // ตรวจสอบว่าแจ้งเตือนนี้ถูกสร้างไปแล้วหรือยัง
    $checkSql = "SELECT id FROM notifications WHERE task_id = ? AND type = 'task_reminder'";
    $stmt = $conn->prepare($checkSql);
    $stmt->bind_param("i", $taskId);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) { // ถ้ายังไม่มีแจ้งเตือนนี้ ให้สร้างใหม่
        $message = "งาน \"$title\" จะครบกำหนดในวันพรุ่งนี้!";
        $insertSql = "INSERT INTO notifications (user_id, task_id, title, message, type, is_read, created_at) 
                      VALUES (?, ?, ?, ?, 'task_reminder', 0, NOW())";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("iiss", $userId, $taskId, $title, $message);
        $insertStmt->execute();
    }
}

echo "Reminder notifications created successfully!";
?>
