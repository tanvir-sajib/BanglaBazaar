<?php
session_start();
require_once 'config.php';

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if ($product_id == 0) {
    echo '0';
    exit;
}

if (isset($_SESSION['user_id'])) {
    // Logged in user - use database
    $user_id = $_SESSION['user_id'];
    $check = $db->query("SELECT id, quantity FROM cart WHERE user_id = $user_id AND product_id = $product_id");
    if ($check->num_rows > 0) {
        $row = $check->fetch_assoc();
        $new_qty = $row['quantity'] + $quantity;
        $db->query("UPDATE cart SET quantity = $new_qty WHERE id = {$row['id']}");
    } else {
        $db->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)");
    }
    // Return total cart count
    $result = $db->query("SELECT SUM(quantity) as total FROM cart WHERE user_id = $user_id");
    $count = $result->fetch_assoc()['total'];
    echo $count;
} else {
    // Guest - use session
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    $count = array_sum($_SESSION['cart']);
    echo $count;
}
?>