<?php
// ============================================================
// FILE: BanglaBazaar (UI)/verify-email.php  (NEW FILE)
// Called after registration to verify user email
// ============================================================
session_start();
require_once 'config.php';
require_once 'email_helper.php';

$token   = sanitize_input($_GET['token'] ?? '');
$message = $error = '';

if ($token) {
    $res = mysqli_query($conn,
        "SELECT ev.*, u.name, u.email FROM email_verifications ev
         JOIN users u ON ev.user_id = u.id
         WHERE ev.token='$token' AND ev.expires_at > NOW() LIMIT 1");

    if (mysqli_num_rows($res) === 1) {
        $row = mysqli_fetch_assoc($res);
        mysqli_query($conn, "UPDATE users SET email_verified=1 WHERE id={$row['user_id']}");
        mysqli_query($conn, "DELETE FROM email_verifications WHERE token='$token'");
        $message = "Email verified successfully! You can now login.";
    } else {
        $error = "This verification link is invalid or has expired.";
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Email Verification — BanglaBazaar</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8fafc}
.card{background:white;border-radius:20px;padding:40px;width:100%;max-width:440px;box-shadow:0 8px 40px rgba(0,0,0,0.1);text-align:center}
.icon{font-size:60px;margin-bottom:20px}
h2{font-size:22px;font-weight:800;color:#0f172a;margin-bottom:10px}
p{color:#64748b;margin-bottom:24px}
a.btn{display:inline-block;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:700}
.error{color:#991b1b}
</style>
</head><body>
<div class="card">
  <?php if ($message): ?>
    <div class="icon">✅</div>
    <h2>Email Verified!</h2>
    <p><?= $message ?></p>
    <a href="authentication.php" class="btn">Login Now →</a>
  <?php elseif ($error): ?>
    <div class="icon">❌</div>
    <h2 class="error">Verification Failed</h2>
    <p><?= $error ?></p>
    <a href="authentication.php" class="btn">Go to Login</a>
  <?php else: ?>
    <div class="icon">🔗</div>
    <h2>Invalid Link</h2>
    <p>No verification token provided.</p>
    <a href="authentication.php" class="btn">Go to Login</a>
  <?php endif; ?>
</div>
</body></html>