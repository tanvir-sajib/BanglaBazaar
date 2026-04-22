<?php
// ============================================================
// FILE: BanglaBazaar (UI)/search.php  (NEW FILE)
// ============================================================
session_start();
require_once 'config.php';

$q       = sanitize_input($_GET['q'] ?? '');
$cat     = (int)($_GET['category'] ?? 0);
$sort    = sanitize_input($_GET['sort'] ?? 'relevant');
$page    = max(1, (int)($_GET['page'] ?? 1));
$per     = 12;
$offset  = ($page - 1) * $per;
$products = [];
$total    = 0;

if ($q || $cat) {
    $conditions = ["(p.visibility = 1 OR p.visibility IS NULL)"];
    $bind_types = ''; $bind_vals = [];

    if ($q) {
        $conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $like = "%$q%"; $bind_types .= 'ss'; $bind_vals[] = $like; $bind_vals[] = $like;
    }
    if ($cat) {
        $conditions[] = "p.category_id = ?";
        $bind_types .= 'i'; $bind_vals[] = $cat;
    }

    $where = "WHERE " . implode(' AND ', $conditions);
    $order_map = ['price_asc'=>'p.price ASC','price_desc'=>'p.price DESC','newest'=>'p.created_at DESC'];
    $order = $order_map[$sort] ?? 'p.name ASC';

    // Count
    $cs = $db->prepare("SELECT COUNT(*) as cnt FROM products p $where");
    if ($bind_vals) $cs->bind_param($bind_types, ...$bind_vals);
    $cs->execute();
    $total = (int)$cs->get_result()->fetch_assoc()['cnt'];

    // Products
    $ps = $db->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id $where ORDER BY $order LIMIT ? OFFSET ?");
    $final_types = $bind_types . 'ii'; $final_vals = array_merge($bind_vals, [$per, $offset]);
    $ps->bind_param($final_types, ...$final_vals);
    $ps->execute();
    $products = $ps->get_result()->fetch_all(MYSQLI_ASSOC);
}

$pages = ceil($total / $per);

