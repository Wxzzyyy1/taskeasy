<?php
include('config.php');

// ค้นหางานที่ใกล้ถึงกำหนดส่งใน 1 วัน
$query = "SELECT u.email, t.title, t.deadline FROM tasks t 
          JOIN users u ON t.user_id = u.id
          WHERE t.status = 'pending' AND t.deadline BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $email = $row['email'];
    $title = $row['title'];
    $deadline = $row['deadline'];

    // ส่งอีเมลแจ้งเตือน
    $subject = "⏳ แจ้งเตือน! ใกล้ถึงกำหนดส่งงานแล้ว";
    $message = "สวัสดี,\n\nงาน \"$title\" มีกำหนดส่งในวันที่ $deadline \nโปรดดำเนินการให้เสร็จสิ้น\n\nTaskEasy";
    $headers = "From: noreply@taskeasy.com";

    mail($email, $subject, $message, $headers);
}
?>
