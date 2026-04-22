<?php
// ============================================================
// FILE: BanglaBazaar (UI)/forgot-password.php  (REPLACE existing)
// ============================================================
session_start();
require_once 'config.php';
require_once 'email_helper.php';

$step    = $_GET['step'] ?? 'request';   // request | reset
$token   = $_GET['token'] ?? '';
$message = $error = '';

// ── STEP 1: User submits email ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'request') {
    $email = sanitize_input($_POST['email'] ?? '');
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $rs = $db->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1"); $rs->bind_param('s', $email); $rs->execute(); $res = $rs->get_result();
        if ($res->num_rows === 1) {
            $user  = $res->fetch_assoc();
            $token = bin2hex(random_bytes(32));
            $exp   = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $d1=$db->prepare("DELETE FROM password_resets WHERE email=?"); $d1->bind_param('s',$email); $d1->execute();
            $i1=$db->prepare("INSERT INTO password_resets (email,token,expires_at) VALUES (?,?,?)"); $i1->bind_param('sss',$email,$token,$exp); $i1->execute();
            $link = SITE_URL . "/forgot-password.php?step=reset&token=$token";
            $html = password_reset_template($user['name'], $link);
            send_email($email, 'Reset Your BanglaBazaar Password', $html);
        }
        // Always show same message (security: don't reveal if email exists)
        $message = "If that email is registered, a reset link has been sent.";
    }
}

// ── STEP 2: User submits new password ────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'reset') {
    $token    = sanitize_input($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) $error = "Password must be at least 8 characters.";
    elseif ($password !== $confirm)     $error = "Passwords do not match.";
    else {
        $prs=$db->prepare("SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW() LIMIT 1"); $prs->bind_param('s',$token); $prs->execute(); $res=$prs->get_result();
        if ($res->num_rows === 1) {
            $row  = $res->fetch_assoc();
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
            $uu=$db->prepare("UPDATE users SET password=? WHERE email=?"); $uu->bind_param('ss',$hash,$row['email']); $uu->execute();
            $um=$db->prepare("UPDATE password_resets SET used=1 WHERE token=?"); $um->bind_param('s',$token); $um->execute();
            $message = "Password updated! <a href='authentication.php'>Login now →</a>";
        } else {
            $error = "Invalid or expired reset link. Please request a new one.";
        }
    }
}

// Validate token for showing reset form
$token_valid = false;
if ($step === 'reset' && $token) {
    $tv=$db->prepare("SELECT id FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW() LIMIT 1"); $tv->bind_param('s',$token); $tv->execute(); $token_valid = $tv->get_result()->num_rows === 1;
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password — BanglaBazaar</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8fafc}
.card{background:white;border-radius:20px;padding:40px;width:100%;max-width:440px;box-shadow:0 8px 40px rgba(0,0,0,0.1)}
.brand{font-size:22px;font-weight:800;color:#6366f1;margin-bottom:8px}
h2{font-size:20px;font-weight:800;color:#0f172a;margin-bottom:6px}
p.sub{font-size:14px;color:#94a3b8;margin-bottom:28px}
label{display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
input{width:100%;padding:11px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:14px;outline:none;margin-bottom:16px}
input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
button{width:100%;padding:13px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;border:none;border-radius:10px;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer}
.error{background:#fee2e2;color:#991b1b;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px}
.success{background:#d1fae5;color:#065f46;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px}
a{color:#6366f1}
</style>
</head><body>
<div class="card">
  <div class="brand">🛍️ BanglaBazaar</div>

  <?php if ($message): ?>
    <div class="success"><?= $message ?></div>
    <a href="authentication.php">← Back to Login</a>

  <?php elseif ($step === 'request'): ?>
    <h2>Forgot Password?</h2>
    <p class="sub">Enter your email and we'll send a reset link.</p>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
    <form method="POST" action="?step=request">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com" required>
      <button>Send Reset Link →</button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:13px"><a href="authentication.php">← Back to Login</a></p>

  <?php elseif ($step === 'reset' && $token_valid): ?>
    <h2>Set New Password</h2>
    <p class="sub">Choose a strong password.</p>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
    <form method="POST" action="?step=reset">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
      <label>New Password</label>
      <input type="password" name="password" placeholder="Min 6 characters" required>
      <label>Confirm Password</label>
      <input type="password" name="confirm_password" placeholder="Repeat password" required>
      <button>Update Password →</button>
    </form>

  <?php else: ?>
    <div class="error">This reset link is invalid or has expired.</div>
    <a href="forgot-password.php">Request a new link →</a>
  <?php endif; ?>
</div>
</body></html>