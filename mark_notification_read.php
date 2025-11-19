<?php
session_start();
include('config.php');
include('create_notification.php');

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

// รับ ID การแจ้งเตือน
$notificationId = $_POST['id'] ?? null;

if (!$notificationId) {
    echo json_encode(['success' => false, 'message' => 'ไม่พบ ID การแจ้งเตือน']);
    exit();
}

// อัปเดตสถานะการแจ้งเตือน
$query = "UPDATE notifications SET is_read = TRUE WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $notificationId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'ไม่สามารถอัปเดตการแจ้งเตือนได้']);
}
exit();