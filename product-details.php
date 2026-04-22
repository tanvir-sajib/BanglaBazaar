<?php
require_once 'config.php';

$product_id = (int)($_GET['id'] ?? 0);
if ($product_id <= 0) { header('Location: product-listing.php'); exit; }

// Prepared statement - safe from SQL injection
$stmt = $db->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? LIMIT 1");
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) { header('Location: product-listing.php'); exit; }

// Reviews
$rstmt = $db->prepare("SELECT r.*, u.name as reviewer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC LIMIT 10");
$rstmt->bind_param('i', $product_id);
$rstmt->execute();
$reviews = $rstmt->get_result();

// Average rating
$avgstmt = $db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews WHERE product_id = ?");
$avgstmt->bind_param('i', $product_id);
$avgstmt->execute();
$rating_data = $avgstmt->get_result()->fetch_assoc();
$avg_rating  = round($rating_data['avg_rating'] ?? 0, 1);
$total_reviews = (int)($rating_data['total'] ?? 0);

// Related products
$cat_id = (int)($product['category_id'] ?? 0);
$relstmt = $db->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND (visibility = 1 OR visibility IS NULL) LIMIT 6");
$relstmt->bind_param('ii', $cat_id, $product_id);
$relstmt->execute();
$related = $relstmt->get_result();

