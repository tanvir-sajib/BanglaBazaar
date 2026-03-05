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
    $db->query("DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id");
    $result = $db->query("SELECT COUNT(*) as total FROM wishlist WHERE user_id = $user_id");
    $count = $result->fetch_assoc()['total'];
    echo $count;
} else {
    if (isset($_SESSION['wishlist'])) {
        $key = array_search($product_id, $_SESSION['wishlist']);
        if ($key !== false) {
            unset($_SESSION['wishlist'][$key]);
        }
    }
    echo count($_SESSION['wishlist'] ?? []);
}
?>