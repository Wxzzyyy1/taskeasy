<?php
session_start();
include('config.php');

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// ดึงข้อมูลผู้ใช้
$username = $_SESSION['username'];
$query = "SELECT * FROM users WHERE username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();

// ดึงจำนวนงานทั้งหมด
$taskQuery = "SELECT 
    COUNT(*) as total_tasks,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
FROM tasks 
WHERE user_id = ?";
$taskStmt = $conn->prepare($taskQuery);
$taskStmt->bind_param("i", $userData['id']);
$taskStmt->execute();
$taskStats = $taskStmt->get_result()->fetch_assoc();

// ดึงงานทั้งหมดของผู้ใช้
$tasksQuery = "SELECT * FROM tasks WHERE user_id = ? ORDER BY priority DESC, deadline ASC, id ASC";

$tasksStmt = $conn->prepare($tasksQuery);
$tasksStmt->bind_param("i", $userData['id']);
$tasksStmt->execute();
$tasks = $tasksStmt->get_result()->fetch_all(MYSQLI_ASSOC);


?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskEasy - ระบบจัดการงานส่วนตัว</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="styles.css">


</head>

<body class="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light'; ?>">
    <!-- Navigation -->
    <nav class="navbar">
        <a href="index.php" class="logo">TaskEasy</a>

        <div class="nav-items">
            <a href="#" class="nav-link" onclick="toggleNotificationPopup(event)">
                <span class="material-icons">notifications</span>
                <span id="notification-badge" class="notification-badge" style="display:none;">0</span>

                <div id="notificationPopup" class="notification-popup">
                    <div class="notification-popup-header">
                        <h3>การแจ้งเตือน</h3>
                        <button onclick="closeNotificationPopup(event)">✖</button>
                    </div>
                    <div id="notificationList"></div>
                </div>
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



    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <button class="add-task-btn" onclick="showAddTaskModal()">
                <span class="material-icons">add</span> เพิ่มงานใหม่
            </button>
            <div class="sort-container">
                <label for="sortPriority">🔄 เรียงลำดับ:</label>
                <select id="sortPriority" class="form-input" onchange="sortTasks()">
                    <option value="highToLow">🔥 สูง ➝ ต่ำ</option>
                    <option value="lowToHigh">🟢 ต่ำ ➝ สูง</option>
                </select>
            </div>
            <h3 class="sidebar-title">🔎 ตัวกรอง</h3>
            <input type="text" id="searchTask" class="search-input" placeholder="ค้นหางาน...">
            <input type="text" id="searchCategory" class="search-input" placeholder="ค้นหาหมวดหมู่...">



            <h3 class="sidebar-title">📊 สรุปงาน</h3>
            <div class="stats-grid">
                <div class="stat-card completed">
                    <div class="stat-value"><?php echo $taskStats['completed_tasks']; ?></div>
                    <div class="stat-label">✅ งานเสร็จแล้ว</div>
                </div>
                <div class="stat-card pending">
                    <div class="stat-value"><?php echo $taskStats['pending_tasks']; ?></div>
                    <div class="stat-label">⏳ งานค้างอยู่</div>
                </div>
            </div>
        </aside>

        <div id="taskModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="taskModalTitle"></h3>
                    <span class="close-modal" onclick="closeModal()">&times;</span>
                </div>
                <div id="taskModalBody"></div>
                <button onclick="closeModal()">❌ ปิด</button>
            </div>
        </div>

        <!-- Main Content -->
        <main class="main-content">
            <h2>งานทั้งหมดของคุณ</h2>
            <div class="content-wrapper">
                <div class="task-container">
                    <div class="task-grid">
                        <?php foreach ($tasks as $task): ?>
                            <div class="task-card" data-priority="<?php echo $task['priority']; ?>">
                                <div class="task-header">
                                    <h3><?php echo htmlspecialchars($task['title']); ?></h3>
                                    <span class="task-priority <?php echo $task['priority']; ?>-priority">
                                        <?php
                                        $priorityText = [
                                            'high' => '🔥 ความสำคัญสูง',
                                            'medium' => '⚡ ความสำคัญปานกลาง',
                                            'low' => '🟢 ความสำคัญต่ำ'
                                        ];
                                        echo $priorityText[$task['priority']];
                                        ?>
                                    </span>
                                </div>
                                <p class="deadline"><span class="material-icons">schedule</span>
                                    <?php echo date('d M Y', strtotime($task['deadline'])); ?>
                                </p>
                                <p class="task-category"><span class="material-icons">work</span>
                                    <?php echo htmlspecialchars($task['category']); ?>
                                </p>
                                <p><strong>สถานะ:</strong>
                                    <span class="status-<?php echo $task['status']; ?>">
                                        <?php echo $task['status'] === 'completed' ? '✅ เสร็จแล้ว' : '⏳ กำลังดำเนินการ'; ?>
                                    </span>
                                </p>
                                <div class="task-actions">
                                    <button class="edit-btn" onclick="editTask(
    <?php echo $task['id']; ?>,
    '<?php echo htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8'); ?>',
    '<?php echo htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8'); ?>',
    '<?php echo $task['deadline']; ?>',
    '<?php echo $task['priority']; ?>'
)">
                                        📝 แก้ไข
                                    </button>


                                    <button class="complete-btn" onclick="markAsCompleted(<?php echo $task['id']; ?>)"
                                        <?php echo $task['status'] === 'completed' ? 'disabled' : ''; ?>>
                                        ✅ เสร็จแล้ว
                                    </button>
                                    <button class="delete-btn" onclick="deleteTask(<?php echo $task['id']; ?>)">
                                        ❌ ลบงาน
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Calendar View -->
                <div class="calendar-container">
                    <div class="calendar-controls">
                        <div class="calendar-month" id="currentMonth">กุมภาพันธ์ 2025</div>
                        <div class="calendar-nav">
                            <button onclick="changeMonth(-1)">
                                <span class="material-icons">chevron_left</span>
                            </button>
                            <button onclick="changeMonth(1)">
                                <span class="material-icons">chevron_right</span>
                            </button>
                        </div>
                    </div>
                    <div class="calendar-grid" id="calendarGrid"></div>
                </div>
            </div>
        </main>

    </div>

    <div id="editTaskModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>แก้ไขงาน</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form id="editTaskForm" method="POST">
                <input type="hidden" name="id" id="editTaskId">
                <div class="form-group">
                    <label>ชื่อเรื่องงาน</label>
                    <input type="text" name="title" id="editTitle" class="form-input" required>
                </div>
                <div class="form-group">
                    <label>รายละเอียดงาน</label>
                    <textarea name="description" id="editDescription" class="form-input"></textarea>
                </div>
                <div class="form-group">
                    <label>กำหนดส่ง</label>
                    <input type="date" name="deadline" id="editDeadline" class="form-input" required>
                </div>
                <div class="form-group">
                    <label>ความสำคัญ</label>
                    <select name="priority" id="editPriority" class="form-input">
                        <option value="low">ความสำคัญต่ำ</option>
                        <option value="medium">ความสำคัญปานกลาง</option>
                        <option value="high">ความสำคัญสูง</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">บันทึกการเปลี่ยนแปลง</button>
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>



    <!-- Add Task Modal -->
    <div id="addTaskModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>เพิ่มงานใหม่</h2>
                <span class="close-modal" onclick="hideAddTaskModal()">&times;</span>
            </div>
            <form id="addTaskForm" method="POST" action="add_task.php">
                <div class="form-group">
                    <label>ชื่อเรื่องงาน <span class="required">*</span></label>
                    <input type="text" name="title" class="form-input" required placeholder="ระบุชื่องาน">
                </div>

                <div class="form-group">
                    <label>รายละเอียดงาน</label>
                    <textarea name="description" class="form-input" rows="3" placeholder="รายละเอียดเพิ่มเติม"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>วันที่เริ่มต้น <span class="required">*</span></label>
                        <input type="date" name="start_date" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label>กำหนดส่ง <span class="required">*</span></label>
                        <input type="date" name="deadline" class="form-input" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>หมวดหมู่</label>
                        <input type="text" name="category" class="form-input" placeholder="เช่น งานบ้าน, งานเรียน">
                    </div>

                    <div class="form-group">
                        <label>ความสำคัญของงาน</label>
                        <select name="priority" class="form-input">
                            <option value="low">ความสำคัญต่ำ</option>
                            <option value="medium" selected>ความสำคัญปานกลาง</option>
                            <option value="high">ความสำคัญสูง</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <span class="material-icons">add</span>
                        เพิ่มงาน
                    </button>
                    <button type="button" class="btn-secondary" onclick="hideAddTaskModal()">
                        <span class="material-icons">close</span>
                        ยกเลิก
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        // เพิ่มตัวแปรนี้ไว้ด้านบนสุดของ script
        let currentDate = new Date();
        const tasks = <?php echo json_encode($tasks); ?>;


        function generateCalendar(date = new Date()) {
            const calendarGrid = document.getElementById('calendarGrid');
            const monthDisplay = document.getElementById('currentMonth');
            calendarGrid.innerHTML = ''; // ล้างปฏิทินเก่า

            // ลบ Header เก่าถ้ามี
            const existingHeader = document.querySelector('.calendar-header');
            if (existingHeader) {
                existingHeader.remove();
            }

            const month = date.getMonth();
            const year = date.getFullYear();

            // ตั้งค่าชื่อเดือน
            const monthNames = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            monthDisplay.textContent = `${monthNames[month]} ${year}`;

            // สร้างหัวของวันในสัปดาห์
            const daysOfWeek = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
            const header = document.createElement('div');
            header.className = 'calendar-header';
            daysOfWeek.forEach(day => {
                const dayDiv = document.createElement('div');
                dayDiv.textContent = day;
                header.appendChild(dayDiv);
            });
            calendarGrid.parentElement.insertBefore(header, calendarGrid);

            // คำนวณวันในเดือน
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const prevMonthDays = new Date(year, month, 0).getDate();

            // แสดงวันที่ของเดือนก่อนหน้า
            for (let i = firstDay - 1; i >= 0; i--) {
                const dayDiv = document.createElement('div');
                dayDiv.className = 'calendar-day other-month';
                dayDiv.textContent = prevMonthDays - i;
                calendarGrid.appendChild(dayDiv);
            }

            // แสดงวันที่ของเดือนปัจจุบัน
            for (let day = 1; day <= daysInMonth; day++) {
                const dayDiv = document.createElement('div');
                dayDiv.className = 'calendar-day';
                dayDiv.dataset.date = `${year}-${month + 1}-${day}`;

                // แสดงหมายเลขวันที่
                const dayNumber = document.createElement('span');
                dayNumber.className = 'day-number';
                dayNumber.textContent = day;
                dayDiv.appendChild(dayNumber);

                // ตรวจสอบว่าวันนี้มีงานหรือไม่
                const dayTasks = tasks.filter(task => {
                    const taskDate = new Date(task.deadline);
                    return taskDate.getDate() === day && taskDate.getMonth() === month && taskDate.getFullYear() === year;
                });

                // ถ้ามีงานในวันนั้น ให้เพิ่มจุดสีที่แสดงระดับความสำคัญ
                if (dayTasks.length > 0) {
                    dayTasks.forEach(task => {
                        const taskDot = document.createElement('div');
                        taskDot.className = 'task-dot ' + task.priority;
                        dayDiv.appendChild(taskDot);
                    });

                    // คลิกเพื่อเปิด Modal แสดงรายละเอียดงาน
                    dayDiv.addEventListener('click', () => showTasks(dayTasks, day, monthNames[month]));
                }

                // ไฮไลต์วันปัจจุบัน
                const today = new Date();
                if (day === today.getDate() && month === today.getMonth() && year === today.getFullYear()) {
                    dayDiv.classList.add('today');
                }

                calendarGrid.appendChild(dayDiv);
            }

            // คำนวณช่องที่เหลือของเดือนถัดไป
            const totalCells = firstDay + daysInMonth;
            const remainingDays = totalCells % 7 === 0 ? 0 : 7 - (totalCells % 7);

            for (let day = 1; day <= remainingDays; day++) {
                const dayDiv = document.createElement('div');
                dayDiv.className = 'calendar-day other-month';
                dayDiv.textContent = day;
                calendarGrid.appendChild(dayDiv);
            }
        }



        // ฟังก์ชันเปลี่ยนเดือน
        function changeMonth(delta) {
            currentDate.setMonth(currentDate.getMonth() + delta);
            generateCalendar(currentDate);
        }


        function hasTaskOnDay(year, month, day, tasks) {
            const date = new Date(year, month, day).toISOString().split('T')[0];
            return tasks.some(task => {
                const taskDate = new Date(task.deadline).toISOString().split('T')[0];
                return taskDate === date;
            });
        }

        function showAddTaskModal() {
            const modal = document.getElementById('addTaskModal');
            if (modal) {
                modal.style.display = 'block';
            }
        }

        function hideAddTaskModal() {
            const modal = document.getElementById('addTaskModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        // ปิด Modal เมื่อคลิกพื้นหลัง
        window.onclick = function(event) {
            const modal = document.getElementById('addTaskModal');
            if (event.target == modal) {
                hideAddTaskModal();
            }
        }

        function showTasks(tasks, day, month) {
            const modal = document.getElementById('taskModal');
            const modalTitle = document.getElementById('taskModalTitle');
            const modalBody = document.getElementById('taskModalBody');

            modalTitle.textContent = `งานวันที่ ${day} ${month}`;
            modalBody.innerHTML = '';

            if (tasks.length === 0) {
                modalBody.innerHTML = '<p>ไม่มีงานในวันนี้</p>';
            } else {
                tasks.forEach(task => {
                    const taskEl = document.createElement('div');
                    taskEl.className = `task-item ${task.priority}`;
                    taskEl.innerHTML = `
                <strong>${task.title}</strong>
                <p>${task.description || 'ไม่มีรายละเอียด'}</p>
                <p><strong>กำหนดส่ง:</strong> ${task.deadline}</p>
                <p><strong>สถานะ:</strong> <span class="status-${task.status}">${task.status === 'completed' ? '✅ เสร็จแล้ว' : '⏳ กำลังดำเนินการ'}</span></p>
                <button onclick="editTask(${task.id}, '${task.title}', '${task.description}', '${task.deadline}', '${task.priority}')">📝 แก้ไข</button>
                <button onclick="markAsCompleted(${task.id})" ${task.status === 'completed' ? 'disabled' : ''}>✅ ทำเสร็จแล้ว</button>
            `;
                    modalBody.appendChild(taskEl);
                });
            }

            modal.style.display = 'block';
        }

        // ฟังก์ชันปิด Modal
        function closeModal() {
            document.getElementById('taskModal').style.display = 'none';
        }

        function editTask(id, title, description, deadline, priority) {
            console.log("เปิดโมดัลแก้ไขงาน", id); // ตรวจสอบว่าเรียกใช้งานจากอะไร
            // ตรวจสอบว่า Modal มีอยู่จริงก่อนเปิด
            if (!id) {
                console.warn("ID งานไม่ถูกต้อง");
                return;
            }
            const modal = document.getElementById('editTaskModal');
            if (!modal) return;

            // ใส่ค่าลงในฟอร์มแก้ไข
            document.getElementById('editTaskId').value = id;
            document.getElementById('editTitle').value = title;
            document.getElementById('editDescription').value = description;
            document.getElementById('editDeadline').value = deadline;
            document.getElementById('editPriority').value = priority;

            // แสดง Modal
            modal.style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editTaskModal').style.display = 'none';
        }

        // ✅ ปิด Modal ถ้าผู้ใช้กดพื้นที่นอก Modal
        window.onclick = function(event) {
            const modal = document.getElementById('editTaskModal');
            if (event.target == modal) {
                closeEditModal();
            }
        };

        function deleteTask(taskId) {
            if (!confirm("คุณแน่ใจหรือไม่ว่าต้องการลบงานนี้?")) return;

            fetch('delete_task.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `id=${taskId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('ลบงานสำเร็จ');
                        window.location.reload();
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('เกิดข้อผิดพลาดในการลบงาน');
                });
        }

        // ส่งคำขอแก้ไขงานไปที่เซิร์ฟเวอร์
        document.getElementById('editTaskForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('edit_task.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('แก้ไขงานสำเร็จ');
                        window.location.reload();
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('เกิดข้อผิดพลาดในการแก้ไขงาน');
                });
        });

        function markAsCompleted(taskId) {
            fetch('mark_task_completed.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `id=${taskId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('ทำเครื่องหมายว่างานเสร็จแล้ว');
                        window.location.reload();
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('เกิดข้อผิดพลาดในการอัปเดตสถานะงาน');
                });
        }



        // จัดการการส่งฟอร์ม
        document.getElementById('addTaskForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('add_task.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        _
                        alert(data.message || 'เกิดข้อผิดพลาดในการเพิ่มงาน');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('เกิดข้อผิดพลาดในการเพิ่มงาน');
                });
        });

        // เรียกใช้ฟังก์ชันเมื่อหน้าเว็บโหลดเสร็จ
        window.onload = function() {
            generateCalendar();
            document.getElementById('editTaskModal').style.display = 'none'; // ซ่อนโมดัลแก้ไข
            document.getElementById('taskModal').style.display = 'none'; // ซ่อนโมดัลดูงาน

            // สร้างกราฟแสดงสถานะงาน
            const ctx = document.getElementById('taskStatusGraph')?.getContext('2d');
            if (ctx) {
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
                            borderRadius: 8,
                            hoverBackgroundColor: ['#16c685', '#fbbf24'],
                            hoverBorderColor: ['#16c685', '#fbbf24']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    font: {
                                        size: 14,
                                        family: 'Arial, sans-serif',
                                    },
                                    color: '#333'
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        };

        document.getElementById('searchTask').addEventListener('keyup', function() {
            let filterTask = this.value.toLowerCase(); // แปลงข้อความเป็นตัวพิมพ์เล็ก
            let filterCategory = document.getElementById('searchCategory').value.toLowerCase();
            let tasks = document.querySelectorAll('.task-card');

            tasks.forEach(task => {
                let title = task.querySelector('h3').textContent.toLowerCase(); // ดึงชื่อเรื่องของงาน
                let category = task.querySelector('.task-category').textContent.toLowerCase(); // ดึงหมวดหมู่ของงาน

                if ((title.includes(filterTask) || filterTask === '') &&
                    (category.includes(filterCategory) || filterCategory === '')) {
                    task.style.display = 'block'; // แสดงงานที่ตรงกับเงื่อนไข
                } else {
                    task.style.display = 'none'; // ซ่อนงานที่ไม่ตรงกับเงื่อนไข
                }
            });
        });

        document.getElementById('searchCategory').addEventListener('keyup', function() {
            let filterCategory = this.value.toLowerCase();
            let filterTask = document.getElementById('searchTask').value.toLowerCase();
            let tasks = document.querySelectorAll('.task-card');

            tasks.forEach(task => {
                let title = task.querySelector('h3').textContent.toLowerCase();
                let category = task.querySelector('.task-category').textContent.toLowerCase();

                if ((title.includes(filterTask) || filterTask === '') &&
                    (category.includes(filterCategory) || filterCategory === '')) {
                    task.style.display = 'block';
                } else {
                    task.style.display = 'none';
                }
            });
        });



        // ฟังก์ชันอัปเดตจำนวนการแจ้งเตือน
        function updateNotificationCount() {
            // เพิ่มการตรวจสอบออนไลน์
            if (!navigator.onLine) {
                console.log('ไม่มีการเชื่อมต่ออินเทอร์เน็ต');
                return;
            }

            fetch('get_unread_notifications_count.php', {
                    method: 'GET',
                    credentials: 'same-origin', // ส่งคุกกี้พร้อมคำขอ
                    headers: {
                        'Cache-Control': 'no-cache', // ป้องกันการแคช
                        'X-Requested-With': 'XMLHttpRequest' // ระบุเป็นคำขอ AJAX
                    }
                })
                .then(response => {
                    // ตรวจสอบสถานะการตอบกลับ
                    if (!response.ok) {
                        throw new Error('เกิดข้อผิดพลาดในการเชื่อมต่อ');
                    }
                    return response.json();
                })
                .then(data => {
                    const notificationBadge = document.getElementById('notification-badge');
                    if (notificationBadge) {
                        // ตรวจสอบค่าของ count
                        const count = parseInt(data.count, 10) || 0;

                        if (count > 0) {
                            notificationBadge.textContent = count > 99 ? '99+' : count;
                            notificationBadge.style.display = 'inline-block';
                        } else {
                            notificationBadge.style.display = 'none';
                        }
                    }
                })
                .catch(error => {
                    console.error('เกิดข้อผิดพลาดในการดึงการแจ้งเตือน:', error);

                    // จัดการข้อผิดพลาดอย่างสุภาพ
                    const notificationBadge = document.getElementById('notification-badge');
                    if (notificationBadge) {
                        notificationBadge.style.display = 'none';
                    }
                });
        }

        // อัปเดตจำนวนการแจ้งเตือนเมื่อโหลดหน้า
        document.addEventListener('DOMContentLoaded', () => {
            // เพิ่มการตรวจสอบการเชื่อมต่อ
            window.addEventListener('online', updateNotificationCount);
            window.addEventListener('offline', () => {
                const notificationBadge = document.getElementById('notification-badge');
                if (notificationBadge) {
                    notificationBadge.style.display = 'none';
                }
            });

            // เรียกฟังก์ชันครั้งแรก
            updateNotificationCount();

            // อัปเดตทุก 5 นาที
            const notificationInterval = setInterval(updateNotificationCount, 5 * 60 * 1000);

            // กรณีปิดหน้าต่าง ให้ยกเลิก interval เพื่อประหยัดทรัพยากร
            window.addEventListener('beforeunload', () => {
                clearInterval(notificationInterval);
            });
        });

        function toggleNotificationPopup(event) {
            event.preventDefault(); // ป้องกันการ redirect
            console.log("Toggle Notification Popup Clicked"); // Debug log

            const popup = document.getElementById('notificationPopup');
            if (!popup) {
                console.error("Notification Popup Element Not Found");
                return;
            }

            // โหลดการแจ้งเตือน
            fetchNotifications();
        }

        function sortTasks() {
            let sortOrder = document.getElementById('sortPriority').value;
            let taskContainer = document.querySelector('.task-grid');
            let tasks = Array.from(document.querySelectorAll('.task-card'));

            tasks.sort((a, b) => {
                let priorityOrder = {
                    high: 3,
                    medium: 2,
                    low: 1
                }; // ค่าความสำคัญ

                let priorityA = priorityOrder[a.getAttribute('data-priority')];
                let priorityB = priorityOrder[b.getAttribute('data-priority')];

                return sortOrder === 'highToLow' ? priorityB - priorityA : priorityA - priorityB;
            });

            // ล้างรายการงานเก่าและเพิ่มงานที่เรียงใหม่
            taskContainer.innerHTML = '';
            tasks.forEach(task => taskContainer.appendChild(task));
        }


        function fetchNotifications() {
            console.log("Fetching Notifications...");
            fetch('get_notifications_popup.php')
                .then(response => response.json())
                .then(data => {
                    console.log("Notification Data:", data);
                    const notificationList = document.getElementById('notificationList');
                    const popup = document.getElementById('notificationPopup');

                    if (!notificationList || !popup) {
                        console.error("Notification elements not found!");
                        return;
                    }

                    notificationList.innerHTML = ''; // ล้างข้อมูลเก่า

                    if (data.success && data.notifications.length > 0) {
                        data.notifications.forEach(notification => {
                            const notificationItem = document.createElement('div');
                            notificationItem.className = `notification-item ${notification.is_read ? '' : 'unread'}`;
                            notificationItem.innerHTML = `
                            <div class="notification-item-title">${notification.title}</div>
                            <div class="notification-item-content">${notification.message}</div>
                            <div class="notification-item-time">${formatRelativeTime(notification.created_at)}</div>
                        `;
                            notificationList.appendChild(notificationItem);
                        });

                        popup.style.display = 'block';
                    } else {
                        notificationList.innerHTML = '<div class="notification-item">ไม่มีการแจ้งเตือน</div>';
                        popup.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('เกิดข้อผิดพลาด:', error);
                });
        }

        function formatRelativeTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diff = (now - date) / 1000; // ผลต่างในวินาที

            if (diff < 60) return 'เมื่อสักครู่';
            if (diff < 3600) return `${Math.floor(diff/60)} นาทีที่แล้ว`;
            if (diff < 86400) return `${Math.floor(diff/3600)} ชั่วโมงที่แล้ว`;
            return `${Math.floor(diff/86400)} วันที่แล้ว`;
        }

        function toggleNotificationPopup(event) {
            event.preventDefault();
            fetchNotifications();
        }

        function formatRelativeTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diff = (now - date) / 1000; // ผลต่างในวินาที

            if (diff < 60) return 'เมื่อสักครู่';
            if (diff < 3600) return `${Math.floor(diff/60)} นาทีที่แล้ว`;
            if (diff < 86400) return `${Math.floor(diff/3600)} ชั่วโมงที่แล้ว`;
            return `${Math.floor(diff/86400)} วันที่แล้ว`;
        }

        function closeNotificationPopup(event) {
            if (event) event.stopPropagation(); // หยุดการกระจายเหตุการณ์
            const popup = document.getElementById('notificationPopup');
            if (popup) {
                popup.style.display = 'none';
            }
        }

        // ปิด popup เมื่อคลิกนอกพื้นที่
        document.addEventListener('click', function(event) {
            const popup = document.getElementById('notificationPopup');

            if (popup && popup.style.display === 'block') {
                if (!popup.contains(event.target)) {
                    popup.style.display = 'none';
                }
            }
        });

        function checkDueTasks() {
            console.log("Checking due tasks...");
            fetch('check_due_tasks.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.notifications.length > 0) {
                        data.notifications.forEach(notification => {
                            alert(notification.message); // แสดงแจ้งเตือน
                            addNotificationToPopup(notification.title, notification.message);
                        });
                    }
                })
                .catch(error => console.error('Error checking tasks:', error));
        }

        function addNotificationToPopup(title, message) {
            const notificationList = document.getElementById('notificationList');
            if (!notificationList) return;

            const notificationItem = document.createElement('div');
            notificationItem.className = 'notification-item';
            notificationItem.innerHTML = `
            <div class="notification-item-title">${title}</div>
            <div class="notification-item-content">${message}</div>
        `;
            notificationList.appendChild(notificationItem);
        }

        // เรียกฟังก์ชันทุก 60 วินาที (1 นาที)
        setInterval(checkDueTasks, 60000);

        // โหลดแจ้งเตือนครั้งแรกเมื่อหน้าเว็บเปิด
        checkDueTasks();
    </script>

</body>