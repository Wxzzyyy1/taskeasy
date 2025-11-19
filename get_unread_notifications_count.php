<?php
session_start();
include('config.php');
include('create_notification.php');

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['username'])) {
    echo json_encode(['count' => 0]);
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
    echo json_encode(['count' => 0]);
    exit();
}

// นับการแจ้งเตือนที่ยังไม่ได้อ่าน
$unreadCount = countUnreadNotifications($user['id']);

echo json_encode(['count' => $unreadCount]);
exit();