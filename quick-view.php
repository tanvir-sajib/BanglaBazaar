<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id == 0) {
    echo '<p>Product not found.</p>';
    exit;
}

$product = $db->query("SELECT * FROM products WHERE id = $id")->fetch_assoc();
if (!$product) {
    echo '<p>Product not found.</p>';
    exit;
}
?>
<div style="display:flex; gap:20px;">
    <div style="flex:1;">
        <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="" style="width:100%; max-height:250px; object-fit:contain;">
    </div>
    <div style="flex:2;">
        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
        <p style="color:#e74c3c; font-size:24px;">$<?php echo number_format($product['price'], 2); ?></p>
        <p><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 100)) . '...'; ?></p>
        <div style="margin-top:20px;">
            <button class="btn" onclick="addToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
            <a href="product-details.php?id=<?php echo $product['id']; ?>" style="margin-left:10px;">View Details</a>
        </div>
    </div>
</div>