<?php
session_start();
session_unset(); // ลบตัวแปรทั้งหมดใน session
session_destroy(); // ทำลาย session ทั้งหมด

// Redirect ไปหน้า login
header("Location: login.php");
exit();
?>
    