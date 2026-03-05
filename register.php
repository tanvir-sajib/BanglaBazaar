<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Basic validation
    $errors = [];
    if (empty($name)) $errors[] = 'Name is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirm) $errors[] = 'Passwords do not match';

    if (empty($errors)) {
        // Check if email exists
        $check = $db->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $errors[] = 'Email already registered';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $email, $hashed);
            if ($stmt->execute()) {
                header('Location: authentication.php?registered=1');
                exit;
            } else {
                $errors[] = 'Registration failed, please try again';
            }
        }
    }

    $_SESSION['register_errors'] = $errors;
    header('Location: authentication.php');
    exit;
}
?>