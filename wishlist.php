<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'wishlist.php';
    header('Location: authentication.php'); exit;
}

$user_id = (int)$_SESSION['user_id'];

// Remove from wishlist
if (isset($_GET['remove']) && isset($_GET['csrf']) && hash_equals($_SESSION['csrf_token'], $_GET['csrf'])) {
    $pid = (int)$_GET['remove'];
    $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param('ii', $user_id, $pid);
    $stmt->execute();
    header('Location: wishlist.php'); exit;
}

// Fetch wishlist items
$stmt = $db->prepare("
    SELECT p.*, w.id as wish_id
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    WHERE w.user_id = ?
    ORDER BY w.id DESC
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$csrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist — BanglaBazaar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background:#f8fafc; font-family:Arial,sans-serif; margin:0; color:#0f172a; }
        .container { max-width:1200px; margin:30px auto; padding:0 20px; }
        h2 { font-size:24px; font-weight:800; margin-bottom:24px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:20px; }
        .card { background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.06); transition:transform .2s; }
        .card:hover { transform:translateY(-4px); box-shadow:0 8px 24px rgba(0,0,0,0.12); }
        .card img { width:100%; height:180px; object-fit:cover; }
        .card .img-ph { width:100%; height:180px; background:linear-gradient(135deg,#e0e7ff,#ede9fe); display:flex; align-items:center; justify-content:center; font-size:40px; }
        .card .info { padding:16px; }
        .card .name { font-size:14px; font-weight:700; margin-bottom:8px; }
        .card .price { font-size:18px; font-weight:800; color:#6366f1; margin-bottom:12px; }
        .card .actions { display:flex; gap:8px; }
        .btn { padding:9px 14px; border:none; border-radius:8px; cursor:pointer; font-size:13px; font-weight:700; text-decoration:none; display:inline-block; text-align:center; }
        .btn-cart { background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; flex:1; }
        .btn-remove { background:#fee2e2; color:#ef4444; }
        .btn-cart:hover { opacity:.88; }
        .btn-remove:hover { background:#fecaca; }
        .empty { text-align:center; padding:80px 20px; }
        .empty i { font-size:60px; color:#e2e8f0; display:block; margin-bottom:16px; }
        .empty h3 { font-size:20px; font-weight:700; margin-bottom:8px; }
        .empty p { color:#94a3b8; margin-bottom:24px; }
        .empty a { padding:12px 28px; background:#6366f1; color:#fff; border-radius:10px; text-decoration:none; font-weight:700; }
        .count-badge { background:#6366f1; color:#fff; padding:3px 10px; border-radius:20px; font-size:13px; font-weight:600; margin-left:10px; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="container">
        <h2>My Wishlist <span class="count-badge"><?php echo count($items); ?></span></h2>

        <?php if (count($items) > 0): ?>
        <div class="grid">
            <?php foreach ($items as $item): ?>
            <div class="card">
                <?php if (!empty($item['image'])): ?>
                    <img src="uploads/products/<?php echo htmlspecialchars($item['image']); ?>"
                         onerror="this.src='https://via.placeholder.com/220x180?text=Product'"
                         alt="<?php echo htmlspecialchars($item['name']); ?>">
                <?php else: ?>
                    <div class="img-ph">🛍️</div>
                <?php endif; ?>
                <div class="info">
                    <div class="name"><?php echo htmlspecialchars($item['name']); ?></div>
                    <div class="price">৳<?php echo number_format($item['price'], 2); ?></div>
                    <div class="actions">
                        <button class="btn btn-cart" onclick="addToCart(<?php echo $item['id']; ?>, this)">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <a href="wishlist.php?remove=<?php echo $item['id']; ?>&csrf=<?php echo $csrf; ?>"
                           class="btn btn-remove" title="Remove" onclick="return confirm('Remove from wishlist?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty">
            <i class="fas fa-heart"></i>
            <h3>Your wishlist is empty</h3>
            <p>Save products you love and add them to cart anytime.</p>
            <a href="product-listing.php">Browse Products</a>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function addToCart(productId, btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            fetch('cart-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-check"></i> Added!';
                    btn.style.background = '#10b981';
                    const cc = document.querySelector('.cart-count');
                    if (cc) cc.textContent = data.count;
                } else {
                    btn.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                    btn.disabled = false;
                    alert(data.message || 'Could not add to cart.');
                }
            });
        }
    </script>
</body>
</html>