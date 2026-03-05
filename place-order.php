<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $total = (float)$_POST['total'];
    $shipping_method = $_POST['shipping'] ?? 'standard';
    $payment_method = $_POST['payment'] ?? 'card';
    $address_id = $_POST['address_id'] ?? 1;

    // Begin transaction
    $db->begin_transaction();

    try {
        // Create order
        $stmt = $db->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param('id', $user_id, $total);
        $stmt->execute();
        $order_id = $db->insert_id;

        // Move cart items to order_items
        $cart = $db->query("SELECT product_id, quantity FROM cart WHERE user_id = $user_id");
        while ($item = $cart->fetch_assoc()) {
            $pid = $item['product_id'];
            $qty = $item['quantity'];
            $price = $db->query("SELECT price FROM products WHERE id = $pid")->fetch_assoc()['price'];
            $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('iiid', $order_id, $pid, $qty, $price);
            $stmt->execute();
        }

        // Clear cart
        $db->query("DELETE FROM cart WHERE user_id = $user_id");

        $db->commit();

        // Set pending order for payment page
        $_SESSION['pending_order'] = $order_id;
        $_SESSION['order_total'] = $total;
        header('Location: payment.php');
        exit;

    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['order_error'] = "Order could not be placed. Please try again.";
        header('Location: checkout.php');
        exit;
    }
}
?>