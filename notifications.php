<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch notification settings
$settings_result = $db->query("SELECT * FROM notification_settings WHERE user_id = $user_id");
if ($settings_result->num_rows == 0) {
    // Insert default settings
    $db->query("INSERT INTO notification_settings (user_id) VALUES ($user_id)");
    $settings = ['email_notifications' => 1, 'sms_notifications' => 0, 'order_updates' => 1, 'promotional_alerts' => 0];
} else {
    $settings = $settings_result->fetch_assoc();
}

// Fetch notifications (for demo, we'll simulate some)
$notifications = [
    ['type' => 'order', 'message' => 'Your order #12345 has been shipped!', 'time' => '2 minutes ago', 'unread' => true],
    ['type' => 'promo', 'message' => 'Flash Sale: 20% off all electronics!', 'time' => '1 hour ago', 'unread' => false],
    ['type' => 'order', 'message' => 'Your order #12344 has been delivered.', 'time' => 'yesterday', 'unread' => false],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .notification-container { max-width:800px; margin:30px auto; }
        .notification-bell { position:relative; display:inline-block; margin-bottom:30px; }
        .bell-icon { font-size:28px; cursor:pointer; }
        .badge { position:absolute; top:-5px; right:-10px; background:#e74c3c; color:#fff; border-radius:50%; padding:2px 6px; font-size:12px; }
        .notification-panel { display:none; position:absolute; right:0; top:40px; width:350px; background:#fff; border-radius:8px; box-shadow:0 5px 15px rgba(0,0,0,0.2); z-index:1000; max-height:400px; overflow-y:auto; }
        .notification-panel.show { display:block; }
        .notification-item { padding:15px; border-bottom:1px solid #eee; display:flex; align-items:center; gap:10px; }
        .notification-item.unread { background:#f0f9ff; }
        .notification-icon { color:#3498db; }
        .settings { margin-top:40px; padding:25px; background:#fff; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.05); }
        .toggle-switch { display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; }
        .btn { padding:12px 25px; background:#3498db; color:#fff; border:none; border-radius:5px; cursor:pointer; margin-top:10px; }
        .btn:hover { background:#2980b9; }
        /* Toggle Switch */
        .switch { position:relative; display:inline-block; width:50px; height:24px; }
        .switch input { opacity:0; width:0; height:0; }
        .slider { position:absolute; cursor:pointer; top:0; left:0; right:0; bottom:0; background-color:#ccc; transition:.4s; border-radius:24px; }
        .slider:before { position:absolute; content:""; height:18px; width:18px; left:3px; bottom:3px; background-color:white; transition:.4s; border-radius:50%; }
        input:checked + .slider { background-color:#3498db; }
        input:checked + .slider:before { transform:translateX(26px); }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="notification-container">
        <!-- Notification Bell Icon with Dropdown -->
        <div class="notification-bell">
            <i class="fas fa-bell bell-icon" onclick="toggleNotifications()"></i>
            <span class="badge" id="notification-count">3</span>
            <div id="notificationPanel" class="notification-panel">
                <h4 style="padding:15px; margin:0; border-bottom:1px solid #eee;">Notifications</h4>
                <div id="notifications-list">
                    <?php foreach ($notifications as $note): ?>
                    <div class="notification-item <?php echo $note['unread'] ? 'unread' : ''; ?>">
                        <i class="fas fa-<?php echo $note['type'] == 'order' ? 'shopping-bag' : 'tag'; ?> notification-icon"></i>
                        <div style="flex:1;">
                            <p><?php echo htmlspecialchars($note['message']); ?></p>
                            <small><?php echo $note['time']; ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="padding:15px; text-align:center;">
                    <a href="#" onclick="alert('View all notifications')">View All</a>
                </div>
            </div>
        </div>

        <!-- Email/SMS Toggle Settings -->
        <div class="settings">
            <h3>Notification Preferences</h3>
            <form action="update-notification-settings.php" method="POST">
                <div class="toggle-switch">
                    <span>Email Notifications</span>
                    <label class="switch">
                        <input type="checkbox" name="email_notifications" <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                        <span class="slider round"></span>
                    </label>
                </div>
                <div class="toggle-switch">
                    <span>SMS Notifications</span>
                    <label class="switch">
                        <input type="checkbox" name="sms_notifications" <?php echo $settings['sms_notifications'] ? 'checked' : ''; ?>>
                        <span class="slider round"></span>
                    </label>
                </div>
                <div class="toggle-switch">
                    <span>Order Updates</span>
                    <label class="switch">
                        <input type="checkbox" name="order_updates" <?php echo $settings['order_updates'] ? 'checked' : ''; ?>>
                        <span class="slider round"></span>
                    </label>
                </div>
                <div class="toggle-switch">
                    <span>Promotional Alerts</span>
                    <label class="switch">
                        <input type="checkbox" name="promotional_alerts" <?php echo $settings['promotional_alerts'] ? 'checked' : ''; ?>>
                        <span class="slider round"></span>
                    </label>
                </div>
                <button type="submit" class="btn">Save Settings</button>
            </form>
        </div>
    </div>

    <script>
        function toggleNotifications() {
            let panel = document.getElementById('notificationPanel');
            panel.classList.toggle('show');
        }
        // Close panel when clicking outside
        window.onclick = function(event) {
            if (!event.target.closest('.notification-bell')) {
                document.getElementById('notificationPanel').classList.remove('show');
            }
        }
    </script>
</body>
</html>