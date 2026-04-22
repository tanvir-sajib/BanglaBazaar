<?php
// ============================================================
// register.php - SECURED: strong validation, prepared statements,
// password strength check, CSRF protection
// ============================================================
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: authentication.php'); exit;
}

verify_csrf($_POST['csrf_token'] ?? '');

$ip = $_SERVER['REMOTE_ADDR'];
if (!check_rate_limit('register_' . $ip, 3, 600)) {
    $_SESSION['register_errors'] = ['Too many registration attempts. Please wait 10 minutes.'];
    header('Location: authentication.php'); exit;
}

$name     = sanitize_input($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$errors   = [];

// Validation
if (empty($name) || strlen($name) < 2)
    $errors[] = 'Full name must be at least 2 characters.';
if (strlen($name) > 100)
    $errors[] = 'Name is too long.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    $errors[] = 'A valid email address is required.';
if (strlen($email) > 255)
    $errors[] = 'Email is too long.';
if (strlen($password) < 8)
    $errors[] = 'Password must be at least 8 characters.';
if (!preg_match('/[A-Z]/', $password))
    $errors[] = 'Password must contain at least one uppercase letter.';
if (!preg_match('/[0-9]/', $password))
    $errors[] = 'Password must contain at least one number.';
if ($password !== $confirm)
    $errors[] = 'Passwords do not match.';

if (empty($errors)) {
    // Check duplicate email with prepared statement
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $errors[] = 'This email is already registered. Please login.';
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $db->prepare("INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param('sss', $name, $email, $hashed);

        if ($stmt->execute()) {
            $_SESSION['register_success'] = 'Account created successfully! Please login.';
            header('Location: authentication.php?registered=1'); exit;
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

$_SESSION['register_errors'] = $errors;
$_SESSION['register_old']    = ['name' => $name, 'email' => $email];
header('Location: authentication.php'); exit;