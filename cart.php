<?php
require_once 'config.php';

// Ensure user is logged in or use session
if (!isset($_SESSION['user_id'])) {
    // For guest, we can store cart in session array
    // For simplicity, we'll require login for cart functionality
    header('Location: authentication.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle remove item
if (isset($_GET['remove'])) {
    $cart_id = (int)$_GET['remove'];
    $db->query("DELETE FROM cart WHERE id = $cart_id AND user_id = $user_id");
    header('Location: cart.php');
    exit;
}

// Handle update quantity (AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $cart_id = (int)$_POST['cart_id'];
    $quantity = (int)$_POST['quantity'];
    if ($quantity > 0) {
        $db->query("UPDATE cart SET quantity = $quantity WHERE id = $cart_id AND user_id = $user_id");
    }
    exit;
}

// Fetch cart items
$cart_query = "
    SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.image 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = $user_id
";
$cart_items = $db->query($cart_query);

// Calculate totals
$subtotal = 0;
$items = [];
while ($row = $cart_items->fetch_assoc()) {
    $subtotal += $row['price'] * $row['quantity'];
    $items[] = $row;
}
$shipping = 0; // Free shipping
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .cart-container { display:flex; max-width:1200px; margin:30px auto; gap:30px; }
        .cart-items { flex:2; }
        .cart-summary { flex:1; background:#f8f9fa; padding:20px; border-radius:8px; height:fit-content; }
        .cart-item { display:flex; align-items:center; background:#fff; padding:15px; margin-bottom:15px; border-radius:8px; }
        .cart-item img { width:80px; height:80px; object-fit:contain; margin-right:20px; }
        .item-details { flex:2; }
        .item-price { font-weight:bold; margin-right:20px; }
        .quantity-update { display:flex; align-items:center; gap:10px; }
        .quantity-update input { width:50px; text-align:center; padding:5px; }
        .remove-item { color:#e74c3c; cursor:pointer; margin-left:20px; }
        .coupon { display:flex; margin-top:20px; }
        .coupon input { flex:1; padding:10px; border:1px solid #ddd; border-radius:5px 0 0 5px; }
        .coupon button { padding:10px 20px; background:#3498db; color:#fff; border:none; border-radius:0 5px 5px 0; cursor:pointer; }
        .checkout-btn { width:100%; padding:15px; background:#27ae60; color:#fff; border:none; border-radius:5px; font-size:18px; cursor:pointer; margin-top:20px; }
        .delivery-estimate { margin-top:15px; font-size:14px; color:#7f8c8d; }
        .empty-cart { text-align:center; padding:50px; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="cart-container">
        <div class="cart-items">
            <h2>Your Cart</h2>
            <?php if (count($items) > 0): ?>
                <?php foreach ($items as $item): ?>
                <div class="cart-item" id="cart-item-<?php echo $item['id']; ?>">
                    <img src="images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <div class="item-details">
                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                    </div>
                    <div class="item-price">$<?php echo number_format($item['price'], 2); ?></div>
                    <div class="quantity-update">
                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                        <input type="text" id="qty-<?php echo $item['id']; ?>" value="<?php echo $item['quantity']; ?>" readonly>
                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                    </div>
                    <div class="remove-item" onclick="removeItem(<?php echo $item['id']; ?>)"><i class="fas fa-trash"></i></div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart fa-4x" style="color:#ccc;"></i>
                    <h3>Your cart is empty</h3>
                    <a href="product-listing.php" class="btn" style="margin-top:20px;">Continue Shopping</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="cart-summary">
            <h3>Order Summary</h3>
            <div style="display:flex; justify-content:space-between; margin:15px 0;">
                <span>Subtotal</span>
                <span>$<?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; margin:15px 0;">
                <span>Shipping</span>
                <span>Free</span>
            </div>
            <hr>
            <div style="display:flex; justify-content:space-between; margin:15px 0; font-size:20px; font-weight:bold;">
                <span>Total</span>
                <span>$<?php echo number_format($total, 2); ?></span>
            </div>
            <div class="coupon">
                <input type="text" placeholder="Coupon code" id="couponCode">
                <button onclick="applyCoupon()">Apply</button>
            </div>
            <div class="delivery-estimate">
                <i class="fas fa-clock"></i> Estimated delivery: 3-5 business days
            </div>
            <?php if (count($items) > 0): ?>
            <button class="checkout-btn" onclick="location.href='checkout.php';">Proceed to Checkout</button>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function updateQuantity(cartId, delta) {
            let input = document.getElementById('qty-' + cartId);
            let newQty = parseInt(input.value) + delta;
            if (newQty >= 1) {
                input.value = newQty;
                // AJAX update
                fetch('cart.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'update=1&cart_id=' + cartId + '&quantity=' + newQty
                }).then(() => {
                    location.reload(); // Reload to recalc total
                });
            }
        }

        function removeItem(cartId) {
            if (confirm('Remove this item from cart?')) {
                window.location.href = 'cart.php?remove=' + cartId;
            }
        }

        function applyCoupon() {
            alert('Coupon functionality coming soon!');
        }
    </script>
</body>
</html>