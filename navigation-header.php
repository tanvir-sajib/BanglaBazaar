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

// Category icons mapping
$cat_icons = [
    'Home Grocery'                          => '🛒',
    'Fashion - Men'                         => '👔',
    'Fashion - Women'                       => '👗',
    'Makeup & Beauty'                       => '💄',
    'Television (TV)'                       => '📺',
    'Air Conditioner (AC)'                  => '❄️',
    'Refrigerator & Fridge'                 => '🧊',
    'Cars'                                  => '🚗',
    'Motorcycles & Bikes'                   => '🏍️',
    'Bicycles'                              => '🚲',
    'Mobile Phones'                         => '📱',
    'Computers'                             => '🖥️',
    'Laptops'                               => '💻',
    'Phone, Laptop & Computer Accessories'  => '🔌',
    'Baby Fashion'                          => '👶',
    'Fish, Meat & Vegetables'               => '🥩',
    'Spices & Masala'                       => '🌶️',
    'Medicines'                             => '💊',
    'Fruits'                                => '🍎',
    'Shoes & Footwear'                      => '👟',
    'Books'                                 => '📚',
    'Electronics'                           => '⚡',
    'Fashion'                               => '👗',
    'Mobiles'                               => '📱',
];

// Fetch all categories for the category bar
$all_categories = [];
$cat_result = $db->query("SELECT * FROM categories ORDER BY id ASC");
while ($cat = $cat_result->fetch_assoc()) {
    $all_categories[] = $cat;
}
?>

<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root {
    --primary: #ff6b35;
    --primary-dark: #e55a26;
    --secondary: #2d3748;
    --accent: #48bb78;
    --bg: #fff;
    --surface: #f7fafc;
    --border: #e2e8f0;
    --text: #2d3748;
    --text-light: #718096;
    --shadow: 0 4px 24px rgba(0,0,0,0.08);
    --shadow-hover: 0 8px 32px rgba(255,107,53,0.18);
    --radius: 16px;
    --font-display: 'Baloo 2', cursive;
    --font-body: 'Nunito', sans-serif;
}

* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: var(--font-body); }

/* ── TOP HEADER ── */
.bb-header {
    background: var(--bg);
    padding: 12px 32px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    position: sticky;
    top: 0;
    z-index: 1000;
}

/* Logo */
.bb-logo a {
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
}
.bb-logo img {
    height: 52px;
    width: auto;
}
.bb-logo .text-logo {
    display: flex;
    flex-direction: column;
}
.bb-logo .brand {
    font-family: var(--font-display);
    font-size: 22px;
    font-weight: 800;
    color: var(--primary);
    line-height: 1;
}
.bb-logo .tagline {
    font-size: 10px;
    color: var(--text-light);
    letter-spacing: 0.5px;
}

/* Search */
.bb-search {
    flex: 1;
    position: relative;
    max-width: 520px;
}
.bb-search form {
    display: flex;
    background: var(--surface);
    border: 2px solid var(--border);
    border-radius: 50px;
    overflow: hidden;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.bb-search form:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(255,107,53,0.1);
}
.bb-search input {
    flex: 1;
    padding: 11px 20px;
    border: none;
    background: transparent;
    font-family: var(--font-body);
    font-size: 14px;
    color: var(--text);
    outline: none;
}
.bb-search button {
    background: var(--primary);
    border: none;
    padding: 0 20px;
    color: white;
    cursor: pointer;
    font-size: 15px;
    transition: background 0.2s;
}
.bb-search button:hover { background: var(--primary-dark); }
.autocomplete-dropdown {
    position: absolute;
    top: calc(100% + 6px);
    left: 0; right: 0;
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: var(--shadow);
    max-height: 300px;
    overflow-y: auto;
    display: none;
    z-index: 1001;
}
.autocomplete-dropdown div {
    padding: 11px 18px;
    cursor: pointer;
    font-size: 14px;
    transition: background 0.15s;
}
.autocomplete-dropdown div:hover { background: var(--surface); color: var(--primary); }

