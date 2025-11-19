<?php
session_start();
include('config.php');  // เชื่อมต่อฐานข้อมูล

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];  // รับค่า email
    $password = $_POST['password'];
    $fullname = $_POST['fullname'];
    $phone = $_POST['phone'];

    // เข้ารหัสรหัสผ่าน
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // ตรวจสอบว่ามี username หรือ email ซ้ำในฐานข้อมูลหรือไม่
    $check_user_query = "SELECT * FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($check_user_query);
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "❌ ชื่อผู้ใช้หรืออีเมลนี้มีผู้ใช้งานแล้ว!";
    } else {
        // เพิ่มข้อมูลผู้ใช้ใหม่
        $insert_query = "INSERT INTO users (username, email, password, fullname, phone) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("sssss", $username, $email, $hashed_password, $fullname, $phone);

        if ($stmt->execute()) {
            echo "<script>alert('✅ สมัครสมาชิกสำเร็จ!'); window.location.href='login.php';</script>";
            exit();
        } else {
            $error = "⚠ เกิดข้อผิดพลาดในการสมัครสมาชิก!";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .register-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 350px;
        }
        h2 {
            text-align: center;
            color: #333;
        }
        label {
            font-size: 14px;
            color: #555;
        }
        input[type="text"], input[type="email"], input[type="password"], input[type="tel"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        input[type="submit"] {
            width: 100%;
            padding: 10px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        input[type="submit"]:hover {
            background-color: #45a049;
        }
        .error {
            color: red;
            font-size: 14px;
            text-align: center;
        }
        .login-link {
            text-align: center;
            font-size: 14px;
        }
        .login-link a {
            text-decoration: none;
            color: #4CAF50;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>สมัครสมาชิก</h2>
        <form method="POST" action="">
            <label for="username">ชื่อผู้ใช้:</label>
            <input type="text" id="username" name="username" required>

            <label for="email">อีเมล:</label>
            <input type="email" id="email" name="email" required>

            <label for="password">รหัสผ่าน:</label>
            <input type="password" id="password" name="password" required>

            <label for="fullname">ชื่อ-สกุล:</label>
            <input type="text" id="fullname" name="fullname" required>

            <label for="phone">หมายเลขโทรศัพท์:</label>
            <input type="tel" id="phone" name="phone" required>

            <input type="submit" value="สมัครสมาชิก">
        </form>
        
        <?php
        if (isset($error)) {
            echo "<p class='error'>$error</p>";
        }
        ?>

        <p class="login-link">มีบัญชีแล้ว? <a href="index.php">เข้าสู่ระบบ</a></p>
    </div>
</body>
</html>
