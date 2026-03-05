<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    
    // Check if email exists
    $result = $db->query("SELECT id FROM users WHERE email = '$email'");
    if ($result->num_rows > 0) {
        // Generate reset token (in real app, store in DB with expiry)
        $token = bin2hex(random_bytes(32));
        // Send email (simulate)
        // mail($email, "Password Reset", "Click here to reset: http://yourdomain.com/reset-password.php?token=$token");
        $_SESSION['reset_sent'] = "If that email is registered, a password reset link has been sent.";
    } else {
        $_SESSION['reset_sent'] = "If that email is registered, a password reset link has been sent.";
    }
    
    header('Location: authentication.php');
    exit;
}
?>