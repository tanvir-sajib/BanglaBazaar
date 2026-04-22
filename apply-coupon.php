<?php
// ============================================================
// FILE: BanglaBazaar (UI)/apply-coupon.php  (NEW FILE)
// Called via AJAX from checkout page to validate coupon
// ============================================================
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$code     = sanitize_input($_POST['code'] ?? '');
$subtotal = (float)($_POST['subtotal'] ?? 0);

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Enter a coupon code.']);
    exit();
}

$res = mysqli_query($conn,
    "SELECT * FROM coupons
     WHERE code='$code' AND is_active=1
       AND (expires_at IS NULL OR expires_at >= CURDATE())
       AND used_count < max_uses LIMIT 1");

if (mysqli_num_rows($res) === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon.']);
    exit();
}

$coupon = mysqli_fetch_assoc($res);

if ($subtotal < $coupon['min_order_amount']) {
    echo json_encode([
        'success'  => false,
        'message'  => "Min order ৳{$coupon['min_order_amount']} required for this coupon."
    ]);
    exit();
}

$discount = $coupon['discount_type'] === 'percent'
    ? round($subtotal * $coupon['discount_value'] / 100, 2)
    : $coupon['discount_value'];

echo json_encode([
    'success'  => true,
    'message'  => "Coupon applied! You save ৳" . number_format($discount, 2),
    'discount' => $discount,
    'type'     => $coupon['discount_type'],
    'value'    => $coupon['discount_value']
]);