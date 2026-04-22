<?php
session_start();
require_once 'config.php';

// If already logged in, redirect to homepage
if (isset($_SESSION['user_id'])) {
    header('Location: homepage.php');
    exit;
}

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
$success = $_GET['registered'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Register</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .auth-container { display:flex; max-width:1000px; margin:50px auto; background:#fff; box-shadow:0 0 20px rgba(0,0,0,0.1); border-radius:10px; overflow:hidden; }
        .auth-form { flex:1; padding:40px; }
        .auth-form h2 { margin-bottom:30px; }
        .form-group { margin-bottom:20px; }
        .form-group input { width:100%; padding:12px; border:1px solid #ddd; border-radius:5px; }
        .btn { width:100%; padding:12px; background:#3498db; color:#fff; border:none; border-radius:5px; cursor:pointer; }
        .btn:hover { background:#2980b9; }
        .social-login { display:flex; gap:10px; justify-content:center; margin:20px 0; }
        .social-btn { padding:10px 20px; border-radius:5px; color:#fff; text-decoration:none; flex:1; text-align:center; }
        .fb { background:#3b5998; } .google { background:#db4a39; }
        .forgot-password { text-align:right; margin-top:5px; }
        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:2000; }
        .modal-content { background:#fff; padding:30px; border-radius:10px; max-width:400px; width:90%; }
        .password-strength { height:5px; margin-top:5px; background:#eee; width:100%; }
        .strength-bar { height:5px; width:0; background:red; transition:0.3s; }
        .switch-form { text-align:center; margin-top:20px; }
        .error { color:#e74c3c; margin-bottom:15px; }
        .success { color:#27ae60; margin-bottom:15px; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="auth-container">
        <!-- Login Form -->
        <div class="auth-form" id="login-form">
            <h2>Login</h2>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success">Registration successful! Please login.</div>
            <?php endif; ?>
            <form action="authenticate.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <div class="forgot-password">
                    <a href="#" onclick="openForgotModal()">Forgot Password?</a>
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
            <div class="social-login">
                <a href="#" class="social-btn fb"><i class="fab fa-facebook-f"></i> Facebook</a>
                <a href="#" class="social-btn google"><i class="fab fa-google"></i> Google</a>
            </div>
            <div class="switch-form">
                Don't have an account? <a href="#" onclick="showRegister()">Register</a>
            </div>
        </div>

        <!-- Registration Form (hidden by default) -->
        <div class="auth-form" id="register-form" style="display:none;">
            <h2>Register</h2>
            <form action="register.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="form-group">
                    <input type="text" name="name" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="password" id="reg-password" name="password" placeholder="Password" required onkeyup="checkStrength()">
                    <div class="password-strength"><div id="strength-bar" class="strength-bar"></div></div>
                    <span id="strength-text"></span>
                </div>
                <div class="form-group">
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                </div>
                <button type="submit" class="btn">Register</button>
            </form>
            <div class="social-login">
                <a href="#" class="social-btn fb"><i class="fab fa-facebook-f"></i> Facebook</a>
                <a href="#" class="social-btn google"><i class="fab fa-google"></i> Google</a>
            </div>
            <div class="switch-form">
                Already have an account? <a href="#" onclick="showLogin()">Login</a>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div id="forgotModal" class="modal">
        <div class="modal-content">
            <h3>Reset Password</h3>
            <p>Enter your email and we'll send you a link to reset your password.</p>
            <form action="forgot-password.php" method="POST">
                <div class="form-group">
                    <input type="email" name="email" placeholder="Your email" required>
                </div>
                <button type="submit" class="btn">Send Reset Link</button>
                <button type="button" onclick="closeForgotModal()" style="margin-top:10px; background:#ccc;">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function showRegister() {
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('register-form').style.display = 'block';
        }
        function showLogin() {
            document.getElementById('login-form').style.display = 'block';
            document.getElementById('register-form').style.display = 'none';
        }
        function openForgotModal() {
            document.getElementById('forgotModal').style.display = 'flex';
        }
        function closeForgotModal() {
            document.getElementById('forgotModal').style.display = 'none';
        }
        // Password Strength Indicator
        function checkStrength() {
            let password = document.getElementById('reg-password').value;
            let strength = 0;
            if(password.match(/[a-z]+/)) strength++;
            if(password.match(/[A-Z]+/)) strength++;
            if(password.match(/[0-9]+/)) strength++;
            if(password.match(/[$@#&!]+/)) strength++;
            let bar = document.getElementById('strength-bar');
            let text = document.getElementById('strength-text');
            switch(strength) {
                case 0: bar.style.width = '10%'; bar.style.background = 'red'; text.innerText = 'Very Weak'; break;
                case 1: bar.style.width = '30%'; bar.style.background = 'orange'; text.innerText = 'Weak'; break;
                case 2: bar.style.width = '50%'; bar.style.background = 'yellow'; text.innerText = 'Fair'; break;
                case 3: bar.style.width = '70%'; bar.style.background = 'blue'; text.innerText = 'Good'; break;
                case 4: bar.style.width = '100%'; bar.style.background = 'green'; text.innerText = 'Strong'; break;
                default: bar.style.width = '0%'; text.innerText = '';
            }
        }
        window.onclick = function(event) {
            let modal = document.getElementById('forgotModal');
            if (event.target == modal) modal.style.display = 'none';
        }
    </script>
</body>
</html>