// Discount calculation
$discount  = (int)($product['discount'] ?? 0);
$orig_price = $product['price'];
$final_price = $discount > 0 ? $orig_price * (1 - $discount / 100) : $orig_price;
$in_stock  = (int)($product['stock'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> — BanglaBazaar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background:#f8fafc; font-family:Arial,sans-serif; margin:0; color:#0f172a; }
        .container { max-width:1200px; margin:30px auto; padding:0 20px; }
        .product-details-container { display:flex; gap:40px; background:#fff; padding:30px; border-radius:14px; box-shadow:0 2px 12px rgba(0,0,0,0.07); }
        .gallery { flex:1; }
        .main-image { width:100%; border:1px solid #f1f5f9; border-radius:12px; overflow:hidden; background:#f8fafc; display:flex; align-items:center; justify-content:center; min-height:300px; }
        .main-image img { width:100%; max-height:400px; object-fit:contain; transition:transform 0.3s; }
        .main-image img:hover { transform:scale(1.08); cursor:zoom-in; }
        .product-info { flex:1; }
        .breadcrumb { font-size:13px; color:#94a3b8; margin-bottom:12px; }
        .breadcrumb a { color:#6366f1; text-decoration:none; }
        .product-title { font-size:24px; font-weight:800; margin-bottom:10px; }
        .rating { color:#f59e0b; margin-bottom:10px; font-size:14px; }
        .price-block { margin-bottom:16px; }
        .final-price { font-size:30px; font-weight:800; color:#6366f1; }
        .orig-price { font-size:18px; color:#94a3b8; text-decoration:line-through; margin-left:10px; }
        .discount-badge { background:#ef4444; color:#fff; padding:3px 10px; border-radius:20px; font-size:13px; font-weight:700; margin-left:10px; }
        .stock-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:13px; font-weight:600; margin-bottom:16px; }
        .in-stock { background:#d1fae5; color:#065f46; }
        .out-stock { background:#fee2e2; color:#991b1b; }
        .quantity { display:flex; align-items:center; gap:10px; margin:16px 0; }
        .quantity button { width:36px; height:36px; border:1.5px solid #e2e8f0; background:#f8fafc; border-radius:8px; cursor:pointer; font-size:18px; font-weight:700; }
        .quantity button:hover { background:#6366f1; color:#fff; border-color:#6366f1; }
        .quantity input { width:60px; padding:8px; text-align:center; border:1.5px solid #e2e8f0; border-radius:8px; font-size:15px; }
        .btn-group { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px; }
        .btn { padding:12px 22px; border:none; border-radius:10px; cursor:pointer; font-size:15px; font-weight:700; transition:opacity .2s; }
        .btn-cart { background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; flex:1; }
        .btn-buy { background:#0f172a; color:#fff; flex:1; }
        .btn-wish { background:#f8fafc; color:#ef4444; border:1.5px solid #fee2e2; }
        .btn:hover { opacity:.88; }
        .delivery-info { background:#f8fafc; padding:16px; border-radius:10px; font-size:14px; color:#475569; }
        .delivery-info p { margin:6px 0; }
        .tabs { display:flex; border-bottom:2px solid #f1f5f9; margin-top:36px; }
        .tab { padding:12px 22px; cursor:pointer; font-weight:600; color:#94a3b8; border-bottom:2px solid transparent; margin-bottom:-2px; }
        .tab.active { color:#6366f1; border-bottom-color:#6366f1; }
        .tab-content { display:none; padding:24px; background:#fff; border:1px solid #f1f5f9; border-top:none; border-radius:0 0 10px 10px; }
        .tab-content.active { display:block; }
        .review-item { margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid #f1f5f9; }
        .stars { color:#f59e0b; }
        .related-carousel { display:flex; gap:16px; overflow-x:auto; padding:16px 0; }
        .related-card { min-width:180px; background:#fff; border-radius:12px; padding:14px; border:1px solid #f1f5f9; text-align:center; text-decoration:none; color:#0f172a; }
        .related-card img { width:100%; height:100px; object-fit:contain; }
        .related-card h4 { font-size:13px; margin:8px 0 4px; }
        .related-card .price { color:#6366f1; font-weight:700; font-size:15px; }
        #add-to-cart-msg { display:none; background:#d1fae5; color:#065f46; padding:10px 16px; border-radius:8px; margin-top:12px; font-size:14px; font-weight:600; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb" style="margin-bottom:16px;">
            <a href="homepage.php">Home</a> &rsaquo;
            <a href="product-listing.php?category=<?php echo $cat_id; ?>"><?php echo htmlspecialchars($product['category_name'] ?? 'Products'); ?></a> &rsaquo;
            <?php echo htmlspecialchars($product['name']); ?>
        </div>

        <div class="product-details-container">
            <!-- Image Gallery -->
            <div class="gallery">
                <div class="main-image">
                    <?php $img_path = 'uploads/products/' . htmlspecialchars($product['image'] ?? ''); ?>
                    <img src="<?php echo !empty($product['image']) ? $img_path : 'https://via.placeholder.com/400x400?text=No+Image'; ?>"
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         id="main-img"
                         onerror="this.src='https://via.placeholder.com/400x400?text=No+Image'">
                </div>
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>

                <div class="rating">
                    <?php for($i=1;$i<=5;$i++) echo $i <= round($avg_rating) ? '★' : '☆'; ?>
                    <span style="color:#64748b">(<?php echo $total_reviews; ?> reviews) | <?php echo $avg_rating ?: 'No ratings yet'; ?></span>
                </div>

                <div class="price-block">
                    <span class="final-price">৳<?php echo number_format($final_price, 2); ?></span>
                    <?php if ($discount > 0): ?>
                        <span class="orig-price">৳<?php echo number_format($orig_price, 2); ?></span>
                        <span class="discount-badge">-<?php echo $discount; ?>%</span>
                    <?php endif; ?>
                </div>

                <span class="stock-badge <?php echo $in_stock > 0 ? 'in-stock' : 'out-stock'; ?>">
                    <?php echo $in_stock > 0 ? ($in_stock < 10 ? "Only $in_stock left!" : "In Stock ✓") : "Out of Stock"; ?>
                </span>

                <?php if ($in_stock > 0): ?>
                <div class="quantity">
                    <label style="font-weight:600;">Quantity:</label>
                    <button onclick="updateQty(-1)">−</button>
                    <input type="number" id="quantity" value="1" min="1" max="<?php echo $in_stock; ?>" readonly>
                    <button onclick="updateQty(1)">+</button>
                </div>
                <div class="btn-group">
                    <button class="btn btn-cart" onclick="addToCart(<?php echo $product['id']; ?>)">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                    <button class="btn btn-buy" onclick="buyNow(<?php echo $product['id']; ?>)">Buy Now</button>
                    <button class="btn btn-wish" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                        <i class="fas fa-heart"></i>
                    </button>
                </div>
                <div id="add-to-cart-msg">✓ Added to cart!</div>
                <?php else: ?>
                    <div style="background:#fee2e2; color:#991b1b; padding:12px 16px; border-radius:10px; font-weight:600;">This product is currently out of stock.</div>
                <?php endif; ?>

                <div class="delivery-info" style="margin-top:16px;">
                    <p><i class="fas fa-truck" style="color:#6366f1;"></i> Delivery: 3-5 business days across Bangladesh</p>
                    <p><i class="fas fa-undo" style="color:#6366f1;"></i> 7-day return policy</p>
                    <p><i class="fas fa-shield-alt" style="color:#6366f1;"></i> Secure payment guaranteed</p>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs" style="margin-top:30px;">
            <div class="tab active" onclick="showTab('description', this)">Description</div>
            <div class="tab" onclick="showTab('reviews', this)">Reviews (<?php echo $total_reviews; ?>)</div>
        </div>
        <div id="description" class="tab-content active">
            <p><?php echo nl2br(htmlspecialchars($product['description'] ?? 'No description available.')); ?></p>
        </div>
        <div id="reviews" class="tab-content">
            <?php if ($reviews->num_rows > 0): ?>
                <?php while($review = $reviews->fetch_assoc()): ?>
                <div class="review-item">
                    <strong><?php echo htmlspecialchars($review['reviewer_name'] ?? 'User'); ?></strong>
                    <span class="stars"><?php echo str_repeat('★', (int)$review['rating']); echo str_repeat('☆', 5 - (int)$review['rating']); ?></span>
                    <p style="margin:6px 0; color:#475569;"><?php echo nl2br(htmlspecialchars($review['comment'] ?? '')); ?></p>
                    <small style="color:#94a3b8;"><?php echo date('d M Y', strtotime($review['created_at'])); ?></small>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color:#94a3b8;">No reviews yet. Be the first to review this product!</p>
            <?php endif; ?>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="reviews-ratings.php?product_id=<?php echo $product_id; ?>"
                   style="display:inline-block; margin-top:16px; padding:10px 20px; background:#6366f1; color:#fff; border-radius:8px; text-decoration:none; font-weight:700;">
                    Write a Review
                </a>
            <?php endif; ?>
        </div>

        <!-- Related Products -->
        <?php if ($related->num_rows > 0): ?>
        <div style="margin-top:40px;">
            <h3 style="margin-bottom:16px;">Related Products</h3>
            <div class="related-carousel">
                <?php while($rel = $related->fetch_assoc()): ?>
                <a href="product-details.php?id=<?php echo $rel['id']; ?>" class="related-card">
                    <img src="uploads/products/<?php echo htmlspecialchars($rel['image'] ?? ''); ?>"
                         onerror="this.src='https://via.placeholder.com/180x100?text=Product'"
                         alt="<?php echo htmlspecialchars($rel['name']); ?>">
                    <h4><?php echo htmlspecialchars($rel['name']); ?></h4>
                    <div class="price">৳<?php echo number_format($rel['price'], 2); ?></div>
                </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function updateQty(delta) {
            let input = document.getElementById('quantity');
            let max   = parseInt(input.max);
            let newVal = parseInt(input.value) + delta;
            if (newVal >= 1 && newVal <= max) input.value = newVal;
        }

        function showTab(tabName, el) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            el.classList.add('active');
        }

        function addToCart(productId) {
            let qty = document.getElementById('quantity').value;
            fetch('cart-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=' + qty
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) cartCount.textContent = data.count;
                    const msg = document.getElementById('add-to-cart-msg');
                    msg.style.display = 'block';
                    setTimeout(() => msg.style.display = 'none', 2500);
                } else {
                    alert(data.message || 'Could not add to cart.');
                }
            });
        }

        function buyNow(productId) {
            let qty = document.getElementById('quantity').value;
            fetch('cart-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=' + qty
            }).then(() => window.location.href = 'checkout.php');
        }

        function addToWishlist(productId) {
            fetch('wishlist-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId
            })
            .then(r => r.json())
            .then(data => alert(data.message || 'Added to wishlist!'));
        }
    </script>
</body>
</html>