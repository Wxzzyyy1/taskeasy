<?php
session_start();
include('config.php');

// ตรวจสอบว่าผู้ใช้เข้าสู่ระบบหรือไม่
if (!isset($_SESSION['username'])) {
    echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบ"]);
    exit();
}

$username = $_SESSION['username'];
$theme = $_POST['theme'] ?? 'light';
$theme = ($theme === 'dark') ? 'dark' : 'light';

// ตรวจสอบว่าผู้ใช้มีข้อมูลใน user_settings หรือไม่
$query = "SELECT us.user_id FROM user_settings us 
          JOIN users u ON u.id = us.user_id 
          WHERE u.username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    // ถ้ามีข้อมูลอยู่แล้วให้ทำการอัปเดต
    $updateQuery = "UPDATE user_settings us 
                    JOIN users u ON u.id = us.user_id 
                    SET us.theme = ? 
                    WHERE u.username = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ss", $theme, $username);
} else {
    // ถ้ายังไม่มีข้อมูล ให้เพิ่มข้อมูลใหม่
    $insertQuery = "INSERT INTO user_settings (user_id, theme) 
                    SELECT id, ? FROM users WHERE username = ?";
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param("ss", $theme, $username);
}

// ทำการ execute query
if ($stmt->execute()) {
    $_SESSION['theme'] = $theme; // อัปเดต session ให้ตรงกับฐานข้อมูล
    echo json_encode(["success" => true, "theme" => $theme, "message" => "เปลี่ยนเป็นโหมด " . ($theme === 'light' ? 'สว่าง' : 'มืด') . " สำเร็จ"]);
} else {
    echo json_encode(["success" => false, "message" => "ไม่สามารถอัปเดตธีมได้", "error" => $conn->error]);
}
exit();
