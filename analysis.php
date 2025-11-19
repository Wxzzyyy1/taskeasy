<?php
session_start();
include('config.php');

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// 🔹 ดึงข้อมูล user_id จาก users
$username = $_SESSION['username'];
$query = "SELECT id FROM users WHERE username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();

if (!$userData) {
    die("❌ ไม่พบข้อมูลผู้ใช้");
}

$user_id = $userData['id']; // ✅ ได้ user_id ที่ถูกต้อง

// 🔹 ดึงข้อมูลสถิติงานจาก tasks
$taskQuery = "SELECT 
    COUNT(*) AS total_tasks,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_tasks
FROM tasks WHERE user_id = ?";
$taskStmt = $conn->prepare($taskQuery);
$taskStmt->bind_param("i", $user_id);
$taskStmt->execute();
$taskStats = $taskStmt->get_result()->fetch_assoc();

// 🔹 กำหนดค่าเริ่มต้นหากไม่มีข้อมูล
if (!$taskStats) {
    $taskStats = [
        'total_tasks' => 0,
        'completed_tasks' => 0,
        'pending_tasks' => 0
    ];
}
?>


<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>วิเคราะห์งาน - TaskEasy</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="styles.css">
</head>

<body class="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light'; ?>">
    <nav class="navbar">
        <a href="index.php" class="logo">TaskEasy</a>
        <div class="nav-items">
            <a href="notifications.php" class="nav-link">
                <span class="material-icons">notifications</span>
            </a>
            <a href="profile.php" class="nav-link">
                <span class="material-icons">account_circle</span>
            </a>
            <a href="analysis.php" class="nav-link">
                <span class="material-icons">bar_chart</span>
            </a>
            <a href="logout.php" class="nav-link logout-link">
                <span class="material-icons">logout</span>
            </a>
        </div>
    </nav>


    <div class="container">
        <h2>การวิเคราะห์งาน</h2>

        <div class="task-summary">
            <div class="task-card">
                <h3><?php echo $taskStats['completed_tasks']; ?></h3>
                <p>งานเสร็จสมบูรณ์</p>
            </div>
            <div class="task-card">
                <h3><?php echo $taskStats['pending_tasks']; ?></h3>
                <p>งานค้างอยู่</p>
            </div>
            <div class="task-card">
                <h3><?php echo $taskStats['total_tasks']; ?></h3>
                <p>งานทั้งหมด</p>
            </div>
        </div>

        <!-- กราฟแสดงสถานะงาน -->
        <canvas id="taskChart"></canvas>

        <!-- ปุ่มดาวน์โหลด และ พิมพ์ -->
        <div class="action-buttons">
            <button onclick="downloadReport()">📥 ดาวน์โหลดรายงาน</button>
            <button onclick="printReport()">🖨 พิมพ์รายงาน</button>
        </div>
    </div>

    <script>
        // สร้างกราฟด้วย Chart.js
        const ctx = document.getElementById('taskChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['งานเสร็จสมบูรณ์', 'งานค้างอยู่'],
                datasets: [{
                    label: 'สถานะงาน',
                    data: [<?php echo $taskStats['completed_tasks']; ?>, <?php echo $taskStats['pending_tasks']; ?>],
                    backgroundColor: ['#10b981', '#f59e0b'],
                    borderColor: ['#10b981', '#f59e0b'],
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // ฟังก์ชันดาวน์โหลดรายงาน CSV
        function downloadReport() {
            const csvData = `สถานะ,จำนวนงาน\nงานเสร็จสมบูรณ์,<?php echo $taskStats['completed_tasks']; ?>\nงานค้างอยู่,<?php echo $taskStats['pending_tasks']; ?>`;
            const blob = new Blob([csvData], {
                type: 'text/csv'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'task_report.csv';
            link.click();
        }

        // ฟังก์ชันพิมพ์รายงาน
        function printReport() {
            window.print();
        }
    </script>

    <style>
        .container {
            max-width: 800px;
            margin: auto;
            text-align: center;
        }

        .task-summary {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .task-card {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .task-card h3 {
            font-size: 32px;
            color: #6366F1;
        }

        .action-buttons {
            margin-top: 20px;
        }

        .action-buttons button {
            background: #6366F1;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .action-buttons button:hover {
            background: #4F46E5;
        }
    </style>

</body>

</html>