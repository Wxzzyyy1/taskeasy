<script>
// ฟังก์ชันอัปเดตจำนวนการแจ้งเตือน
function updateNotificationCount() {
    fetch('get_unread_notifications_count.php')
        .then(response => response.json())
        .then(data => {
            const notificationBadge = document.getElementById('notification-badge');
            if (notificationBadge) {
                if (data.count > 0) {
                    notificationBadge.textContent = data.count;
                    notificationBadge.style.display = 'inline-block';
                } else {
                    notificationBadge.style.display = 'none';
                }
            }
        })
        .catch(error => console.error('เกิดข้อผิดพลาด:', error));
}

// อัปเดตจำนวนการแจ้งเตือนเมื่อโหลดหน้า
document.addEventListener('DOMContentLoaded', () => {
    updateNotificationCount();
    
    // อัปเดตทุก 5 นาที
    setInterval(updateNotificationCount, 5 * 60 * 1000);
});
</script>