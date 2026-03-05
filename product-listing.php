<?php
require_once 'config.php';

// Get category ID from URL
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

// Build query with filters
$where = "WHERE 1=1";
if ($category_id > 0) {
    $where .= " AND category_id = $category_id";
}
if (!empty($search)) {
    $search_esc = $db->real_escape_string($search);
    $where .= " AND name LIKE '%$search_esc%'";
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get total products count
$count_query = "SELECT COUNT(*) as total FROM products $where";
$count_result = $db->query($count_query);
$total_products = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $limit);

// Fetch products for current page
$query = "SELECT * FROM products $where LIMIT $limit OFFSET $offset";
$products = $db->query($query);

// Fetch categories for filter sidebar
$categories = $db->query("SELECT * FROM categories WHERE parent_id IS NULL");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Listing</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .listing-container { display:flex; max-width:1200px; margin:20px auto; gap:30px; }
        .filter-sidebar { width:250px; background:#fff; padding:20px; border-radius:8px; height:fit-content; }
        .filter-group { margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:15px; }
        .filter-group h4 { margin-bottom:10px; }
        .filter-group label { display:block; margin-bottom:5px; }
        .product-area { flex:1; }
        .sort-bar { display:flex; justify-content:space-between; align-items:center; background:#fff; padding:15px; border-radius:8px; margin-bottom:20px; }
        .product-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:20px; }
        .product-card { background:#fff; padding:15px; border-radius:8px; text-align:center; position:relative; transition:0.3s; }
        .product-card:hover { box-shadow:0 5px 15px rgba(0,0,0,0.2); }
        .product-card img { width:100%; height:150px; object-fit:contain; }
        .quick-view-btn { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); background:#3498db; color:#fff; padding:10px; border-radius:5px; display:none; cursor:pointer; }
        .product-card:hover .quick-view-btn { display:block; }
        .pagination { display:flex; justify-content:center; margin-top:30px; gap:10px; }
        .pagination a { padding:8px 12px; background:#fff; border:1px solid #ddd; text-decoration:none; color:#333; }
        .pagination a.active { background:#3498db; color:#fff; border-color:#3498db; }
        .breadcrumb { margin-bottom:20px; }
        .modal { display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.7); }
        .modal-content { background:#fff; margin:5% auto; padding:20px; width:80%; max-width:800px; border-radius:8px; position:relative; }
        .close { position:absolute; top:10px; right:20px; font-size:28px; cursor:pointer; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="listing-container">
        <!-- Filter Sidebar -->
        <aside class="filter-sidebar">
            <h3>Filters</h3>
            <div class="filter-group">
                <h4>Categories</h4>
                <?php while($cat = $categories->fetch_assoc()): ?>
                <label>
                    <input type="checkbox" name="category[]" value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'checked' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </label>
                <?php endwhile; ?>
            </div>
            <div class="filter-group">
                <h4>Price</h4>
                <input type="range" min="0" max="1000" value="500" id="priceRange">
                <span>Max: $<span id="priceValue">500</span></span>
            </div>
            <div class="filter-group">
                <h4>Rating</h4>
                <label><input type="checkbox"> ★★★★ & up</label>
            </div>
            <button class="btn" onclick="applyFilters()">Apply Filters</button>
        </aside>

        <!-- Product Listing Area -->
        <div class="product-area">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="homepage.php">Home</a> > 
                <?php
                if ($category_id > 0) {
                    $cat_result = $db->query("SELECT name FROM categories WHERE id = $category_id");
                    $cat_name = $cat_result->fetch_assoc()['name'];
                    echo '<span>' . htmlspecialchars($cat_name) . '</span>';
                } elseif (!empty($search)) {
                    echo '<span>Search: ' . htmlspecialchars($search) . '</span>';
                } else {
                    echo '<span>All Products</span>';
                }
                ?>
            </div>

            <!-- Sort Dropdown -->
            <div class="sort-bar">
                <span>Showing <?php echo $offset+1; ?>-<?php echo min($offset+$limit, $total_products); ?> of <?php echo $total_products; ?> results</span>
                <select id="sortSelect" onchange="changeSort()">
                    <option value="default">Sort by: Default</option>
                    <option value="price_asc">Price: Low to High</option>
                    <option value="price_desc">Price: High to Low</option>
                    <option value="popularity">Popularity</option>
                    <option value="rating">Rating</option>
                </select>
            </div>

            <!-- Product Grid -->
            <div class="product-grid" id="product-grid">
                <?php if ($products->num_rows > 0): ?>
                    <?php while($product = $products->fetch_assoc()): ?>
                    <div class="product-card" data-id="<?php echo $product['id']; ?>">
                        <a href="product-details.php?id=<?php echo $product['id']; ?>">
                            <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                        </a>
                        <div class="rating">★★★★☆</div>
                        <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                        <button class="quick-view-btn" onclick="openQuickView(<?php echo $product['id']; ?>)">Quick View</button>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No products found.</p>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page-1])); ?>">&laquo;</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page+1])); ?>">&raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick View Modal -->
    <div id="quickViewModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeQuickView()">&times;</span>
            <div id="quick-view-content">Loading...</div>
        </div>
    </div>

    <script>
        function openQuickView(productId) {
            fetch('quick-view.php?id=' + productId)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('quick-view-content').innerHTML = data;
                    document.getElementById('quickViewModal').style.display = 'block';
                });
        }
        function closeQuickView() {
            document.getElementById('quickViewModal').style.display = 'none';
        }
        window.onclick = function(event) {
            if (event.target == document.getElementById('quickViewModal')) {
                closeQuickView();
            }
        }

        // Price range display
        const priceRange = document.getElementById('priceRange');
        const priceValue = document.getElementById('priceValue');
        if (priceRange) {
            priceRange.addEventListener('input', function() {
                priceValue.textContent = this.value;
            });
        }

        // Apply filters (simplified - redirect with params)
        function applyFilters() {
            let url = window.location.pathname + '?';
            // For demo, just reload with category and price
            let category = document.querySelector('input[name="category[]"]:checked');
            if (category) {
                url += 'category=' + category.value + '&';
            }
            if (priceRange) {
                url += 'max_price=' + priceRange.value;
            }
            window.location.href = url;
        }

        // Sort change
        function changeSort() {
            let sort = document.getElementById('sortSelect').value;
            let url = new URL(window.location.href);
            url.searchParams.set('sort', sort);
            window.location.href = url.toString();
        }
    </script>
</body>
</html>