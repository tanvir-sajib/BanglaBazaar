<?php
require_once 'config.php';

$email = $_POST['email'] ?? '';

if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Create a newsletter subscribers table if needed
    // $db->query("INSERT INTO newsletter (email) VALUES ('$email') ON DUPLICATE KEY UPDATE subscribed_at = NOW()");
    $_SESSION['newsletter'] = "Thank you for subscribing!";
} else {
    $_SESSION['newsletter_error'] = "Invalid email address.";
}

header('Location: homepage.php');
exit;
?>