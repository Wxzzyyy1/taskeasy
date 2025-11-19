<?php
session_start();
include('config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับค่าจากฟอร์ม
    $user_id = $_POST['id'];
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    // ตรวจสอบว่าผู้ใช้เข้าสู่ระบบจริงหรือไม่
    if (!isset($_SESSION['username'])) {
        echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
        exit();
    }

    // ตรวจสอบว่า user_id ตรงกับ session หรือไม่ (เพื่อความปลอดภัย)
    $username = $_SESSION['username'];
    $query = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();

    if (!$userData || $userData['id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์แก้ไขข้อมูลนี้']);
        exit();
    }

    // อัปเดตข้อมูลในฐานข้อมูล
    $update_query = "UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sssi", $fullname, $email, $phone, $user_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'คำขอไม่ถูกต้อง']);
}
?>
