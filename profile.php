<?php
session_start();
include('config.php');

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = $userData['theme'] ?? 'light';
}

// Get user data from database
$username = $_SESSION['username']; // Use username instead of id for lookup
$query = "SELECT u.id, u.username, u.fullname, u.phone, u.email, s.notify_time, s.email_notification, s.language, s.theme, s.font_size
          FROM users u
          LEFT JOIN user_settings s ON u.id = s.user_id
          WHERE u.username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();

// If user not found
if (!$userData) {
    echo "ไม่พบข้อมูลผู้ใช้!";
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskEasy - การตั้งค่าผู้ใช้</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="stylesprofile.css">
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
    <div class="settings-container">
        <!-- ส่วนโปรไฟล์ผู้ใช้ -->
        <div class="profile-section">
            <div class="avatar">
                <?php echo strtoupper(substr($userData['username'], 0, 2)); ?>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($userData['fullname']); ?></h2>
                <p>Email: <?php echo htmlspecialchars($userData['email']); ?></p>
                <p>โทรศัพท์: <?php echo htmlspecialchars($userData['phone']); ?></p>
                <button type="button" class="edit-profile-btn" onclick="openEditModal()">
                    <span class="material-icons">edit</span> แก้ไขโปรไฟล์
                </button>
            </div>
        </div>
        <!-- Modal แก้ไขโปรไฟล์ -->
        <div id="editProfileModal" class="modal">
            <div class="modal-header">
                <h3>แก้ไขโปรไฟล์</h3>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form id="editProfileForm">
                <input type="hidden" id="user_id" value="<?php echo htmlspecialchars($userData['id']); ?>">
                <input type="text" id="fullname" value="<?php echo htmlspecialchars($userData['fullname']); ?>" placeholder="ชื่อ-นามสกุล">
                <input type="email" id="email" value="<?php echo htmlspecialchars($userData['email']); ?>" placeholder="Email">
                <input type="tel" id="phone" value="<?php echo htmlspecialchars($userData['phone']); ?>" placeholder="เบอร์โทรศัพท์">
                <button type="button" class="save-button" onclick="saveProfile()">บันทึกการเปลี่ยนแปลง</button>
            </form>
        </div>

        <!-- การตั้งค่าการแจ้งเตือน -->
        <div class="settings-group">
            <div class="settings-title">
                <span class="material-icons">notifications</span>
                การแจ้งเตือน
            </div>

            <div class="input-group">
                <label class="input-label">แจ้งเตือนล่วงหน้า</label>
                <select class="form-input">
                    <option <?php echo $userData['notify_time'] == '1 วัน' ? 'selected' : ''; ?>>1 วัน</option>
                </select>
            </div>
        </div>

        <!-- การตั้งค่าการแสดงผล -->
        <div class="settings-group">
            <div class="settings-title">
                <span class="material-icons">devices</span>
                การแสดงผล
            </div>

            <div class="form-row">
                <div class="input-group">
                    <label class="input-label">โหมดสี</label>
                    <select class="form-input" onchange="setTheme(this.value)">
                        <option value="light" <?php echo ($userData['theme'] == 'light') ? 'selected' : ''; ?>>โหมดสว่าง</option>
                        <option value="dark" <?php echo ($userData['theme'] == 'dark') ? 'selected' : ''; ?>>โหมดมืด</option>
                    </select>

                </div>

            </div>
        </div>

        <!-- ปุ่มบันทึกการตั้งค่า -->
        <button class="save-button" onclick="saveTheme()">
            <span class="material-icons">save</span>
            บันทึกการเปลี่ยนแปลง
        </button>
    </div>
    <script>
        function openEditModal() {
            const modal = document.getElementById('editProfileModal');
            modal.style.display = 'block';
        }

        function closeEditModal() {
            const modal = document.getElementById('editProfileModal');
            modal.style.display = 'none';
        }

        // เพิ่มการปิด modal เมื่อคลิกนอกพื้นที่
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('editProfileModal');
            if (event.target === modal) {
                closeEditModal();
            }
        });

        function saveProfile() {
            const userId = document.getElementById('user_id').value;
            const fullname = document.getElementById('fullname').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;

            // ตรวจสอบข้อมูลก่อนส่ง
            if (!fullname || !email || !phone) {
                alert('กรุณากรอกข้อมูลให้ครบถ้วน');
                return;
            }

            // ตรวจสอบรูปแบบอีเมล
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('รูปแบบอีเมลไม่ถูกต้อง');
                return;
            }

            // ตรวจสอบเบอร์โทรศัพท์
            const phoneRegex = /^0[0-9]{9}$/;
            if (!phoneRegex.test(phone)) {
                alert('รูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง');
                return;
            }

            fetch('update_profile.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `id=${userId}&fullname=${encodeURIComponent(fullname)}&email=${encodeURIComponent(email)}&phone=${encodeURIComponent(phone)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('บันทึกสำเร็จ');
                        location.reload();
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
                });

            closeEditModal();
        }

        function toggleTheme() {
            let currentTheme = document.body.classList.contains('dark') ? 'dark' : 'light';
            let newTheme = currentTheme === 'light' ? 'dark' : 'light';

            // เปลี่ยนคลาสของ body
            document.body.classList.remove(currentTheme);
            document.body.classList.add(newTheme);

            // ส่งค่าไปบันทึกในเซิร์ฟเวอร์
            fetch('update_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `theme=${newTheme}`
            }).then(() => {
                console.log('Theme updated to:', newTheme);
            }).catch(error => {
                console.error('Error updating theme:', error);
            });
        }

        function changeTheme(selectedTheme) {
            // เปลี่ยนคลาสของ body
            document.body.classList.remove('light', 'dark');
            document.body.classList.add(selectedTheme);

            // บันทึกค่าธีมลงฐานข้อมูลผ่าน AJAX
            fetch('update_theme.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `theme=${selectedTheme}`
                }).then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Theme updated successfully');
                    } else {
                        console.error('Failed to update theme:', data.message);
                    }
                }).catch(error => {
                    console.error('Error updating theme:', error);
                });
        }
        let selectedTheme = '<?php echo $_SESSION['theme']; ?>';

        // ฟังก์ชันนี้จะอัปเดตตัวแปร แต่ยังไม่เปลี่ยนธีม
        function setTheme(tempTheme) {
            selectedTheme = tempTheme;
        }

        // ฟังก์ชันอัปเดตธีมเมื่อกด "บันทึกการเปลี่ยนแปลง"
        function saveTheme() {
            fetch('update_theme.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `theme=${selectedTheme}`
                })
                .then(response => {
                    // Check if response is ok
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Full response data:', data);

                    if (data.success) {
                        // Ensure the body class is updated
                        document.body.classList.remove('light', 'dark');
                        document.body.classList.add(data.theme);

                        // Show success message
                        alert(data.message || `เปลี่ยนเป็นโหมด${data.theme === 'light' ? 'สว่าง' : 'มืด'}สำเร็จ`);

                        // Reload to ensure full application of theme
                        location.reload();
                    } else {
                        // Log the error details
                        console.error('Failed to update theme:', data);

                        // Show error message
                        alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถเปลี่ยนธีมได้'));
                    }
                })
                .catch(error => {
                    console.error('Error updating theme:', error);
                    alert('เกิดข้อผิดพลาดในการเปลี่ยนธีม: ' + error.message);
                });
        }

        function setTheme(tempTheme) {
            selectedTheme = tempTheme;

            // Immediately update the body class for preview
            document.body.classList.remove('light', 'dark');
            document.body.classList.add(tempTheme);
        }
    </script>


</body>

</html>