/* Header Icons */
.bb-icons {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
}
.bb-icon-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-decoration: none;
    color: var(--text);
    padding: 7px 12px;
    border-radius: 12px;
    transition: background 0.2s, color 0.2s;
    position: relative;
    font-size: 12px;
    gap: 2px;
}
.bb-icon-btn i { font-size: 18px; }
.bb-icon-btn:hover { background: var(--surface); color: var(--primary); }
.bb-badge {
    position: absolute;
    top: 2px; right: 6px;
    background: var(--primary);
    color: white;
    border-radius: 50px;
    padding: 1px 6px;
    font-size: 10px;
    font-weight: 700;
    min-width: 18px;
    text-align: center;
}
.bb-lang-cur {
    display: flex;
    gap: 6px;
    margin-left: 4px;
}
.bb-lang-cur select {
    padding: 6px 10px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-body);
    font-size: 13px;
    color: var(--text);
    background: var(--surface);
    cursor: pointer;
    outline: none;
}

/* ── CATEGORY BAR ── */
.bb-cat-bar {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
    padding: 0;
    position: sticky;
    top: 77px;
    z-index: 999;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
}

.bb-cat-arrow {
    background: rgba(255,255,255,0.12);
    border: none;
    color: white;
    width: 38px;
    height: 100%;
    min-height: 54px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: background 0.2s;
    font-size: 15px;
    z-index: 2;
}
.bb-cat-arrow:hover { background: rgba(255,107,53,0.6); }
.bb-cat-arrow-left { border-right: 1px solid rgba(255,255,255,0.1); }
.bb-cat-arrow-right { border-left: 1px solid rgba(255,255,255,0.1); }

.bb-cat-scroll-wrap {
    flex: 1;
    overflow: hidden;
    padding: 0 8px;
}

.bb-cat-scroll {
    display: flex;
    align-items: center;
    gap: 6px;
    overflow-x: auto;
    padding: 10px 0;
    scrollbar-width: none;
    scroll-behavior: smooth;
}
.bb-cat-scroll::-webkit-scrollbar { display: none; }

.bb-cat-btn {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    background: rgba(255,255,255,0.07);
    border: 1.5px solid rgba(255,255,255,0.1);
    border-radius: 50px;
    color: rgba(255,255,255,0.85);
    text-decoration: none;
    font-family: var(--font-body);
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.22s cubic-bezier(.34,1.56,.64,1);
    letter-spacing: 0.2px;
}
.bb-cat-btn .cat-icon {
    font-size: 16px;
    line-height: 1;
}
.bb-cat-btn:hover {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
    transform: translateY(-2px) scale(1.04);
    box-shadow: 0 6px 20px rgba(255,107,53,0.4);
}
.bb-cat-btn.active {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
    box-shadow: 0 4px 16px rgba(255,107,53,0.35);
}

/* All Categories dropdown button */
.bb-cat-all {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    background: var(--primary);
    border: none;
    border-radius: 50px;
    color: white;
    font-family: var(--font-body);
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.2s;
    margin-right: 8px;
    flex-shrink: 0;
}
.bb-cat-all:hover {
    background: var(--primary-dark);
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(255,107,53,0.4);
}
.bb-cat-all i { font-size: 14px; }

/* Scroll arrows */
.bb-scroll-arrow {
    background: rgba(255,255,255,0.1);
    border: none;
    color: white;
    width: 32px; height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: background 0.2s;
    font-size: 13px;
}
.bb-scroll-arrow:hover { background: rgba(255,255,255,0.25); }

/* ── MEGA DROPDOWN ── */
.bb-mega-wrap {
    position: relative;
    flex-shrink: 0;
}
.bb-mega-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 12px);
    left: 0;
    background: white;
    border-radius: var(--radius);
    box-shadow: 0 20px 60px rgba(0,0,0,0.18);
    padding: 24px;
    width: 640px;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    z-index: 2000;
    animation: dropIn 0.22s cubic-bezier(.34,1.56,.64,1);
}
.bb-mega-dropdown.open { display: grid; }

