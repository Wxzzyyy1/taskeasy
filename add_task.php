<?php
session_start();
include('config.php');
include_once 'create_notification.php';


// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

// ตรวจสอบว่าเป็น POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    // ดึง user_id จากเซสชัน
    $username = $_SESSION['username'];
    $query = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception('ไม่พบข้อมูลผู้ใช้');
    }

    // รับข้อมูลจากฟอร์ม
    $title = $_POST['title'];
    $description = $_POST['description'] ?? '';
    $start_date = $_POST['start_date'];
    $deadline = $_POST['deadline'];
    $category = $_POST['category'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';

    // ตรวจสอบข้อมูลที่จำเป็น
    if (empty($title) || empty($start_date) || empty($deadline)) {
        throw new Exception('กรุณากรอกข้อมูลให้ครบถ้วน');
    }

    // ตรวจสอบวันที่
    $start_timestamp = strtotime($start_date);
    $deadline_timestamp = strtotime($deadline);
    
    if ($deadline_timestamp < $start_timestamp) {
        throw new Exception('วันที่กำหนดส่งต้องมาหลังวันที่เริ่มต้น');
    }

    // เพิ่มข้อมูลลงในฐานข้อมูล
    $insertQuery = "INSERT INTO tasks (user_id, title, description, start_date, deadline, category, priority, status) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
    
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bind_param("issssss", 
        $user['id'],
        $title,
        $description,
        $start_date,
        $deadline,
        $category,
        $priority
    );

    if ($insertStmt->execute()) {
        // สร้างการแจ้งเตือน
        createNotification(
            $user['id'], 
            $conn->insert_id, 
            'งานใหม่ถูกสร้าง', 
            'งาน "' . $title . '" ถูกเพิ่มเรียบร้อยแล้ว', 
            'system'
        );
        
        echo json_encode(['success' => true, 'message' => 'เพิ่มงานสำเร็จ']);
    } else {
        throw new Exception('ไม่สามารถเพิ่มงานได้');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>