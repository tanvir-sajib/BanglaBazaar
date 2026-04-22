<?php
// ============================================================
// place-order.php - SECURED: prepared statements, stock lock,
// transaction-safe, CSRF protected, input validated
// ============================================================
require_once 'config.php';
require_once 'email_helper.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header("Location: authentication.php"); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php"); exit;
}

verify_csrf($_POST['csrf_token'] ?? '');

$user_id  = (int)$_SESSION['user_id'];
$address  = sanitize_input($_POST['address'] ?? '');
$city     = sanitize_input($_POST['city'] ?? '');
$phone    = sanitize_input($_POST['phone'] ?? '');
$payment  = sanitize_input($_POST['payment_method'] ?? 'cod');
$coupon_code = sanitize_input($_POST['coupon_code'] ?? '');
$errors   = [];

// Validate required fields
if (empty($address)) $errors[] = 'Delivery address is required.';
if (empty($city))    $errors[] = 'City is required.';
if (!preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) $errors[] = 'Valid phone number is required.';
$allowed_payments = ['cod', 'card', 'bkash', 'nagad', 'rocket'];
if (!in_array($payment, $allowed_payments)) $payment = 'cod';

if (!empty($errors)) {
    $_SESSION['order_errors'] = $errors;
    header("Location: checkout.php"); exit;
}

// Fetch cart with prepared statement
$stmt = $db->prepare(
    "SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.image
     FROM cart ci
     JOIN products p ON ci.product_id = p.id
     WHERE ci.user_id = ?"
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($cart_items)) {
    header("Location: cart.php"); exit;
}

// Validate stock
foreach ($cart_items as $item) {
    if ((int)$item['quantity'] > (int)$item['stock']) {
        $errors[] = "'{$item['name']}' only has {$item['stock']} units in stock. Please update your cart.";
    }
}
if (!empty($errors)) {
    $_SESSION['order_errors'] = $errors;
    header("Location: checkout.php"); exit;
}

// Calculate subtotal
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += (float)$item['price'] * (int)$item['quantity'];
}

// Apply coupon
$discount  = 0;
$coupon_id = null;
if ($coupon_code) {
    $cs = $db->prepare(
        "SELECT * FROM coupons
         WHERE code = ? AND is_active = 1
           AND (expires_at IS NULL OR expires_at >= CURDATE())
           AND used_count < max_uses
           AND min_order_amount <= ?
         LIMIT 1"
    );
    $cs->bind_param('sd', $coupon_code, $subtotal);
    $cs->execute();
    $coupon = $cs->get_result()->fetch_assoc();
    if ($coupon) {
        $coupon_id = $coupon['id'];
        $discount  = $coupon['discount_type'] === 'percent'
            ? round($subtotal * $coupon['discount_value'] / 100, 2)
            : (float)$coupon['discount_value'];
    }
}

$shipping         = 60.00; // flat BDT 60
$total            = max(0, $subtotal - $discount + $shipping);
$shipping_address = "$address, $city";

// USE DATABASE TRANSACTION for safety
$db->begin_transaction();
try {
    // Insert order
    $stmt = $db->prepare(
        "INSERT INTO orders
           (user_id, total_amount, shipping_address, phone, payment_method,
            payment_status, coupon_discount, shipping_cost, status, created_at)
         VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, 'processing', NOW())"
    );
    $stmt->bind_param('idsssd d', $user_id, $total, $shipping_address, $phone, $payment, $discount, $shipping);
    $stmt->execute();
    $order_id = $db->insert_id;

    // Insert order items & deduct stock (with lock)
    foreach ($cart_items as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['quantity'];
        $price = (float)$item['price'];

        $si = $db->prepare(
            "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)"
        );
        $si->bind_param('iiid', $order_id, $pid, $qty, $price);
        $si->execute();

        // Deduct with stock check (atomic)
        $su = $db->prepare(
            "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?"
        );
        $su->bind_param('iii', $qty, $pid, $qty);
        $su->execute();
        if ($su->affected_rows === 0) {
            throw new Exception("Stock changed for product: {$item['name']}");
        }
    }

    // Update coupon usage
    if ($coupon_id) {
        $cu = $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?");
        $cu->bind_param('i', $coupon_id);
        $cu->execute();
    }

    // Clear cart
    $dc = $db->prepare("DELETE FROM cart WHERE user_id = ?");
    $dc->bind_param('i', $user_id);
    $dc->execute();

    $db->commit();

    // Send confirmation email (non-blocking)
    $us = $db->prepare("SELECT name, email FROM users WHERE id = ? LIMIT 1");
    $us->bind_param('i', $user_id);
    $us->execute();
    $user = $us->get_result()->fetch_assoc();

    $email_items = array_map(fn($i) => [
        'name'  => $i['name'],
        'qty'   => $i['quantity'],
        'price' => number_format($i['price'] * $i['quantity'], 2)
    ], $cart_items);

    $html = order_confirmation_template(
        $user['name'], $order_id, $email_items,
        number_format($total, 2), $shipping_address
    );
    send_email($user['email'], "Order Confirmed! #$order_id — BanglaBazaar", $html);

    header("Location: order-confirmation.php?order_id=$order_id");
    exit;

} catch (Exception $e) {
    $db->rollback();
    error_log("Order failed: " . $e->getMessage());
    $_SESSION['order_errors'] = ['Order could not be completed. Please try again.'];
    header("Location: checkout.php"); exit;
}