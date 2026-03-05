<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Initialize session arrays for guests
if (!isset($_SESSION['user_id'])) {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (!isset($_SESSION['wishlist'])) $_SESSION['wishlist'] = [];
}

// Get cart & wishlist counts
$cart_count = 0;
$wishlist_count = 0;

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cart_count = (int) ($result->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    $stmt = $db->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $wishlist_count = (int) ($result->fetch_assoc()['total'] ?? 0);
    $stmt->close();
} else {
    $cart_count = array_sum($_SESSION['cart']);
    $wishlist_count = count($_SESSION['wishlist']);
}
?>

<header class="header">
    <!-- Logo container: tries image, falls back to text -->
    <div class="logo-container">
        <a href="homepage.php" class="logo-link">
            <!-- Image logo (attempt) -->
            <img src="logo.png" alt="BanglaBazaar" class="logo-image" onerror="this.style.display='none'; document.querySelector('.text-logo').style.display='block';">
            <!-- Text logo fallback (hidden by default) -->
            <span class="text-logo" style="display:none;">
                <span class="brand">BanglaBazaar</span>
                <span class="tagline">Your Authentic Bangladeshi Marketplace</span>
            </span>
        </a>
    </div>

    <!-- Search Bar -->
    <div class="search-bar">
        <form action="search.php" method="GET">
            <input type="text" name="q" id="search-input" placeholder="Search for products..." autocomplete="off">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
        <div id="autocomplete" class="autocomplete-dropdown"></div>
    </div>

    <!-- Category Mega Menu -->
    <div class="category-mega-menu">
        <button class="mega-menu-btn" id="megaMenuBtn"><i class="fas fa-bars"></i> Categories</button>
        <div class="mega-menu-content" id="megaMenu">
            <?php
            $parents = $db->query("SELECT * FROM categories WHERE parent_id IS NULL");
            while ($parent = $parents->fetch_assoc()) {
                echo '<div class="category-group">';
                echo '<h4>' . htmlspecialchars($parent['name']) . '</h4>';
                echo '<ul>';

                $children = $db->query("SELECT * FROM categories WHERE parent_id = " . (int)$parent['id']);
                while ($child = $children->fetch_assoc()) {
                    echo '<li onclick="location.href=\'product-listing.php?category=' . $child['id'] . '\'">'
                        . htmlspecialchars($child['name']) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }
            ?>
        </div>
    </div>

    <!-- Right Icons -->
    <div class="header-icons">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="user-dashboard.php"><i class="fas fa-user"></i> Account</a>
        <?php else: ?>
            <a href="authentication.php"><i class="fas fa-user"></i> Login/Register</a>
        <?php endif; ?>

        <a href="wishlist.php" class="wishlist-icon">
            <i class="fas fa-heart"></i>
            <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
        </a>

        <a href="cart.php" class="cart-icon">
            <i class="fas fa-shopping-cart"></i>
            <span class="cart-count"><?php echo $cart_count; ?></span>
        </a>

        <div class="language-currency">
            <select id="language">
                <option value="en">English</option>
                <option value="es">Spanish</option>
            </select>
            <select id="currency">
                <option value="usd">USD</option>
                <option value="eur">EUR</option>
            </select>
        </div>
    </div>
</header>

<style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif; }
    .header { display:flex; align-items:center; justify-content:space-between; padding:10px 30px; background:#fff; box-shadow:0 2px 10px rgba(0,0,0,0.1); position:sticky; top:0; z-index:1000; }

    /* Logo container */
    .logo-container a { text-decoration:none; display:flex; flex-direction:column; align-items:flex-start; }
    .logo-image { height:60px; width:auto; display:block; }
    .text-logo { line-height:1.2; }
    .text-logo .brand { font-size:24px; font-weight:bold; color:#2c3e50; }
    .text-logo .tagline { font-size:12px; color:#7f8c8d; }

    .search-bar { flex:1; margin:0 30px; position:relative; }
    .search-bar form { display:flex; }
    .search-bar input { width:100%; padding:12px 20px; border:1px solid #ddd; border-radius:30px; outline:none; }
    .search-bar button { background:none; border:none; margin-left:-40px; cursor:pointer; }
    .autocomplete-dropdown { position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #ddd; border-top:none; border-radius:0 0 5px 5px; max-height:300px; overflow-y:auto; display:none; z-index:1001; }

    .category-mega-menu { position:relative; }
    .mega-menu-btn { background:none; border:none; font-size:16px; cursor:pointer; padding:10px; }
    .mega-menu-content { position:absolute; top:100%; left:0; background:#fff; width:600px; display:none; padding:20px; box-shadow:0 5px 15px rgba(0,0,0,0.1); z-index:100; grid-template-columns:repeat(3,1fr); gap:20px; }
    .mega-menu-content.show { display:grid; }
    .category-group h4 { margin-bottom:10px; color:#333; }
    .category-group ul { list-style:none; }
    .category-group li { padding:5px 0; cursor:pointer; }
    .category-group li:hover { color:#3498db; }

    .header-icons { display:flex; align-items:center; gap:20px; }
    .header-icons a { color:#333; text-decoration:none; position:relative; }
    .cart-count, .wishlist-count { position:absolute; top:-8px; right:-10px; background:#e74c3c; color:#fff; border-radius:50%; padding:2px 6px; font-size:12px; }
    .language-currency select { padding:5px; margin-left:10px; }

    @media (max-width:768px) { 
        .search-bar { display:none; } 
        .mega-menu-content { width:100%; } 
        .text-logo .tagline { display:none; }
    }
</style>

<script>
    (function() {
        function debounce(func, delay) {
            let timer;
            return function() {
                clearTimeout(timer);
                timer = setTimeout(() => func.apply(this, arguments), delay);
            }
        }

        const searchInput = document.getElementById('search-input');
        const autoDiv = document.getElementById('autocomplete');
        if (searchInput) {
            const handleInput = debounce(function() {
                let query = this.value.trim();
                if (query.length < 2) {
                    autoDiv.style.display = 'none';
                    return;
                }
                fetch('suggest.php?q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => {
                        autoDiv.innerHTML = '';
                        if (!data.length) {
                            autoDiv.style.display = 'none';
                            return;
                        }
                        data.forEach(item => {
                            let div = document.createElement('div');
                            div.textContent = item.name;
                            div.style.padding = '10px';
                            div.style.cursor = 'pointer';
                            div.onclick = function() {
                                searchInput.value = item.name;
                                autoDiv.style.display = 'none';
                                searchInput.form.submit();
                            };
                            autoDiv.appendChild(div);
                        });
                        autoDiv.style.display = 'block';
                    })
                    .catch(() => autoDiv.style.display = 'none');
            }, 300);
            searchInput.addEventListener('input', handleInput);
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-bar')) {
                if (autoDiv) autoDiv.style.display = 'none';
            }
        });

        const megaBtn = document.getElementById('megaMenuBtn');
        const megaMenu = document.getElementById('megaMenu');
        if (megaBtn && megaMenu) {
            megaBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                megaMenu.classList.toggle('show');
            });
        }

        window.addEventListener('click', function(e) {
            if (!e.target.closest('.category-mega-menu')) {
                if (megaMenu) megaMenu.classList.remove('show');
            }
        });
    })();
</script>