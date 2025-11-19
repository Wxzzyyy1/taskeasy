<?php
include 'config.php';
session_start();

// ตรวจสอบว่ามี user_id ใน session หรือไม่
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized - User not logged in"]);
    exit();
}

$user_id = $_SESSION['user_id'];

// ค้นหางานที่ใกล้ถึงกำหนดใน 1 วัน
$sql = "SELECT id, title, deadline FROM tasks 
        WHERE user_id = ? 
        AND deadline >= NOW() 
        AND deadline <= DATE_ADD(NOW(), INTERVAL 1 DAY)
        AND status != 'completed'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($task = $result->fetch_assoc()) {
    $taskId = $task['id'];
    $title = $task['title'];

    // ตรวจสอบว่าแจ้งเตือนนี้ถูกสร้างไปแล้วหรือยัง
    $checkSql = "SELECT id FROM notifications WHERE task_id = ? AND type = 'task_reminder'";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $taskId);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows == 0) { // ถ้ายังไม่มีแจ้งเตือน ให้สร้างใหม่
        $message = "งาน \"$title\" จะครบกำหนดในวันพรุ่งนี้!";
        $insertSql = "INSERT INTO notifications (user_id, task_id, title, message, type, is_read, created_at) 
                      VALUES (?, ?, ?, ?, 'task_reminder', 0, NOW())";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("iiss", $user_id, $taskId, $title, $message);
        $insertStmt->execute();
        $notifications[] = ["title" => $title, "message" => $message];
    }
}

// ส่งผลลัพธ์กลับไปให้ JavaScript
echo json_encode(["success" => true, "notifications" => $notifications]);
?>
