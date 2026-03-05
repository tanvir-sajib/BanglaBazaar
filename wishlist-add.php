<?php
session_start();
require_once 'config.php';

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($product_id == 0) {
    echo '0';
    exit;
}

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    // Ignore duplicate
    $db->query("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)");
    $result = $db->query("SELECT COUNT(*) as total FROM wishlist WHERE user_id = $user_id");
    $count = $result->fetch_assoc()['total'];
    echo $count;
} else {
    // Guest - session
    if (!isset($_SESSION['wishlist'])) {
        $_SESSION['wishlist'] = [];
    }
    if (!in_array($product_id, $_SESSION['wishlist'])) {
        $_SESSION['wishlist'][] = $product_id;
    }
    echo count($_SESSION['wishlist']);
}
?>