// Fetch categories for filter
$cats_res = $db->query("SELECT id, name FROM categories ORDER BY name");
$categories = [];
while ($c = $cats_res->fetch_assoc()) $categories[] = $c;
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $q ? "Search: $q" : "Search" ?> — BanglaBazaar</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;background:#f8fafc;color:#0f172a}
.navbar{background:white;padding:16px 32px;display:flex;align-items:center;gap:16px;box-shadow:0 1px 4px rgba(0,0,0,0.08)}
.navbar .brand{font-size:20px;font-weight:800;color:#6366f1;text-decoration:none}
.search-bar{flex:1;max-width:500px;display:flex;gap:8px}
.search-bar input{flex:1;padding:10px 16px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:14px;outline:none}
.search-bar input:focus{border-color:#6366f1}
.search-bar button{padding:10px 20px;background:#6366f1;color:white;border:none;border-radius:10px;cursor:pointer;font-weight:600}
.container{max-width:1200px;margin:32px auto;padding:0 20px}
.top-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px}
.result-count{font-size:14px;color:#64748b}
.filters{display:flex;gap:10px;flex-wrap:wrap}
select{padding:8px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-family:inherit;font-size:13px;outline:none;cursor:pointer}
select:focus{border-color:#6366f1}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:20px}
.product-card{background:white;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.06);transition:transform .2s,box-shadow .2s}
.product-card:hover{transform:translateY(-4px);box-shadow:0 8px 24px rgba(0,0,0,0.12)}
.product-card img{width:100%;height:180px;object-fit:cover}
.product-card .img-placeholder{width:100%;height:180px;background:linear-gradient(135deg,#e0e7ff,#ede9fe);display:flex;align-items:center;justify-content:center;font-size:40px}
.product-card .info{padding:14px}
.product-card .cat{font-size:11px;color:#6366f1;font-weight:600;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px}
.product-card .name{font-size:14px;font-weight:700;margin-bottom:8px;color:#0f172a}
.product-card .price{font-size:18px;font-weight:800;color:#6366f1}
.product-card .old-price{font-size:13px;color:#94a3b8;text-decoration:line-through;margin-left:6px}
.product-card .btn{display:block;margin-top:12px;padding:9px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;text-align:center;border-radius:8px;text-decoration:none;font-size:13px;font-weight:700}
.empty{text-align:center;padding:60px 20px}
.empty .icon{font-size:60px;margin-bottom:16px}
.empty h3{font-size:20px;font-weight:700;color:#0f172a;margin-bottom:8px}
.empty p{color:#64748b}
.pagination{display:flex;justify-content:center;gap:8px;margin-top:40px}
.pagination a,.pagination span{padding:8px 14px;border-radius:8px;font-weight:600;font-size:14px;text-decoration:none}
.pagination a{border:1.5px solid #e2e8f0;color:#475569}
.pagination a:hover{border-color:#6366f1;color:#6366f1}
.pagination .active{background:#6366f1;color:white;border:1.5px solid #6366f1}
</style>
</head><body>

<div class="navbar">
  <a href="homepage.php" class="brand">🛍️ BanglaBazaar</a>
  <form class="search-bar" method="GET">
    <input type="text" name="q" placeholder="Search products..." value="<?= htmlspecialchars($q) ?>">
    <button type="submit"><i class="fas fa-search"></i></button>
  </form>
  <a href="cart.php" style="color:#6366f1;font-size:20px"><i class="fas fa-cart-shopping"></i></a>
</div>

<div class="container">
  <div class="top-bar">
    <div class="result-count">
      <?php if ($q || $cat): ?>
        <strong><?= $total ?></strong> result<?= $total != 1 ? 's' : '' ?><?= $q ? " for <em>\"$q\"</em>" : '' ?>
      <?php else: ?>
        Enter a search term above
      <?php endif; ?>
    </div>
    <?php if ($q || $cat): ?>
    <form class="filters" method="GET" id="filterForm">
      <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
      <select name="category" onchange="document.getElementById('filterForm').submit()">
        <option value="0">All Categories</option>
        <?php foreach($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort" onchange="document.getElementById('filterForm').submit()">
        <option value="relevant" <?= $sort=='relevant'?'selected':'' ?>>Most Relevant</option>
        <option value="newest"   <?= $sort=='newest'?'selected':'' ?>>Newest</option>
        <option value="price_asc"  <?= $sort=='price_asc'?'selected':'' ?>>Price: Low → High</option>
        <option value="price_desc" <?= $sort=='price_desc'?'selected':'' ?>>Price: High → Low</option>
      </select>
    </form>
    <?php endif; ?>
  </div>

  <?php if (count($products) > 0): ?>
  <div class="grid">
    <?php foreach($products as $p): ?>
    <div class="product-card">
      <?php if (!empty($p['image'])): ?>
        <img src="uploads/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
      <?php else: ?>
        <div class="img-placeholder">🛍️</div>
      <?php endif; ?>
      <div class="info">
        <div class="cat"><?= htmlspecialchars($p['category_name'] ?? '') ?></div>
        <div class="name"><?= htmlspecialchars($p['name']) ?></div>
        <div>
          <span class="price">৳<?= number_format($p['price'], 2) ?></span>
          <?php if (!empty($p['original_price']) && $p['original_price'] > $p['price']): ?>
            <span class="old-price">৳<?= number_format($p['original_price'], 2) ?></span>
          <?php endif; ?>
        </div>
        <a href="product-details.php?id=<?= $p['id'] ?>" class="btn">View Product →</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php if ($page > 1): ?><a href="?q=<?= urlencode($q) ?>&category=<?= $cat ?>&sort=<?= $sort ?>&page=<?= $page-1 ?>">← Prev</a><?php endif; ?>
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <?php if ($i == $page): ?>
        <span class="active"><?= $i ?></span>
      <?php else: ?>
        <a href="?q=<?= urlencode($q) ?>&category=<?= $cat ?>&sort=<?= $sort ?>&page=<?= $i ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $pages): ?><a href="?q=<?= urlencode($q) ?>&category=<?= $cat ?>&sort=<?= $sort ?>&page=<?= $page+1 ?>">Next →</a><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php elseif ($q || $cat): ?>
  <div class="empty">
    <div class="icon">🔍</div>
    <h3>No products found</h3>
    <p>Try different keywords or browse all categories.</p>
  </div>
  <?php endif; ?>
</div>
</body></html>