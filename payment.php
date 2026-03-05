<?php
session_start();
require_once 'config.php';

// Ensure user is logged in and has an order in progress
if (!isset($_SESSION['user_id']) || !isset($_SESSION['pending_order'])) {
    header('Location: checkout.php');
    exit;
}

$order_id = $_SESSION['pending_order'];
$total = $_SESSION['order_total'] ?? 0;

// Clear pending order after loading (payment will confirm later)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .payment-container { max-width:600px; margin:50px auto; background:#fff; padding:30px; border-radius:8px; box-shadow:0 0 20px rgba(0,0,0,0.1); }
        .payment-options { display:flex; gap:15px; margin-bottom:30px; }
        .payment-option { flex:1; text-align:center; padding:15px; border:1px solid #ddd; border-radius:5px; cursor:pointer; transition:0.2s; }
        .payment-option.selected { border:2px solid #3498db; background:#ecf0f1; }
        .payment-option i { font-size:24px; }
        .card-form, .mobile-form { display:none; }
        .card-form.active, .mobile-form.active { display:block; }
        .form-group { margin-bottom:20px; }
        .form-group input { width:100%; padding:12px; border:1px solid #ddd; border-radius:5px; }
        .row { display:flex; gap:15px; }
        .btn { width:100%; padding:15px; background:#3498db; color:#fff; border:none; border-radius:5px; font-size:18px; cursor:pointer; }
        .btn:hover { background:#2980b9; }
        .loading-screen, .success-screen, .failure-screen { display:none; text-align:center; padding:40px; }
        .loading-screen.active, .success-screen.active, .failure-screen.active { display:block; }
        .spinner { border:4px solid #f3f3f3; border-top:4px solid #3498db; border-radius:50%; width:50px; height:50px; animation:spin 1s linear infinite; margin:20px auto; }
        @keyframes spin { 0% { transform:rotate(0deg); } 100% { transform:rotate(360deg); } }
        .amount { font-size:24px; margin-bottom:20px; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="payment-container">
        <h2>Complete Payment</h2>
        <div class="amount">Total: $<?php echo number_format($total, 2); ?></div>
        
        <!-- Payment Gateway Options -->
        <div class="payment-options">
            <div class="payment-option selected" onclick="selectPayment('card')">
                <i class="fas fa-credit-card"></i>
                <p>Card</p>
            </div>
            <div class="payment-option" onclick="selectPayment('mobile')">
                <i class="fas fa-mobile-alt"></i>
                <p>Mobile Banking</p>
            </div>
            <div class="payment-option" onclick="selectPayment('paypal')">
                <i class="fab fa-paypal"></i>
                <p>PayPal</p>
            </div>
        </div>

        <!-- Card Input Form -->
        <div id="card-form" class="card-form active">
            <form id="payment-form">
                <div class="form-group">
                    <input type="text" placeholder="Card Number" maxlength="19">
                </div>
                <div class="row">
                    <div class="form-group" style="flex:1;">
                        <input type="text" placeholder="MM/YY">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <input type="text" placeholder="CVV">
                    </div>
                </div>
                <div class="form-group">
                    <input type="text" placeholder="Cardholder Name">
                </div>
                <button type="button" class="btn" onclick="processPayment()">Pay $<?php echo number_format($total, 2); ?></button>
            </form>
        </div>

        <!-- Mobile Banking Form -->
        <div id="mobile-form" class="mobile-form">
            <p>Select your mobile banking provider:</p>
            <div class="form-group">
                <select style="width:100%; padding:12px;">
                    <option>bKash</option>
                    <option>Rocket</option>
                    <option>Nagad</option>
                </select>
            </div>
            <div class="form-group">
                <input type="text" placeholder="Mobile Number">
            </div>
            <button class="btn" onclick="processPayment()">Pay with Mobile</button>
        </div>

        <!-- Transaction Loading Screen -->
        <div id="loading-screen" class="loading-screen">
            <div class="spinner"></div>
            <h3>Processing Payment...</h3>
            <p>Please do not refresh the page.</p>
        </div>

        <!-- Success Message Screen -->
        <div id="success-screen" class="success-screen">
            <i class="fas fa-check-circle fa-5x" style="color:#27ae60;"></i>
            <h2>Payment Successful!</h2>
            <p>Your order has been placed.</p>
            <button class="btn" onclick="location.href='order-confirmation.php?order_id=<?php echo $order_id; ?>';">View Order</button>
        </div>

        <!-- Failure Message Screen -->
        <div id="failure-screen" class="failure-screen">
            <i class="fas fa-times-circle fa-5x" style="color:#e74c3c;"></i>
            <h2>Payment Failed</h2>
            <p>Please try again or use another method.</p>
            <button class="btn" onclick="location.href='payment.php';">Try Again</button>
        </div>
    </div>

    <script>
        function selectPayment(method) {
            document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
            event.currentTarget.classList.add('selected');
            
            document.getElementById('card-form').classList.remove('active');
            document.getElementById('mobile-form').classList.remove('active');
            
            if (method === 'card') {
                document.getElementById('card-form').classList.add('active');
            } else if (method === 'mobile') {
                document.getElementById('mobile-form').classList.add('active');
            } else if (method === 'paypal') {
                window.location.href = 'paypal_redirect.php';
            }
        }

        function processPayment() {
            // Hide forms, show loading
            document.querySelector('.payment-options').style.display = 'none';
            document.getElementById('card-form').style.display = 'none';
            document.getElementById('mobile-form').style.display = 'none';
            document.getElementById('loading-screen').classList.add('active');
            
            // Simulate payment processing
            setTimeout(() => {
                document.getElementById('loading-screen').classList.remove('active');
                
                // For demo, always succeed after 2 seconds
                // In real app, you would call your payment gateway API
                fetch('process-payment.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'order_id=<?php echo $order_id; ?>&status=success'
                }).then(() => {
                    document.getElementById('success-screen').classList.add('active');
                    // Clear pending order from session
                });
            }, 2000);
        }
    </script>
</body>
</html>