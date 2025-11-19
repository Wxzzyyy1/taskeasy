<?php

$base_url = 'http://localhost/taskeasy/';

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'taskeasy';

// สร้างการเชื่อมต่อ
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("การเชื่อมต่อไม่สำเร็จ: " . $conn->connect_error);
}
?>
