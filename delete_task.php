<?php
session_start();
include('config.php');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    $taskId = $_POST['id'] ?? null;

    if (!$taskId) {
        throw new Exception('ID งานไม่ถูกต้อง');
    }

    // ตรวจสอบว่างานนี้เป็นของผู้ใช้ที่ล็อกอินอยู่
    $username = $_SESSION['username'];
    $query = "SELECT users.id FROM users 
              JOIN tasks ON users.id = tasks.user_id 
              WHERE tasks.id = ? AND users.username = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $taskId, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        throw new Exception('ไม่สามารถลบงานนี้ได้');
    }

    // ลบงานออกจากฐานข้อมูล
    $deleteQuery = "DELETE FROM tasks WHERE id = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bind_param("i", $taskId);

    if ($deleteStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'ลบงานสำเร็จ']);
    } else {
        throw new Exception('ไม่สามารถลบงานได้');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
