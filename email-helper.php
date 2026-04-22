<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) { header("Location: homepage.php"); exit(); }

// Define sanitize_input if not already defined in config.php
if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        return htmlspecialchars(stripslashes(trim($data)));
    }
}

$errors = []; $success = '';
$name = $email = $password = $confirm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize_input($_POST['name'] ?? '');
    $email    = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name))                                                 $errors[] = "Full name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email required.";
    if (strlen($password) < 6)                                        $errors[] = "Password min 6 characters.";
    if ($password !== $confirm)                                       $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        $chk = mysqli_query($conn, "SELECT id FROM users WHERE email='$email' LIMIT 1");
        if (mysqli_num_rows($chk) > 0) {
            $errors[] = "Email already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = mysqli_query($conn,
                "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$hash')");
            if ($ins) {
                $success = "Account created! You can now login.";
            } else {
                $errors[] = "Registration failed: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register — BanglaBazaar</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8fafc;padding:20px}
.card{background:white;border-radius:20px;padding:40px;width:100%;max-width:460px;box-shadow:0 8px 40px rgba(0,0,0,0.1)}
.brand{font-size:22px;font-weight:800;color:#6366f1;margin-bottom:24px}
h2{font-size:20px;font-weight:800;color:#0f172a;margin-bottom:6px}
p.sub{font-size:14px;color:#94a3b8;margin-bottom:28px}
.fg{margin-bottom:16px}
label{display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
input{width:100%;padding:11px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:14px;outline:none}
input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
button{width:100%;padding:13px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;border:none;border-radius:10px;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;margin-top:8px}
.error{background:#fee2e2;color:#991b1b;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px}
.success{background:#d1fae5;color:#065f46;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px}
a{color:#6366f1}
</style>
</head><body>
<div class="card">
  <div class="brand">🛍️ BanglaBazaar</div>
  <h2>Create Account</h2>
  <p class="sub">Join BanglaBazaar today</p>

  <?php if (!empty($errors)): ?>
    <div class="error"><ul style="margin-left:16px"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="success">✅ <?= $success ?> <a href="authentication.php">Login →</a></div>
  <?php endif; ?>

  <?php if (!$success): ?>
  <form method="POST">
    <div class="fg"><label>Full Name</label><input type="text" name="name" value="<?= htmlspecialchars($name) ?>" placeholder="Your full name" required></div>
    <div class="fg"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="you@example.com" required></div>
    <div class="fg"><label>Password</label><input type="password" name="password" placeholder="Min 6 characters" required></div>
    <div class="fg"><label>Confirm Password</label><input type="password" name="confirm_password" placeholder="Repeat password" required></div>
    <button>Create Account →</button>
  </form>
  <?php endif; ?>
  <p style="text-align:center;margin-top:16px;font-size:13px">Already have an account? <a href="authentication.php">Login →</a></p>
</div>
</body></html>