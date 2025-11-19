<?php
session_start(); // เริ่มต้น session
include('config.php');  // เชื่อมต่อกับไฟล์ config.php ที่เชื่อมต่อกับฐานข้อมูล

// ตรวจสอบว่าผู้ใช้ได้เข้าสู่ระบบแล้วหรือยัง
if (isset($_SESSION['username'])) {
    header("Location: index.php"); // ถ้าเข้าสู่ระบบแล้ว redirect ไปยังหน้า welcome
    exit();
}

// ถ้าผู้ใช้กด Submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // ตรวจสอบข้อมูลจากฐานข้อมูล
    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // ถ้ามีข้อมูลผู้ใช้
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // ตรวจสอบรหัสผ่านที่เก็บไว้ในฐานข้อมูล
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $username;  // เก็บข้อมูลใน session
            $_SESSION['user_id'] = $row['id']; // ✅ เพิ่มการเก็บ user_id ลงใน session
            header("Location: index.php");  // ไปที่หน้า welcome
            exit();
        } else {
            $error = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "ชื่อผู้ใช้ไม่ถูกต้อง";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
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
        .login-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 300px;
        }
        h2 {
            text-align: center;
            color: #333;
        }
        label {
            font-size: 14px;
            color: #555;
        }
        input[type="text"], input[type="password"] {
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
        .signup-link {
            text-align: center;
            font-size: 14px;
        }
        .signup-link a {
            text-decoration: none;
            color: #4CAF50;
        }
        .signup-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>เข้าสู่ระบบ</h2>
        <form method="POST" action="">
            <label for="username">ชื่อผู้ใช้:</label>
            <input type="text" id="username" name="username" required><br>

            <label for="password">รหัสผ่าน:</label>
            <input type="password" id="password" name="password" required><br>

            <input type="submit" value="เข้าสู่ระบบ">
        </form>
        
        <?php
        // แสดงข้อผิดพลาดถ้ามี
        if (isset($error)) {
            echo "<p class='error'>$error</p>";
        }
        ?>

        <p class="signup-link">ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a></p>
    </div>
</body>
</html>
