<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    header('Location: authentication.php'); exit;
}

$user_id = (int)$_SESSION['user_id'];

// Remove item - CSRF protected
if (isset($_GET['remove']) && isset($_GET['csrf']) && hash_equals($_SESSION['csrf_token'], $_GET['csrf'])) {
    $cart_id = (int)$_GET['remove'];
    $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $cart_id, $user_id);
    $stmt->execute();
    header('Location: cart.php'); exit;
}

// Update quantity (AJAX POST) - CSRF protected
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    verify_csrf($_POST['csrf_token'] ?? '');
    $cart_id  = (int)$_POST['cart_id'];
    $quantity = (int)$_POST['quantity'];
    if ($quantity > 0 && $quantity <= 999) {
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param('iii', $quantity, $cart_id, $user_id);
        $stmt->execute();
    }
    // Return updated total
    $r = $db->prepare("SELECT SUM(quantity) as t FROM cart WHERE user_id = ?");
    $r->bind_param('i', $user_id);
    $r->execute();
    echo $r->get_result()->fetch_assoc()['t'] ?? 0;
    exit;
}

// Fetch cart items with prepared statement
$stmt = $db->prepare("
    SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.image, p.stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

$subtotal = 0; $items = [];
while ($row = $cart_result->fetch_assoc()) {
    $subtotal += $row['price'] * $row['quantity'];
    $items[] = $row;
}
$shipping = 60.00;
$total = $subtotal + $shipping;
$csrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart — BanglaBazaar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background:#f8fafc; font-family: Arial, sans-serif; margin:0; }
        .cart-container { display:flex; max-width:1200px; margin:30px auto; gap:30px; padding:0 20px; }
        .cart-items { flex:2; }
        .cart-summary { flex:1; background:#fff; padding:24px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06); height:fit-content; }
        .cart-item { display:flex; align-items:center; background:#fff; padding:16px; margin-bottom:15px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06); gap:16px; }
        .cart-item img { width:80px; height:80px; object-fit:cover; border-radius:8px; }
        .item-details { flex:2; }
        .item-details h4 { margin:0 0 4px; font-size:15px; }
        .item-price { font-weight:bold; font-size:16px; color:#6366f1; min-width:80px; text-align:right; }
        .quantity-update { display:flex; align-items:center; gap:8px; }
        .quantity-update button { width:32px; height:32px; border:1.5px solid #e2e8f0; background:#f8fafc; border-radius:8px; cursor:pointer; font-size:16px; font-weight:700; }
        .quantity-update button:hover { background:#6366f1; color:#fff; border-color:#6366f1; }
        .quantity-update input { width:48px; text-align:center; padding:5px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:14px; }
        .remove-item { color:#ef4444; cursor:pointer; padding:8px; border-radius:8px; transition:background .2s; }
        .remove-item:hover { background:#fee2e2; }
        .out-of-stock { color:#ef4444; font-size:12px; font-weight:600; }
        .coupon { display:flex; margin-top:16px; gap:8px; }
        .coupon input { flex:1; padding:10px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:14px; outline:none; }
        .coupon input:focus { border-color:#6366f1; }
        .coupon button { padding:10px 18px; background:#6366f1; color:#fff; border:none; border-radius:8px; cursor:pointer; font-weight:700; }
        .checkout-btn { width:100%; padding:14px; background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; border:none; border-radius:10px; font-size:16px; font-weight:700; cursor:pointer; margin-top:16px; }
        .checkout-btn:hover { opacity:.9; }
        .empty-cart { text-align:center; padding:60px 20px; background:#fff; border-radius:12px; }
        .row { display:flex; justify-content:space-between; margin:12px 0; font-size:14px; }
        .row.total { font-size:20px; font-weight:800; color:#0f172a; }
        h2 { margin:0 0 20px; font-size:22px; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="cart-container">
        <div class="cart-items">
            <h2>Your Cart (<?php echo count($items); ?> items)</h2>
            <?php if (count($items) > 0): ?>
                <?php foreach ($items as $item): ?>
                <div class="cart-item" id="cart-item-<?php echo $item['id']; ?>">
                    <img src="uploads/products/<?php echo htmlspecialchars($item['image']); ?>"
                         onerror="this.src='https://via.placeholder.com/80x80?text=Product'"
                         alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <div class="item-details">
                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                        <?php if ($item['quantity'] > $item['stock']): ?>
                            <div class="out-of-stock">⚠ Only <?php echo $item['stock']; ?> in stock</div>
                        <?php endif; ?>
                    </div>
                    <div class="quantity-update">
                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">−</button>
                        <input type="text" id="qty-<?php echo $item['id']; ?>" value="<?php echo $item['quantity']; ?>" readonly>
                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, 1, <?php echo $item['stock']; ?>)">+</button>
                    </div>
                    <div class="item-price">৳<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                    <a href="cart.php?remove=<?php echo $item['id']; ?>&csrf=<?php echo $csrf; ?>"
                       class="remove-item" onclick="return confirm('Remove this item?')" title="Remove">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart fa-4x" style="color:#e2e8f0; margin-bottom:16px; display:block;"></i>
                    <h3>Your cart is empty</h3>
                    <p style="color:#94a3b8; margin:8px 0 24px;">Add some products to get started!</p>
                    <a href="product-listing.php" style="display:inline-block; padding:12px 24px; background:#6366f1; color:#fff; border-radius:10px; text-decoration:none; font-weight:700;">Continue Shopping</a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (count($items) > 0): ?>
        <div class="cart-summary">
            <h3 style="margin:0 0 20px;">Order Summary</h3>
            <div class="row"><span>Subtotal</span><span>৳<?php echo number_format($subtotal, 2); ?></span></div>
            <div class="row"><span>Shipping</span><span>৳<?php echo number_format($shipping, 2); ?></span></div>
            <hr style="border:none; border-top:1px solid #f1f5f9; margin:12px 0;">
            <div class="row total"><span>Total</span><span id="cart-total">৳<?php echo number_format($total, 2); ?></span></div>
            <div class="coupon">
                <input type="text" placeholder="Coupon code" id="couponCode">
                <button onclick="applyCoupon()">Apply</button>
            </div>
            <p id="coupon-msg" style="font-size:13px; margin-top:8px; color:#6366f1;"></p>
            <p style="font-size:13px; color:#94a3b8; margin-top:12px;"><i class="fas fa-clock"></i> Estimated delivery: 3-5 business days</p>
            <button class="checkout-btn" onclick="location.href='checkout.php'">
                <i class="fas fa-lock"></i> Proceed to Checkout
            </button>
        </div>
        <?php endif; ?>
    </div>

    <script>
        const CSRF = '<?php echo $csrf; ?>';

        function updateQuantity(cartId, delta, maxStock) {
            let input = document.getElementById('qty-' + cartId);
            let newQty = parseInt(input.value) + delta;
            if (newQty < 1) return;
            if (maxStock && newQty > maxStock) {
                alert('Only ' + maxStock + ' units available.');
                return;
            }
            input.value = newQty;
            fetch('cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'update=1&cart_id=' + cartId + '&quantity=' + newQty + '&csrf_token=' + CSRF
            }).then(() => location.reload());
        }

        function applyCoupon() {
            const code = document.getElementById('couponCode').value.trim();
            if (!code) return;
            fetch('apply-coupon.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'coupon_code=' + encodeURIComponent(code) + '&csrf_token=' + CSRF
            })
            .then(r => r.json())
            .then(data => {
                document.getElementById('coupon-msg').textContent = data.message;
                if (data.success) {
                    document.getElementById('cart-total').textContent = '৳' + data.new_total;
                }
            });
        }
    </script>
</body>
</html>