<?php
require_once 'config.php';

// Fetch banners from database
$banners = $db->query("SELECT * FROM banners WHERE status = 'Active' ORDER BY id ASC");
$banner_list = [];
while ($b = $banners->fetch_assoc()) {
    $banner_list[] = $b;
}

// Fetch featured products
$featured = $db->query("SELECT * FROM products WHERE featured = 1 OR featured IS NULL LIMIT 8");
// Fetch flash deals (products with discount - you need to add discount column or logic)
$flash_deals = $db->query("SELECT * FROM products WHERE price < 50 LIMIT 4");
// Fetch categories for grid
$categories = $db->query("SELECT * FROM categories LIMIT 6");
// Fetch trending products (most viewed - you need a views column or order by orders)
$trending = $db->query("SELECT * FROM products ORDER BY id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BanglaBazaar - Your Online Shopping Destination</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:Arial, sans-serif; background:#f5f5f5; }
        .container { max-width:1200px; margin:auto; padding:20px; }
        .hero-slider { position:relative; width:100%; height:400px; overflow:hidden; margin-bottom:30px; border-radius:8px; }
        .slides { display:flex; transition:transform 0.5s ease; height:100%; }
        .slide { min-width:100%; height:100%; background-size:cover; background-position:center; position:relative; }
        .slider-btn { position:absolute; top:50%; transform:translateY(-50%); background:rgba(0,0,0,0.5); color:#fff; padding:10px 15px; cursor:pointer; border-radius:5px; }
        .prev { left:10px; } .next { right:10px; }
        .product-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:20px; margin:20px 0; }
        .product-card { background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); text-align:center; transition:0.3s; }
        .product-card:hover { transform:translateY(-5px); box-shadow:0 5px 15px rgba(0,0,0,0.2); }
        .product-card img { max-width:100%; height:150px; object-fit:contain; }
        .product-card h4 { margin:10px 0; }
        .product-card .price { color:#e74c3c; font-weight:bold; font-size:18px; }
        .product-card button { background:#3498db; color:#fff; border:none; padding:10px 15px; border-radius:5px; cursor:pointer; margin-top:10px; }
        .flash-deals { background:#ffebcc; padding:20px; border-radius:8px; margin-bottom:30px; }
        .categories-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:15px; margin:30px 0; }
        .category-item { background:#fff; padding:20px; text-align:center; border-radius:8px; cursor:pointer; transition:0.3s; }
        .category-item:hover { background:#3498db; color:#fff; }
        .newsletter { background:#333; color:#fff; padding:40px; text-align:center; margin-top:40px; border-radius:8px; }
        .newsletter input { padding:12px; width:300px; border:none; border-radius:30px; margin-right:10px; }
        .newsletter button { padding:12px 30px; background:#e74c3c; color:#fff; border:none; border-radius:30px; cursor:pointer; }
        .carousel { display:flex; gap:20px; overflow-x:auto; padding:20px 0; }
        .carousel-item { min-width:200px; background:#fff; padding:15px; border-radius:8px; text-align:center; }
        .section-title { margin:30px 0 15px; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="container">
        <!-- Hero Banner Slider (dynamic from database) -->
        <div class="hero-slider">
            <div class="slides" id="slides">
                <?php if (count($banner_list) > 0): ?>
                    <?php foreach ($banner_list as $banner): ?>
                    <div class="slide" style="background-image:url('../FT_Project/uploads/banners/<?php echo htmlspecialchars($banner['image']); ?>'); background-size:cover; background-position:center;">
                        <?php if (!empty($banner['title'])): ?>
                        <div style="position:absolute; bottom:30px; left:30px; background:rgba(0,0,0,0.5); color:#fff; padding:15px 25px; border-radius:8px;">
                            <h2><?php echo htmlspecialchars($banner['title']); ?></h2>
                            <?php if (!empty($banner['description'])): ?>
                            <p><?php echo htmlspecialchars($banner['description']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($banner['link'])): ?>
                            <a href="<?php echo htmlspecialchars($banner['link']); ?>" style="color:#f39c12; text-decoration:none; font-weight:bold;">Shop Now →</a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="slide" style="background:#ddd; display:flex; align-items:center; justify-content:center;">
                        <p style="color:#888; font-size:18px;">No banners uploaded yet. Add banners from Admin Panel.</p>
                    </div>
                <?php endif; ?>
            </div>
            <span class="slider-btn prev" onclick="moveSlide(-1)">&#10094;</span>
            <span class="slider-btn next" onclick="moveSlide(1)">&#10095;</span>
        </div>

        <!-- Featured Products -->
        <h2 class="section-title">Featured Products</h2>
        <div class="product-grid">
            <?php if ($featured->num_rows > 0): ?>
                <?php while($product = $featured->fetch_assoc()): ?>
                <div class="product-card">
                    <img src="../FT_Project/uploads/products/<?php echo htmlspecialchars($product['image'] ?? ''); ?>" onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                    <div class="price">$<?php echo number_format($product['price'], 2); ?></div>
                    <button onclick="addToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No featured products available.</p>
            <?php endif; ?>
        </div>

        <!-- Flash Deals -->
        <section class="flash-deals">
            <h2 class="section-title">Flash Deals</h2>
            <div class="product-grid">
                <?php if ($flash_deals->num_rows > 0): ?>
                    <?php while($deal = $flash_deals->fetch_assoc()): ?>
                    <div class="product-card">
                        <img src="../FT_Project/uploads/products/<?php echo htmlspecialchars($deal['image'] ?? ''); ?>" onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'" alt="">
                        <h4><?php echo htmlspecialchars($deal['name']); ?></h4>
                        <div class="price">$<?php echo number_format($deal['price'], 2); ?></div>
                        <span style="background:#e74c3c; color:#fff; padding:3px 8px; border-radius:5px;">-20%</span>
                    </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Categories Grid -->
        <h2 class="section-title">Shop by Category</h2>
        <div class="categories-grid">
            <?php while($cat = $categories->fetch_assoc()): ?>
            <div class="category-item" onclick="location.href='product-listing.php?category=<?php echo $cat['id']; ?>'">
                <i class="fas fa-folder fa-3x"></i>
                <h4><?php echo htmlspecialchars($cat['name']); ?></h4>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Personalized Recommendations (based on user history - simplified) -->
        <h2 class="section-title">Recommended For You</h2>
        <div class="carousel">
            <?php
            $recs = $db->query("SELECT * FROM products ORDER BY RAND() LIMIT 6");
            while($rec = $recs->fetch_assoc()): ?>
            <div class="carousel-item">
                <img src="../FT_Project/uploads/products/<?php echo $rec['image'] ?? ''; ?>" onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'" alt="" style="width:100%; height:120px; object-fit:contain;">
                <h4><?php echo htmlspecialchars($rec['name']); ?></h4>
                <p class="price">$<?php echo $rec['price']; ?></p>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Promotional Banners -->
        <div style="display:flex; gap:20px; margin:30px 0;">
            
            
        </div>

        <!-- Trending Products Carousel -->
        <h2 class="section-title">Trending Now</h2>
        <div class="carousel">
            <?php while($trend = $trending->fetch_assoc()): ?>
            <div class="carousel-item">
                <img src="../FT_Project/uploads/products/<?php echo $trend['image'] ?? ''; ?>" onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'" alt="" style="width:100%; height:120px; object-fit:contain;">
                <h4><?php echo htmlspecialchars($trend['name']); ?></h4>
                <p class="price">$<?php echo $trend['price']; ?></p>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Newsletter Signup -->
        <div class="newsletter">
            <h3>Subscribe to our Newsletter</h3>
            <form action="newsletter.php" method="POST">
                <input type="email" name="email" placeholder="Your email" required>
                <button type="submit">Subscribe</button>
            </form>
        </div>
    </div>

    <script>
        // Hero Slider
        let slideIndex = 0;
        function moveSlide(n) {
            const slides = document.querySelectorAll('.slide');
            slideIndex += n;
            if(slideIndex >= slides.length) slideIndex = 0;
            if(slideIndex < 0) slideIndex = slides.length-1;
            document.getElementById('slides').style.transform = `translateX(-${slideIndex * 100}%)`;
        }
        // Auto slide
        setInterval(() => moveSlide(1), 5000);
        
        // Add to cart function (AJAX)
        function addToCart(productId) {
            fetch('cart-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(response => response.text())
            .then(count => {
                // Update cart count in header
                document.querySelector('.cart-count').textContent = count;
                alert('Product added to cart!');
            });
        }
    </script>
</body>
</html>