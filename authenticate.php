<?php
// ============================================================
// authenticate.php - SECURED: prepared statements, rate limit,
// brute force protection, session fixation prevention
// ============================================================
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: authentication.php'); exit;
}

verify_csrf($_POST['csrf_token'] ?? '');

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$ip       = $_SERVER['REMOTE_ADDR'];

// Brute force protection: max 5 attempts per IP per 5 minutes
if (!check_rate_limit('login_' . $ip, 5, 300)) {
    $_SESSION['login_error'] = 'Too many login attempts. Please wait 5 minutes.';
    header('Location: authentication.php'); exit;
}

if (empty($email) || empty($password)) {
    $_SESSION['login_error'] = 'Email and password are required.';
    header('Location: authentication.php'); exit;
}

// Use prepared statement - safe from SQL injection
$stmt = $db->prepare("SELECT id, name, email, password, is_verified FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {

        // Prevent session fixation
        session_regenerate_id(true);

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email']= $user['email'];

        // Merge guest cart into DB cart
        if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $pid = (int)$pid;
                $qty = (int)$qty;
                $uid = (int)$user['id'];
                $chk = $db->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
                $chk->bind_param('ii', $uid, $pid);
                $chk->execute();
                if ($chk->get_result()->num_rows > 0) {
                    $upd = $db->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
                    $upd->bind_param('iii', $qty, $uid, $pid);
                    $upd->execute();
                } else {
                    $ins = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                    $ins->bind_param('iii', $uid, $pid, $qty);
                    $ins->execute();
                }
            }
            unset($_SESSION['cart']);
        }

        $redirect = $_SESSION['redirect_after_login'] ?? 'homepage.php';
        unset($_SESSION['redirect_after_login']);
        header("Location: $redirect"); exit;
    }
}

// Generic error - don't reveal whether email exists
$_SESSION['login_error'] = 'Invalid email or password.';
header('Location: authentication.php'); exit;