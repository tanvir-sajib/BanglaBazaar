<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$us = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1"); $us->bind_param("i", $user_id); $us->execute(); $user = $us->get_result()->fetch_assoc();

// Fetch orders
$os = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10"); $os->bind_param("i", $user_id); $os->execute(); $orders = $os->get_result();

// Fetch wishlist items
$ws = $db->prepare("SELECT p.* FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = ?"); $ws->bind_param("i", $user_id); $ws->execute(); $wishlist = $ws->get_result();

$ads = $db->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC"); $ads->bind_param("i", $user_id); $ads->execute(); $addr_result = $ads->get_result(); $addresses = []; while($a = $addr_result->fetch_assoc()) $addresses[] = $a;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .dashboard-container { display:flex; max-width:1200px; margin:30px auto; gap:30px; }
        .sidebar { width:250px; background:#fff; padding:20px; border-radius:8px; height:fit-content; }
        .sidebar ul { list-style:none; }
        .sidebar li { margin-bottom:15px; }
        .sidebar a { text-decoration:none; color:#333; display:block; padding:10px; border-radius:5px; transition:0.2s; }
        .sidebar a:hover, .sidebar a.active { background:#3498db; color:#fff; }
        .main-content { flex:1; background:#fff; padding:20px; border-radius:8px; }
        .section { display:none; }
        .section.active { display:block; }
        .profile-form .form-group { margin-bottom:15px; }
        .profile-form input { width:100%; padding:10px; border:1px solid #ddd; border-radius:5px; }
        .order-card { border:1px solid #eee; padding:15px; margin-bottom:15px; border-radius:8px; }
        .tracking-bar { display:flex; justify-content:space-between; margin-top:10px; }
        .tracking-step { flex:1; text-align:center; position:relative; }
        .tracking-step .dot { width:20px; height:20px; background:#ddd; border-radius:50%; margin:0 auto; }
        .tracking-step.completed .dot { background:#27ae60; }
        .wishlist-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px,1fr)); gap:15px; }
        .address-card { border:1px solid #ddd; padding:15px; border-radius:5px; margin-bottom:10px; }
        .btn { padding:8px 15px; background:#3498db; color:#fff; border:none; border-radius:5px; cursor:pointer; }
        .btn:hover { background:#2980b9; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="dashboard-container">
        <div class="sidebar">
            <h3>My Account</h3>
            <ul>
                <li><a href="#" onclick="showSection('profile')" class="active">Profile</a></li>
                <li><a href="#" onclick="showSection('orders')">Order History</a></li>
                <li><a href="#" onclick="showSection('wishlist')">Wishlist</a></li>
                <li><a href="#" onclick="showSection('addresses')">Saved Addresses</a></li>
                <li><a href="#" onclick="showSection('payment-methods')">Payment Methods</a></li>
                <li><a href="#" onclick="showSection('settings')">Account Settings</a></li>
            </ul>
        </div>
        <div class="main-content">
            <!-- Profile Section -->
            <div id="profile" class="section active">
                <h2>Profile Information</h2>
                <form class="profile-form" action="update-profile.php" method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                    <button type="submit" class="btn">Update Profile</button>
                </form>
            </div>

            <!-- Order History -->
            <div id="orders" class="section">
                <h2>Order History</h2>
                <?php if ($orders->num_rows > 0): ?>
                    <?php while($order = $orders->fetch_assoc()): ?>
                    <div class="order-card">
                        <div style="display:flex; justify-content:space-between;">
                            <span><strong>Order #<?php echo $order['id']; ?></strong></span>
                            <span>Total: ৳<?php echo number_format($order['total_amount'] ?? $order['total'] ?? 0, 2); ?></span>
                            <span>Status: <span style="color:<?php echo $order['status'] == 'delivered' ? '#27ae60' : '#f39c12'; ?>"><?php echo ucfirst($order['status']); ?></span></span>
                        </div>
                        <div>Placed on: <?php echo date('M d, Y', strtotime($order['created_at'])); ?></div>
                        <!-- Tracking Status Bar -->
                        <div class="tracking-bar">
                            <div class="tracking-step <?php echo in_array($order['status'], ['pending','processing','shipped','delivered']) ? 'completed' : ''; ?>">
                                <div class="dot"></div><span>Ordered</span>
                            </div>
                            <div class="tracking-step <?php echo in_array($order['status'], ['processing','shipped','delivered']) ? 'completed' : ''; ?>">
                                <div class="dot"></div><span>Processing</span>
                            </div>
                            <div class="tracking-step <?php echo in_array($order['status'], ['shipped','delivered']) ? 'completed' : ''; ?>">
                                <div class="dot"></div><span>Shipped</span>
                            </div>
                            <div class="tracking-step <?php echo $order['status'] == 'delivered' ? 'completed' : ''; ?>">
                                <div class="dot"></div><span>Delivered</span>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>You haven't placed any orders yet.</p>
                <?php endif; ?>
            </div>

            <!-- Wishlist -->
            <div id="wishlist" class="section">
                <h2>My Wishlist</h2>
                <div class="wishlist-grid">
                    <?php if ($wishlist->num_rows > 0): ?>
                        <?php while($item = $wishlist->fetch_assoc()): ?>
                        <div class="product-card" style="border:1px solid #eee; padding:15px; border-radius:8px;">
                            <img src="uploads/products/<?php echo htmlspecialchars($item['image'] ?? ''); ?>" onerror="this.src='https://via.placeholder.com/150x120?text=Product'" alt="" style="width:100%; height:120px; object-fit:contain;">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p class="price">৳<?php echo number_format($item['price'], 2); ?></p>
                            <button onclick="addToCart(<?php echo $item['id']; ?>)" class="btn">Add to Cart</button>
                            <button onclick="removeFromWishlist(<?php echo $item['id']; ?>)" style="background:#e74c3c; margin-top:10px;">Remove</button>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>Your wishlist is empty.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Saved Addresses -->
            <div id="addresses" class="section">
                <h2>Saved Addresses</h2>
                <?php foreach ($addresses as $addr): ?>
                <div class="address-card">
                    <p><strong><?php echo htmlspecialchars($addr['name']); ?></strong> <?php echo $addr['default'] ? '(Default)' : ''; ?></p>
                    <p><?php echo htmlspecialchars($addr['address']); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($addr['phone']); ?></p>
                    <button class="btn">Edit</button> 
                    <button class="btn" style="background:#e74c3c;">Delete</button>
                </div>
                <?php endforeach; ?>
                <button class="btn" onclick="alert('Add new address form')">+ Add New Address</button>
            </div>

            <!-- Payment Methods -->
            <div id="payment-methods" class="section">
                <h2>Payment Methods</h2>
                <div class="address-card">
                    <p><i class="fas fa-credit-card"></i> **** **** **** 1234</p>
                    <p>Expires: 12/25</p>
                    <button class="btn">Edit</button> 
                    <button class="btn" style="background:#e74c3c;">Remove</button>
                </div>
                <button class="btn">+ Add Payment Method</button>
            </div>

            <!-- Account Settings -->
            <div id="settings" class="section">
                <h2>Account Settings</h2>
                <form action="change-password.php" method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password">
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password">
                    </div>
                    <button type="submit" class="btn">Update Password</button>
                </form>
                <hr style="margin:20px 0;">
                <button class="btn" style="background:#e74c3c;" onclick="if(confirm('Are you sure?')) alert('Account deactivated');">Deactivate Account</button>
            </div>
        </div>
    </div>

    <script>
        function showSection(sectionId) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');
            document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
            event.target.classList.add('active');
        }

        function addToCart(productId) {
            fetch('cart-add.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId + '&quantity=1'
            }).then(() => alert('Added to cart!'));
        }

        function removeFromWishlist(productId) {
            if (confirm('Remove from wishlist?')) {
                fetch('wishlist-remove.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'product_id=' + productId
                }).then(() => location.reload());
            }
        }
    </script>
</body>
</html>