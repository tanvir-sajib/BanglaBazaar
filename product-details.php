<?php
require_once 'config.php';
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch product details
$product = null;
if ($product_id > 0) {
    $result = $db->query("SELECT * FROM products WHERE id = $product_id");
    $product = $result->fetch_assoc();
}
if (!$product) {
    header('Location: product-listing.php');
    exit;
}

// Fetch product reviews
$reviews = $db->query("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = $product_id ORDER BY r.created_at DESC LIMIT 5");

// Fetch related products (same category)
$related = $db->query("SELECT * FROM products WHERE category_id = {$product['category_id']} AND id != $product_id LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .product-details-container { display:flex; max-width:1200px; margin:30px auto; gap:40px; }
        .gallery { flex:1; }
        .main-image { width:100%; border:1px solid #ddd; padding:10px; border-radius:8px; }
        .main-image img { width:100%; height:auto; cursor:zoom-in; transition:transform 0.2s; }
        .thumbnail-list { display:flex; gap:10px; margin-top:10px; }
        .thumbnail { width:80px; height:80px; object-fit:cover; cursor:pointer; border:1px solid #ddd; border-radius:5px; }
        .product-info { flex:1; }
        .product-title { font-size:24px; margin-bottom:10px; }
        .rating { color:#f39c12; margin-bottom:10px; }
        .price { font-size:28px; color:#e74c3c; margin-bottom:10px; }
        .discount-badge { background:#27ae60; color:#fff; padding:5px 10px; border-radius:5px; font-size:14px; }
        .variant-selector { margin:20px 0; }
        .variant-selector label { display:block; margin-bottom:5px; font-weight:bold; }
        .variant-options { display:flex; gap:10px; }
        .variant-option { padding:8px 15px; border:1px solid #ddd; border-radius:5px; cursor:pointer; }
        .variant-option.selected { background:#3498db; color:#fff; border-color:#3498db; }
        .quantity { display:flex; align-items:center; gap:10px; margin:20px 0; }
        .quantity input { width:60px; padding:8px; text-align:center; }
        .btn { padding:12px 25px; border:none; border-radius:5px; cursor:pointer; font-size:16px; }
        .btn-primary { background:#3498db; color:#fff; }
        .btn-success { background:#27ae60; color:#fff; }
        .delivery-info { background:#f8f9fa; padding:15px; border-radius:8px; margin:20px 0; }
        .tabs { display:flex; border-bottom:1px solid #ddd; margin-top:40px; }
        .tab { padding:10px 20px; cursor:pointer; }
        .tab.active { border-bottom:2px solid #3498db; font-weight:bold; }
        .tab-content { padding:20px; border:1px solid #ddd; border-top:none; border-radius:0 0 8px 8px; }
        .review-item { margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:15px; }
        .related-products { margin-top:50px; }
        .related-carousel { display:flex; gap:20px; overflow-x:auto; padding:20px 0; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="product-details-container">
        <!-- Image Gallery -->
        <div class="gallery">
            <div class="main-image">
                <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" id="zoom-image">
            </div>
            <div class="thumbnail-list">
                <img src="images/<?php echo htmlspecialchars($product['image']); ?>" class="thumbnail" onclick="changeImage('images/<?php echo $product['image']; ?>')">
                <!-- Additional thumbnails could be stored in a separate table -->
            </div>
        </div>

        <!-- Product Info -->
        <div class="product-info">
            <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
            <div class="rating">
                ★★★★☆ (<?php echo $reviews->num_rows; ?> reviews)
            </div>
            <div class="price">
                $<?php echo number_format($product['price'], 2); ?>
                <span class="discount-badge">-20%</span>
            </div>
            
            <!-- Variant Selector (static for demo) -->
            <div class="variant-selector">
                <label>Color</label>
                <div class="variant-options">
                    <span class="variant-option selected">Black</span>
                    <span class="variant-option">White</span>
                    <span class="variant-option">Blue</span>
                </div>
            </div>
            <div class="variant-selector">
                <label>Storage</label>
                <div class="variant-options">
                    <span class="variant-option selected">64GB</span>
                    <span class="variant-option">128GB</span>
                </div>
            </div>

            <!-- Quantity Selector -->
            <div class="quantity">
                <label>Quantity:</label>
                <button onclick="updateQty(-1)">-</button>
                <input type="number" id="quantity" value="1" min="1" readonly>
                <button onclick="updateQty(1)">+</button>
            </div>

            <!-- Buttons -->
            <div style="display:flex; gap:15px;">
                <button class="btn btn-primary" onclick="addToCart(<?php echo $product['id']; ?>)"><i class="fas fa-shopping-cart"></i> Add to Cart</button>
                <button class="btn btn-success" onclick="buyNow(<?php echo $product['id']; ?>)">Buy Now</button>
                <button class="btn" onclick="addToWishlist(<?php echo $product['id']; ?>)"><i class="fas fa-heart"></i> Wishlist</button>
            </div>

            <!-- Delivery Info -->
            <div class="delivery-info">
                <p><i class="fas fa-truck"></i> Free delivery on orders over $50</p>
                <p><i class="fas fa-undo"></i> 30-day returns</p>
                <p><i class="fas fa-shield-alt"></i> 1 year warranty</p>
            </div>
        </div>
    </div>

    <!-- Product Description Tabs -->
    <div style="max-width:1200px; margin:0 auto;">
        <div class="tabs">
            <div class="tab active" onclick="showTab('description')">Description</div>
            <div class="tab" onclick="showTab('specifications')">Specifications</div>
            <div class="tab" onclick="showTab('reviews')">Reviews (<?php echo $reviews->num_rows; ?>)</div>
        </div>
        <div id="description" class="tab-content">
            <p><?php echo nl2br(htmlspecialchars($product['description'] ?? 'No description available.')); ?></p>
        </div>
        <div id="specifications" class="tab-content" style="display:none;">
            <ul>
                <li>Brand: Example</li>
                <li>Model: 2025</li>
                <li>Warranty: 1 Year</li>
            </ul>
        </div>
        <div id="reviews" class="tab-content" style="display:none;">
            <?php if ($reviews->num_rows > 0): ?>
                <?php while($review = $reviews->fetch_assoc()): ?>
                <div class="review-item">
                    <strong><?php echo htmlspecialchars($review['name']); ?></strong> 
                    <span style="color:#f39c12;"><?php echo str_repeat('★', $review['rating']); ?></span>
                    <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    <small><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No reviews yet. Be the first to review!</p>
            <?php endif; ?>
            <a href="reviews-ratings.php?product_id=<?php echo $product_id; ?>" class="btn">Write a Review</a>
        </div>
    </div>

    <!-- Related Products Slider -->
    <div class="related-products" style="max-width:1200px; margin:50px auto;">
        <h3>Related Products</h3>
        <div class="related-carousel">
            <?php if ($related->num_rows > 0): ?>
                <?php while($rel = $related->fetch_assoc()): ?>
                <div class="product-card" style="min-width:200px; background:#fff; padding:15px; border-radius:8px;">
                    <a href="product-details.php?id=<?php echo $rel['id']; ?>">
                        <img src="images/<?php echo htmlspecialchars($rel['image']); ?>" alt="" style="width:100%; height:120px; object-fit:contain;">
                        <h4><?php echo htmlspecialchars($rel['name']); ?></h4>
                    </a>
                    <p class="price">$<?php echo $rel['price']; ?></p>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No related products.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function changeImage(src) {
            document.getElementById('zoom-image').src = src;
        }

        // Zoom on hover
        document.getElementById('zoom-image').addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.5)';
        });
        document.getElementById('zoom-image').addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });

        // Quantity buttons
        function updateQty(delta) {
            let qty = document.getElementById('quantity');
            let newVal = parseInt(qty.value) + delta;
            if (newVal >= 1) qty.value = newVal;
        }

        // Tab switching
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(t => t.style.display = 'none');
            document.getElementById(tabName).style.display = 'block';
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
        }

        // Add to cart AJAX
        function addToCart(productId) {
            let qty = document.getElementById('quantity').value;
            fetch('cart-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=' + qty
            })
            .then(response => response.text())
            .then(count => {
                document.querySelector('.cart-count').textContent = count;
                alert('Product added to cart!');
            });
        }

        function buyNow(productId) {
            addToCart(productId);
            setTimeout(() => { window.location.href = 'checkout.php'; }, 500);
        }

        function addToWishlist(productId) {
            fetch('wishlist-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId
            })
            .then(response => response.text())
            .then(count => {
                document.querySelector('.wishlist-count').textContent = count;
                alert('Added to wishlist!');
            });
        }
    </script>
</body>
</html>