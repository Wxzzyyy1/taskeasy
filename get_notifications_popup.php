<?php
session_start();
include('config.php');
include('create_notification.php');

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['username'])) {
    echo json_encode(['notifications' => [], 'success' => false]);
    exit();
}

// ดึงข้อมูลผู้ใช้
$username = $_SESSION['username'];
$query = "SELECT id FROM users WHERE username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo json_encode(['notifications' => [], 'success' => false]);
    exit();
}

// ดึงการแจ้งเตือนล่าสุด 10 รายการ
$notifications = getLatestNotifications($user['id'], 10);

// บันทึก log เพื่อตรวจสอบ
error_log("Notifications: " . json_encode($notifications));

echo json_encode([
    'success' => true,
    'notifications' => $notifications
]);
exit();