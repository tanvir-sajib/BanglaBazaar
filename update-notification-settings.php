<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $email = isset($_POST['email_notifications']) ? 1 : 0;
    $sms = isset($_POST['sms_notifications']) ? 1 : 0;
    $order = isset($_POST['order_updates']) ? 1 : 0;
    $promo = isset($_POST['promotional_alerts']) ? 1 : 0;

    $stmt = $db->prepare("INSERT INTO notification_settings (user_id, email_notifications, sms_notifications, order_updates, promotional_alerts) 
                          VALUES (?, ?, ?, ?, ?) 
                          ON DUPLICATE KEY UPDATE 
                          email_notifications = VALUES(email_notifications), 
                          sms_notifications = VALUES(sms_notifications), 
                          order_updates = VALUES(order_updates), 
                          promotional_alerts = VALUES(promotional_alerts)");
    $stmt->bind_param('iiiii', $user_id, $email, $sms, $order, $promo);
    $stmt->execute();

    header('Location: notifications.php?updated=1');
    exit;
}
?>