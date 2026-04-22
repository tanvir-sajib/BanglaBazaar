<?php
require_once 'config.php';

header('Content-Type: application/json');

$product_id = (int)($_POST['product_id'] ?? 0);
$quantity   = max(1, (int)($_POST['quantity'] ?? 1));

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'count' => 0]);
    exit;
}

// Verify product exists and has stock
$stmt = $db->prepare("SELECT id, stock, visibility FROM products WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product || ($product['visibility'] ?? 1) == 0) {
    echo json_encode(['success' => false, 'count' => 0, 'message' => 'Product not found.']);
    exit;
}
if ($product['stock'] < $quantity) {
    echo json_encode(['success' => false, 'count' => 0, 'message' => 'Insufficient stock.']);
    exit;
}

if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];

    // Check existing cart item
    $chk = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $chk->bind_param('ii', $user_id, $product_id);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();

    if ($existing) {
        $new_qty = $existing['quantity'] + $quantity;
        if ($new_qty > $product['stock']) $new_qty = $product['stock'];
        $upd = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $upd->bind_param('ii', $new_qty, $existing['id']);
        $upd->execute();
    } else {
        $ins = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $ins->bind_param('iii', $user_id, $product_id, $quantity);
        $ins->execute();
    }

    $r = $db->prepare("SELECT SUM(quantity) as t FROM cart WHERE user_id = ?");
    $r->bind_param('i', $user_id);
    $r->execute();
    $count = (int)($r->get_result()->fetch_assoc()['t'] ?? 0);
} else {
    // Guest session cart
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $cur = $_SESSION['cart'][$product_id] ?? 0;
    $new = min($cur + $quantity, $product['stock']);
    $_SESSION['cart'][$product_id] = $new;
    $count = array_sum($_SESSION['cart']);
}

echo json_encode(['success' => true, 'count' => $count]);