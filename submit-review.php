<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5 || empty($comment)) {
        $_SESSION['review_error'] = "Please provide a rating and comment.";
        header("Location: reviews-ratings.php?product_id=$product_id");
        exit;
    }

    // Check if verified purchase
    $verified = 0;
    $check = $db->query("
        SELECT oi.id FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.user_id = $user_id AND oi.product_id = $product_id AND o.status = 'delivered'
    ");
    if ($check->num_rows > 0) {
        $verified = 1;
    }

    // Handle image uploads (simplified - save filenames comma separated)
    $images = '';
    if (!empty($_FILES['images']['name'][0])) {
        $uploaded = [];
        $target_dir = "uploads/reviews/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            $filename = time() . '_' . basename($_FILES['images']['name'][$key]);
            if (move_uploaded_file($tmp_name, $target_dir . $filename)) {
                $uploaded[] = $filename;
            }
        }
        $images = implode(',', $uploaded);
    }

    $stmt = $db->prepare("INSERT INTO reviews (product_id, user_id, rating, comment, images, verified_purchase) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iiissi', $product_id, $user_id, $rating, $comment, $images, $verified);
    $stmt->execute();

    header("Location: product-details.php?id=$product_id&review_submitted=1");
    exit;
}
?>