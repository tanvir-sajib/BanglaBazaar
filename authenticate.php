<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $db->prepare("SELECT id, name, password FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            
            // Migrate session cart to database (if any)
            if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $pid => $qty) {
                    // Insert or update cart
                    $check = $db->query("SELECT id FROM cart WHERE user_id = {$user['id']} AND product_id = $pid");
                    if ($check->num_rows > 0) {
                        $db->query("UPDATE cart SET quantity = quantity + $qty WHERE user_id = {$user['id']} AND product_id = $pid");
                    } else {
                        $db->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ({$user['id']}, $pid, $qty)");
                    }
                }
                unset($_SESSION['cart']);
            }
            
            header('Location: homepage.php');
            exit;
        }
    }
    
    $_SESSION['login_error'] = 'Invalid email or password';
    header('Location: authentication.php');
    exit;
}
?>