@keyframes dropIn {
    from { opacity: 0; transform: translateY(-10px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.bb-mega-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 14px 10px;
    border-radius: 12px;
    text-decoration: none;
    color: var(--text);
    transition: all 0.18s;
    text-align: center;
    border: 1.5px solid transparent;
}
.bb-mega-item:hover {
    background: #fff5f0;
    border-color: rgba(255,107,53,0.2);
    color: var(--primary);
    transform: translateY(-2px);
}
.bb-mega-item .icon { font-size: 28px; line-height: 1; }
.bb-mega-item .label {
    font-size: 11.5px;
    font-weight: 600;
    line-height: 1.3;
}

@media (max-width: 768px) {
    .bb-search { display: none; }
    .bb-mega-dropdown { width: 100vw; grid-template-columns: repeat(3,1fr); }
    .bb-logo .tagline { display: none; }
}
</style>

<header class="bb-header">
    <!-- Logo -->
    <div class="bb-logo">
        <a href="homepage.php">
            <img src="logo.png" alt="BanglaBazaar"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <span class="text-logo" style="display:none;">
                <span class="brand">BanglaBazaar</span>
                <span class="tagline">Your Authentic Bangladeshi Marketplace</span>
            </span>
        </a>
    </div>

    <!-- Search -->
    <div class="bb-search">
        <form action="search.php" method="GET">
            <input type="text" name="q" id="search-input" placeholder="Search for products..." autocomplete="off">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
        <div id="autocomplete" class="autocomplete-dropdown"></div>
    </div>

    <!-- Icons -->
    <div class="bb-icons">
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="bb-user-wrap" style="position:relative;">
                <button class="bb-icon-btn" id="userMenuBtn" style="border:none;background:none;cursor:pointer;font-family:inherit;">
                    <i class="fas fa-user"></i>
                    <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                    <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                </button>
                <div id="userDropdown" style="display:none;position:absolute;top:calc(100% + 8px);right:0;background:white;border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,0.12);min-width:180px;z-index:9999;overflow:hidden;border:1px solid #f1f5f9;">
                    <a href="user-dashboard.php" style="display:flex;align-items:center;gap:10px;padding:12px 16px;text-decoration:none;color:#0f172a;font-size:14px;font-weight:600;transition:background .15s;">
                        <i class="fas fa-tachometer-alt" style="color:#6366f1;width:16px;"></i> Dashboard
                    </a>
                    <a href="wishlist.php" style="display:flex;align-items:center;gap:10px;padding:12px 16px;text-decoration:none;color:#0f172a;font-size:14px;font-weight:600;transition:background .15s;">
                        <i class="fas fa-heart" style="color:#ef4444;width:16px;"></i> Wishlist
                    </a>
                    <a href="cart.php" style="display:flex;align-items:center;gap:10px;padding:12px 16px;text-decoration:none;color:#0f172a;font-size:14px;font-weight:600;transition:background .15s;">
                        <i class="fas fa-shopping-bag" style="color:#f59e0b;width:16px;"></i> My Cart
                    </a>
                    <hr style="margin:4px 0;border:none;border-top:1px solid #f1f5f9;">
                    <a href="logout.php" style="display:flex;align-items:center;gap:10px;padding:12px 16px;text-decoration:none;color:#ef4444;font-size:14px;font-weight:700;transition:background .15s;" onclick="return confirm('Logout?')">
                        <i class="fas fa-sign-out-alt" style="width:16px;"></i> Logout
                    </a>
                </div>
            </div>
        <?php else: ?>
            <a href="authentication.php" class="bb-icon-btn">
                <i class="fas fa-user"></i><span>Login</span>
            </a>
        <?php endif; ?>



        <div class="bb-lang-cur">
            <select id="language">
                <option value="en">🌐 EN</option>
                <option value="bn">🇧🇩 BN</option>
            </select>
            <select id="currency">
                <option value="usd">💵 USD</option>
                <option value="bdt">৳ BDT</option>
            </select>
        </div>
    </div>
</header>

<!-- Category Bar -->
<nav class="bb-cat-bar">
    <button class="bb-cat-arrow bb-cat-arrow-left" id="scrollLeft" onclick="document.getElementById('catScroll').scrollBy({left:-300,behavior:'smooth'})">
        <i class="fas fa-chevron-left"></i>
    </button>

    <div class="bb-cat-scroll-wrap">
    <div class="bb-cat-scroll" id="catScroll">

        <!-- All Categories Mega Button -->
        <div class="bb-mega-wrap">
            <button class="bb-cat-all" id="megaAllBtn">
                <i class="fas fa-th"></i> All Categories <i class="fas fa-chevron-down" style="font-size:11px;"></i>
            </button>

            <!-- Mega Dropdown -->
            <div class="bb-mega-dropdown" id="megaDropdown">
                <?php foreach ($all_categories as $cat):
                    $icon = $cat_icons[$cat['name']] ?? '🏷️';
                    $cat_id = (int)$cat['id'];
                ?>
                <a href="product-listing.php?category=<?php echo $cat_id; ?>" class="bb-mega-item">
                    <span class="icon"><?php echo $icon; ?></span>
                    <span class="label"><?php echo htmlspecialchars($cat['name']); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Individual Category Buttons -->
        <?php foreach ($all_categories as $cat):
            $icon = $cat_icons[$cat['name']] ?? '🏷️';
            $cat_id = (int)$cat['id'];
            $active = (isset($_GET['category']) && $_GET['category'] == $cat_id) ? 'active' : '';
        ?>
        <a href="product-listing.php?category=<?php echo $cat_id; ?>"
           class="bb-cat-btn <?php echo $active; ?>">
            <span class="cat-icon"><?php echo $icon; ?></span>
            <?php echo htmlspecialchars($cat['name']); ?>
        </a>
        <?php endforeach; ?>

    </div>
    </div><!-- end scroll wrap -->

    <button class="bb-cat-arrow bb-cat-arrow-right" id="scrollRight" onclick="document.getElementById('catScroll').scrollBy({left:300,behavior:'smooth'})">
        <i class="fas fa-chevron-right"></i>
    </button>
</nav>

<script>
(function() {
    // Search autocomplete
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
        searchInput.addEventListener('input', debounce(function() {
            let query = this.value.trim();
            if (query.length < 2) { autoDiv.style.display = 'none'; return; }
            fetch('suggest.php?q=' + encodeURIComponent(query))
                .then(r => r.json())
                .then(data => {
                    autoDiv.innerHTML = '';
                    if (!data.length) { autoDiv.style.display = 'none'; return; }
                    data.forEach(item => {
                        let div = document.createElement('div');
                        div.textContent = item.name;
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
        }, 300));
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.bb-search') && autoDiv) autoDiv.style.display = 'none';
    });

    // Mega dropdown toggle
    const megaAllBtn = document.getElementById('megaAllBtn');
    const megaDropdown = document.getElementById('megaDropdown');
    if (megaAllBtn && megaDropdown) {
        megaAllBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            megaDropdown.classList.toggle('open');
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.bb-mega-wrap')) {
                megaDropdown.classList.remove('open');
            }
        });
    }
    // User dropdown
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.style.display = userDropdown.style.display === 'none' ? 'block' : 'none';
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.bb-user-wrap')) {
                if (userDropdown) userDropdown.style.display = 'none';
            }
        });
        // Hover highlight
        userDropdown.querySelectorAll('a').forEach(a => {
            a.addEventListener('mouseenter', () => a.style.background = '#f8fafc');
            a.addEventListener('mouseleave', () => a.style.background = '');
        });
    }
})();
</script>