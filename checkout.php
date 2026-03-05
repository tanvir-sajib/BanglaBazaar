<?php
require_once 'config.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user's saved addresses (simplified - we'll use a dummy address)
// In a real app, you'd have an addresses table
$addresses = [
    ['id' => 1, 'name' => 'John Doe', 'address' => '123 Main St, Apt 4B, New York, NY 10001', 'phone' => '123-456-7890', 'default' => true],
    ['id' => 2, 'name' => 'Jane Doe', 'address' => '456 Oak Ave, Los Angeles, CA 90001', 'phone' => '987-654-3210', 'default' => false],
];

// Fetch cart items
$cart_query = "
    SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.image 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = $user_id
";
$cart_items = $db->query($cart_query);
$subtotal = 0;
$items = [];
while ($row = $cart_items->fetch_assoc()) {
    $subtotal += $row['price'] * $row['quantity'];
    $items[] = $row;
}
$shipping = 0; // Free standard shipping
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .checkout-container { display:flex; max-width:1200px; margin:30px auto; gap:30px; }
        .checkout-form { flex:2; }
        .order-summary { flex:1; background:#f8f9fa; padding:20px; border-radius:8px; height:fit-content; }
        .section { background:#fff; padding:20px; margin-bottom:20px; border-radius:8px; }
        .section h3 { margin-bottom:15px; }
        .form-group { margin-bottom:15px; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:10px; border:1px solid #ddd; border-radius:5px; }
        .address-selector { display:flex; gap:15px; flex-wrap:wrap; }
        .address-card { border:1px solid #ddd; padding:15px; border-radius:5px; width:calc(50% - 8px); cursor:pointer; transition:0.2s; }
        .address-card.selected { border:2px solid #3498db; background:#f0f9ff; }
        .shipping-method, .payment-method { display:flex; gap:20px; }
        .method-option { border:1px solid #ddd; padding:15px; border-radius:5px; flex:1; cursor:pointer; }
        .method-option.selected { border:2px solid #3498db; background:#f0f9ff; }
        .terms { margin:20px 0; }
        .confirm-btn { width:100%; padding:15px; background:#27ae60; color:#fff; border:none; border-radius:5px; font-size:18px; cursor:pointer; }
        .confirm-btn:hover { background:#229954; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="checkout-container">
        <div class="checkout-form">
            <form action="place-order.php" method="POST" id="checkoutForm">
                <!-- Address Form -->
                <div class="section">
                    <h3>Delivery Address</h3>
                    <div class="address-selector">
                        <?php foreach ($addresses as $addr): ?>
                        <div class="address-card <?php echo $addr['default'] ? 'selected' : ''; ?>" onclick="selectAddress(this, <?php echo $addr['id']; ?>)">
                            <p><strong><?php echo htmlspecialchars($addr['name']); ?></strong></p>
                            <p><?php echo htmlspecialchars($addr['address']); ?></p>
                            <p>Phone: <?php echo htmlspecialchars($addr['phone']); ?></p>
                            <input type="radio" name="address_id" value="<?php echo $addr['id']; ?>" <?php echo $addr['default'] ? 'checked' : ''; ?> style="display:none;">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="showAddAddressForm()" style="margin-top:15px;">+ Add New Address</button>
                    <div id="new-address-form" style="display:none; margin-top:20px;">
                        <div class="form-group"><input type="text" name="new_address[name]" placeholder="Full Name"></div>
                        <div class="form-group"><input type="text" name="new_address[address_line1]" placeholder="Address Line 1"></div>
                        <div class="form-group"><input type="text" name="new_address[city]" placeholder="City"></div>
                        <div class="form-group"><input type="text" name="new_address[state]" placeholder="State"></div>
                        <div class="form-group"><input type="text" name="new_address[zip]" placeholder="ZIP Code"></div>
                        <div class="form-group"><input type="text" name="new_address[phone]" placeholder="Phone"></div>
                    </div>
                </div>

                <!-- Shipping Method -->
                <div class="section">
                    <h3>Shipping Method</h3>
                    <div class="shipping-method">
                        <label class="method-option selected" onclick="selectShipping(this)">
                            <input type="radio" name="shipping" value="standard" checked style="display:none;">
                            <i class="fas fa-truck"></i> Standard (3-5 days) - Free
                        </label>
                        <label class="method-option" onclick="selectShipping(this)">
                            <input type="radio" name="shipping" value="express" style="display:none;">
                            <i class="fas fa-rocket"></i> Express (1-2 days) - $9.99
                        </label>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="section">
                    <h3>Payment Method</h3>
                    <div class="payment-method">
                        <label class="method-option selected" onclick="selectPayment(this)">
                            <input type="radio" name="payment" value="card" checked style="display:none;">
                            <i class="fas fa-credit-card"></i> Credit/Debit Card
                        </label>
                        <label class="method-option" onclick="selectPayment(this)">
                            <input type="radio" name="payment" value="mobile" style="display:none;">
                            <i class="fas fa-mobile-alt"></i> Mobile Banking
                        </label>
                        <label class="method-option" onclick="selectPayment(this)">
                            <input type="radio" name="payment" value="paypal" style="display:none;">
                            <i class="fab fa-paypal"></i> PayPal
                        </label>
                    </div>
                </div>

                <!-- Terms Checkbox -->
                <div class="terms">
                    <label>
                        <input type="checkbox" name="terms" required> I agree to the <a href="#">Terms and Conditions</a>
                    </label>
                </div>

                <!-- Hidden field for total -->
                <input type="hidden" name="total" value="<?php echo $total; ?>">

                <!-- Confirm Order Button -->
                <button type="submit" class="confirm-btn">Confirm Order</button>
            </form>
        </div>

        <!-- Order Summary Sidebar -->
        <div class="order-summary">
            <h3>Your Order</h3>
            <?php foreach ($items as $item): ?>
            <div style="display:flex; justify-content:space-between; margin:10px 0;">
                <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            <hr>
            <div style="display:flex; justify-content:space-between; margin:15px 0;">
                <span>Subtotal</span>
                <span>$<?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; margin:15px 0;">
                <span>Shipping</span>
                <span id="shipping-cost">$0.00</span>
            </div>
            <hr>
            <div style="display:flex; justify-content:space-between; font-weight:bold; font-size:20px; margin-top:15px;">
                <span>Total</span>
                <span id="total-amount">$<?php echo number_format($total, 2); ?></span>
            </div>
        </div>
    </div>

    <script>
        // Address selection
        function selectAddress(element, id) {
            document.querySelectorAll('.address-card').forEach(card => card.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
        }

        // Show new address form
        function showAddAddressForm() {
            document.getElementById('new-address-form').style.display = 'block';
        }

        // Shipping method selection
        function selectShipping(element) {
            document.querySelectorAll('.shipping-method .method-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
            
            // Update shipping cost and total
            let shippingCost = 0;
            if (element.querySelector('input').value === 'express') {
                shippingCost = 9.99;
            }
            document.getElementById('shipping-cost').innerText = '$' + shippingCost.toFixed(2);
            
            let subtotal = <?php echo $subtotal; ?>;
            let total = subtotal + shippingCost;
            document.getElementById('total-amount').innerText = '$' + total.toFixed(2);
            document.querySelector('input[name="total"]').value = total;
        }

        // Payment method selection
        function selectPayment(element) {
            document.querySelectorAll('.payment-method .method-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
        }
    </script>
</body>
</html>