<?php
require_once 'config.php';

$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search      = isset($_GET['q']) ? trim($_GET['q']) : '';
$sort        = $_GET['sort'] ?? 'default';
$page        = max(1, (int)($_GET['page'] ?? 1));
$limit       = 12;
$offset      = ($page - 1) * $limit;

// Sort
$order_map = [
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'newest'     => 'p.id DESC',
    'name'       => 'p.name ASC',
];
$order_sql = $order_map[$sort] ?? 'p.id DESC';

// Where
$where = "WHERE 1=1";
$params = []; $types = '';
if ($category_id > 0) { $where .= " AND p.category_id = ?"; $params[] = $category_id; $types .= 'i'; }
if (!empty($search))  { $where .= " AND p.name LIKE ?"; $params[] = "%$search%"; $types .= 's'; }

// Count
$cs = $db->prepare("SELECT COUNT(*) as total FROM products p $where");
if ($params) $cs->bind_param($types, ...$params);
$cs->execute();
$total_products = (int)$cs->get_result()->fetch_assoc()['total'];
$total_pages    = max(1, ceil($total_products / $limit));

// Products
$ps = $db->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id $where ORDER BY $order_sql LIMIT ? OFFSET ?");
$fp = array_merge($params, [$limit, $offset]); $ft = $types . 'ii';
$ps->bind_param($ft, ...$fp);
$ps->execute();
$products = $ps->get_result();

// Categories
$cats = $db->query("SELECT * FROM categories ORDER BY name ASC");
$all_cats = $cats->fetch_all(MYSQLI_ASSOC);

// Current category name
$cat_name = 'All Products';
if ($category_id > 0) {
    $cn = $db->prepare("SELECT name FROM categories WHERE id = ? LIMIT 1");
    $cn->bind_param('i', $category_id);
    $cn->execute();
    $cat_name = $cn->get_result()->fetch_assoc()['name'] ?? 'Products';
}

$cat_icons = [
    'Home Grocery'=>'🛒','Fashion - Men'=>'👔','Fashion - Women'=>'👗',
    'Makeup & Beauty'=>'💄','Television (TV)'=>'📺','Air Conditioner (AC)'=>'❄️',
    'Refrigerator & Fridge'=>'🧊','Cars'=>'🚗','Motorcycles & Bikes'=>'🏍️',
    'Bicycles'=>'🚲','Mobile Phones'=>'📱','Computers'=>'🖥️','Laptops'=>'💻',
    'Phone, Laptop & Computer Accessories'=>'🔌','Baby Fashion'=>'👶',
    'Fish, Meat & Vegetables'=>'🥩','Spices & Masala'=>'🌶️','Medicines'=>'💊',
    'Fruits'=>'🍎','Shoes & Footwear'=>'👟','Books'=>'📚','Electronics'=>'⚡',
    'Fashion'=>'👗','Mobiles'=>'📱',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo htmlspecialchars($cat_name); ?> — BanglaBazaar</title>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
    --primary:#ff6b35; --primary-dark:#e55a26; --primary-light:#fff3ee;
    --green:#10b981; --red:#ef4444; --yellow:#f59e0b;
    --bg:#f1f5f9; --white:#fff; --border:#e2e8f0;
    --text:#1e293b; --text2:#475569; --text3:#94a3b8;
    --shadow:0 4px 20px rgba(0,0,0,0.07);
    --shadow-hover:0 12px 40px rgba(255,107,53,0.18);
    --radius:16px;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Nunito',sans-serif;background:var(--bg);color:var(--text);font-size:16px;}

/* ── PAGE HERO ── */
.page-hero {
    background:linear-gradient(135deg,#1a1a2e 0%,#16213e 50%,#0f3460 100%);
    padding:clamp(16px,3vw,28px) clamp(16px,4vw,48px) 0;
}
.hero-inner {
    max-width:1400px;margin:0 auto;
    display:flex;align-items:flex-end;justify-content:space-between;
    gap:16px;flex-wrap:wrap;padding-bottom:20px;
}
.hero-left .breadcrumb {
    font-size:clamp(11px,1.2vw,13px);color:rgba(255,255,255,0.5);margin-bottom:6px;
}
.hero-left .breadcrumb a{color:rgba(255,255,255,0.6);text-decoration:none;}
.hero-left .breadcrumb a:hover{color:var(--primary);}
.hero-left h1{
    font-family:'Baloo 2',cursive;
    font-size:clamp(20px,3vw,32px);font-weight:800;
    color:#fff;margin-bottom:4px;
}
.hero-left .result-info{font-size:clamp(12px,1.3vw,14px);color:rgba(255,255,255,0.55);}
.sort-select{
    padding:10px 16px;background:rgba(255,255,255,0.1);
    border:1.5px solid rgba(255,255,255,0.15);
    border-radius:10px;color:#fff;font-family:'Nunito',sans-serif;
    font-size:clamp(12px,1.3vw,14px);font-weight:600;cursor:pointer;outline:none;
    appearance:none;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='white' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right 12px center;padding-right:36px;
}
.sort-select option{background:#1e293b;color:#fff;}

/* ── CATEGORY PILLS ── */
.cat-pills-wrap{
    background:linear-gradient(135deg,#1a1a2e 0%,#0f3460 100%);
    padding:0 clamp(16px,4vw,48px) 14px;
}
.cat-pills{
    max-width:1400px;margin:0 auto;
    display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;
    scrollbar-width:none;
}
.cat-pills::-webkit-scrollbar{display:none;}
.cat-pill{
    display:flex;align-items:center;gap:6px;
    padding:6px 14px;border-radius:50px;white-space:nowrap;
    text-decoration:none;font-size:clamp(11px,1.2vw,13px);font-weight:700;
    border:1.5px solid rgba(255,255,255,0.12);
    color:rgba(255,255,255,0.75);background:rgba(255,255,255,0.06);
    transition:all .2s;flex-shrink:0;
}
.cat-pill:hover,.cat-pill.active{
    background:var(--primary);border-color:var(--primary);color:#fff;
    box-shadow:0 4px 16px rgba(255,107,53,0.35);
}

/* ── MAIN LAYOUT ── */
.main-wrap{
    max-width:1400px;margin:24px auto;
    padding:0 clamp(12px,3vw,24px);
    display:flex;gap:20px;
}

/* ── SIDEBAR ── */
.sidebar{width:220px;flex-shrink:0;}
.filter-card{
    background:var(--white);border-radius:var(--radius);
    padding:18px;margin-bottom:14px;box-shadow:var(--shadow);
}
.filter-title{
    font-family:'Baloo 2',cursive;font-size:clamp(13px,1.3vw,15px);font-weight:800;
    color:var(--text);margin-bottom:12px;display:flex;align-items:center;gap:8px;
}
.filter-title i{color:var(--primary);}
.cat-filter-item{
    display:flex;align-items:center;gap:8px;
    padding:7px 10px;border-radius:10px;text-decoration:none;
    font-size:clamp(11px,1.2vw,13px);font-weight:600;color:var(--text2);
    transition:all .15s;margin-bottom:3px;
}
.cat-filter-item:hover{background:var(--primary-light);color:var(--primary);}
.cat-filter-item.active{background:var(--primary-light);color:var(--primary);font-weight:700;}
.cat-filter-item .ci{font-size:15px;width:20px;text-align:center;flex-shrink:0;}
.price-range-wrap input[type=range]{
    width:100%;accent-color:var(--primary);cursor:pointer;
}
.price-labels{display:flex;justify-content:space-between;font-size:11px;color:var(--text3);margin-top:6px;}
.price-display{
    text-align:center;margin-top:6px;
    font-size:clamp(13px,1.4vw,15px);font-weight:800;color:var(--primary);
}

/* ── PRODUCT AREA ── */
.product-area{flex:1;min-width:0;}

.empty-state{
    text-align:center;padding:60px 20px;
    background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);
}
.empty-state .icon{font-size:clamp(40px,5vw,64px);margin-bottom:14px;display:block;}
.empty-state h3{font-size:clamp(16px,2vw,20px);font-weight:800;margin-bottom:8px;}
.empty-state p{color:var(--text3);margin-bottom:20px;font-size:clamp(12px,1.3vw,14px);}
.empty-state a{
    display:inline-block;padding:11px 24px;
    background:var(--primary);color:#fff;border-radius:10px;
    text-decoration:none;font-weight:700;font-size:clamp(12px,1.3vw,14px);
}

/* ── PRODUCT GRID ── */
.product-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(clamp(150px,18vw,210px),1fr));
    gap:clamp(12px,2vw,18px);
}
.product-card{
    background:var(--white);border-radius:var(--radius);
    overflow:hidden;box-shadow:var(--shadow);
    transition:transform .25s,box-shadow .25s;
    position:relative;display:flex;flex-direction:column;
}
.product-card:hover{transform:translateY(-5px);box-shadow:var(--shadow-hover);}

.card-img-wrap{
    position:relative;overflow:hidden;
    background:linear-gradient(135deg,#f8fafc,#f1f5f9);
    height:clamp(140px,16vw,180px);
    display:flex;align-items:center;justify-content:center;
}
.card-img-wrap img{width:100%;height:100%;object-fit:cover;transition:transform .4s;}
.product-card:hover .card-img-wrap img{transform:scale(1.07);}
.card-img-wrap .img-ph{font-size:clamp(32px,4vw,48px);}

.badge-discount{
    position:absolute;top:8px;left:8px;
    background:var(--red);color:#fff;
    padding:2px 8px;border-radius:20px;
    font-size:clamp(9px,1vw,11px);font-weight:800;
}
.card-overlay{
    position:absolute;inset:0;
    background:rgba(15,23,42,0.45);
    display:flex;align-items:center;justify-content:center;gap:8px;
    opacity:0;transition:opacity .25s;
}
.product-card:hover .card-overlay{opacity:1;}
.overlay-btn{
    width:clamp(34px,3.5vw,40px);height:clamp(34px,3.5vw,40px);
    border-radius:50%;border:none;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
    font-size:clamp(12px,1.3vw,15px);
    transition:transform .2s,background .2s;
    transform:translateY(8px);
}
.product-card:hover .overlay-btn{transform:translateY(0);}
.overlay-btn:nth-child(1){background:#fff;color:#6366f1;transition-delay:.05s;}
.overlay-btn:nth-child(2){background:#fff;color:var(--red);transition-delay:.1s;}
.overlay-btn:nth-child(3){background:var(--primary);color:#fff;transition-delay:.15s;}
.overlay-btn:hover{transform:translateY(-3px) scale(1.1) !important;}

.out-of-stock-overlay{
    position:absolute;inset:0;background:rgba(255,255,255,0.7);
    display:flex;align-items:center;justify-content:center;
    font-size:clamp(11px,1.3vw,14px);font-weight:800;color:var(--red);
    backdrop-filter:blur(2px);
}

.card-body{padding:clamp(10px,1.5vw,14px);flex:1;display:flex;flex-direction:column;}
.card-cat{font-size:clamp(9px,1vw,11px);font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;}
.low-stock{font-size:clamp(9px,1vw,10px);font-weight:700;color:var(--yellow);margin-bottom:3px;}
.card-name{
    font-size:clamp(12px,1.3vw,14px);font-weight:700;color:var(--text);
    margin-bottom:6px;line-height:1.4;flex:1;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}
.card-stars{color:var(--yellow);font-size:clamp(10px,1.1vw,12px);margin-bottom:6px;}
.card-price-row{display:flex;align-items:center;justify-content:space-between;}
.card-price{font-size:clamp(14px,1.6vw,18px);font-weight:800;color:var(--primary);}
.card-old-price{font-size:clamp(10px,1.1vw,12px);color:var(--text3);text-decoration:line-through;margin-left:4px;}
.card-cart-btn{
    width:clamp(30px,3vw,36px);height:clamp(30px,3vw,36px);
    border-radius:8px;border:none;
    background:linear-gradient(135deg,var(--primary),#ff8c5a);
    color:#fff;cursor:pointer;font-size:clamp(12px,1.3vw,14px);
    display:flex;align-items:center;justify-content:center;
    transition:transform .2s,box-shadow .2s;
    box-shadow:0 4px 12px rgba(255,107,53,0.3);
    flex-shrink:0;
}
.card-cart-btn:hover{transform:scale(1.12);box-shadow:0 6px 18px rgba(255,107,53,0.45);}

/* ── PAGINATION ── */
.pagination{display:flex;justify-content:center;gap:8px;margin-top:28px;flex-wrap:wrap;}
.pagination a,.pagination span{
    padding:8px 14px;border-radius:10px;font-weight:700;
    font-size:clamp(12px,1.3vw,14px);text-decoration:none;transition:all .15s;
}
.pagination a{
    background:var(--white);color:var(--text2);
    box-shadow:0 2px 8px rgba(0,0,0,0.06);border:1.5px solid var(--border);
}
.pagination a:hover{border-color:var(--primary);color:var(--primary);}
.pagination .active{background:var(--primary);color:#fff;border:1.5px solid var(--primary);}

/* ── MODAL ── */
.modal{display:none;position:fixed;z-index:2000;inset:0;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);}
.modal-content{
    background:#fff;margin:5% auto;padding:clamp(16px,3vw,28px);
    width:90%;max-width:800px;border-radius:var(--radius);position:relative;
}
.modal-close{position:absolute;top:12px;right:16px;font-size:20px;cursor:pointer;background:none;border:none;color:var(--text3);}
.modal-close:hover{color:var(--red);}

/* ── RESPONSIVE ── */
@media(max-width:900px){
    .main-wrap{flex-direction:column;}
    .sidebar{width:100%;}
    .product-grid{grid-template-columns:repeat(auto-fill,minmax(140px,1fr));}
}
@media(max-width:500px){
    .product-grid{grid-template-columns:repeat(2,1fr);}
    .hero-inner{flex-direction:column;align-items:flex-start;}
}
</style>
</head>
<body>
<?php include 'navigation-header.php'; ?>

<!-- Page Hero -->
<div class="page-hero">
    <div class="hero-inner">
        <div class="hero-left">
            <div class="breadcrumb">
                <a href="homepage.php">Home</a> › <?php echo htmlspecialchars($cat_name); ?>
            </div>
            <h1><?php echo htmlspecialchars($cat_name); ?></h1>
            <div class="result-info"><?php echo $total_products; ?> products found</div>
        </div>
        <div class="hero-right">
            <select class="sort-select" onchange="location.href=updateParam('sort',this.value)">
                <option value="default"  <?php echo $sort=='default'?'selected':'';?>>🔥 Featured</option>
                <option value="newest"   <?php echo $sort=='newest'?'selected':'';?>>✨ Newest</option>
                <option value="price_asc" <?php echo $sort=='price_asc'?'selected':'';?>>💰 Price: Low → High</option>
                <option value="price_desc" <?php echo $sort=='price_desc'?'selected':'';?>>💎 Price: High → Low</option>
                <option value="name"     <?php echo $sort=='name'?'selected':'';?>>🔤 Name A-Z</option>
            </select>
        </div>
    </div>
</div>

<!-- Category Pills -->
<div class="cat-pills-wrap">
    <div class="cat-pills">
        <a href="product-listing.php" class="cat-pill <?php echo !$category_id?'active':'';?>">
            <span class="icon">🏪</span> All
        </a>
        <?php foreach($all_cats as $cat):
            $icon = $cat_icons[$cat['name']] ?? '🏷️';
            $active = $category_id == $cat['id'] ? 'active' : '';
        ?>
        <a href="product-listing.php?category=<?php echo $cat['id'];?>" class="cat-pill <?php echo $active;?>">
            <span class="icon"><?php echo $icon;?></span>
            <?php echo htmlspecialchars($cat['name']);?>
        </a>
        <?php endforeach;?>
    </div>
</div>

<!-- Main Content -->
<div class="main-wrap">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="filter-card">
            <div class="filter-title"><i class="fas fa-th-large"></i> Categories</div>
            <a href="product-listing.php" class="cat-filter-item <?php echo !$category_id?'active':'';?>">
                <span class="ci">🏪</span> All Products
            </a>
            <?php foreach($all_cats as $cat):
                $icon = $cat_icons[$cat['name']] ?? '🏷️';
                $active = $category_id == $cat['id'] ? 'active' : '';
            ?>
            <a href="product-listing.php?category=<?php echo $cat['id'];?>" class="cat-filter-item <?php echo $active;?>">
                <span class="ci"><?php echo $icon;?></span>
                <?php echo htmlspecialchars($cat['name']);?>
            </a>
            <?php endforeach;?>
        </div>

        <div class="filter-card">
            <div class="filter-title"><i class="fas fa-tag"></i> Price Range</div>
            <div class="price-range-wrap">
                <input type="range" min="0" max="50000" value="50000" id="priceRange"
                       oninput="document.getElementById('priceVal').textContent='৳'+parseInt(this.value).toLocaleString()">
                <div class="price-labels"><span>৳0</span><span>৳50,000</span></div>
                <div class="price-display" id="priceVal">৳50,000</div>
            </div>
        </div>
    </aside>

    <!-- Product Area -->
    <div class="product-area">
        <?php if($products->num_rows > 0): ?>
        <div class="product-grid">
            <?php while($p = $products->fetch_assoc()):
                $discount = (int)($p['discount'] ?? 0);
                $stock    = (int)($p['stock'] ?? $p['quantity'] ?? 99);
                $final    = $discount > 0 ? $p['price'] * (1 - $discount/100) : $p['price'];
            ?>
            <div class="product-card">
                <div class="card-img-wrap">
                    <?php if(!empty($p['image'])): ?>
                        <img src="uploads/products/<?php echo htmlspecialchars($p['image']);?>"
                             onerror="this.parentNode.innerHTML='<div class=\'img-ph\'>🛍️</div>'"
                             alt="<?php echo htmlspecialchars($p['name']);?>">
                    <?php else: ?>
                        <div class="img-ph">🛍️</div>
                    <?php endif;?>

                    <?php if($discount > 0): ?>
                        <div class="badge-discount">-<?php echo $discount;?>%</div>
                    <?php endif;?>

                    <div class="card-overlay">
                        <button class="overlay-btn" onclick="location.href='product-details.php?id=<?php echo $p['id'];?>'" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="overlay-btn" onclick="addToWishlist(<?php echo $p['id'];?>)" title="Wishlist">
                            <i class="fas fa-heart"></i>
                        </button>
                        <button class="overlay-btn" onclick="addToCart(<?php echo $p['id'];?>, this)" title="Add to Cart">
                            <i class="fas fa-cart-plus"></i>
                        </button>
                    </div>

                    <?php if($stock === 0): ?>
                        <div class="out-of-stock-overlay">Out of Stock</div>
                    <?php endif;?>
                </div>

                <div class="card-body">
                    <div class="card-cat"><?php echo htmlspecialchars($p['cat_name'] ?? '');?></div>
                    <?php if($stock > 0 && $stock < 5): ?>
                        <div class="low-stock">⚠ Only <?php echo $stock;?> left!</div>
                    <?php endif;?>
                    <a href="product-details.php?id=<?php echo $p['id'];?>" style="text-decoration:none;color:inherit;">
                        <div class="card-name"><?php echo htmlspecialchars($p['name']);?></div>
                    </a>
                    <div class="card-stars">★★★★☆</div>
                    <div class="card-price-row">
                        <div>
                            <span class="card-price">৳<?php echo number_format($final, 0);?></span>
                            <?php if($discount > 0): ?>
                                <span class="card-old-price">৳<?php echo number_format($p['price'], 0);?></span>
                            <?php endif;?>
                        </div>
                        <?php if($stock > 0): ?>
                        <button class="card-cart-btn" onclick="addToCart(<?php echo $p['id'];?>, this)" title="Add to Cart">
                            <i class="fas fa-cart-plus"></i>
                        </button>
                        <?php endif;?>
                    </div>
                </div>
            </div>
            <?php endwhile;?>
        </div>

        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET,['page'=>$page-1]));?>">← Prev</a>
            <?php endif;?>
            <?php for($i=1;$i<=$total_pages;$i++): ?>
                <?php if($i==$page): ?>
                    <span class="active"><?php echo $i;?></span>
                <?php else: ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET,['page'=>$i]));?>"><?php echo $i;?></a>
                <?php endif;?>
            <?php endfor;?>
            <?php if($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET,['page'=>$page+1]));?>">Next →</a>
            <?php endif;?>
        </div>
        <?php endif;?>

        <?php else: ?>
        <div class="empty-state">
            <span class="icon">🔍</span>
            <h3>No products found</h3>
            <p>Try a different category or browse all products.</p>
            <a href="product-listing.php">Browse All Products</a>
        </div>
        <?php endif;?>
    </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeQuickView()"><i class="fas fa-times"></i></button>
        <div id="quick-view-content">Loading...</div>
    </div>
</div>

<script>
function updateParam(key, val) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, val);
    url.searchParams.delete('page');
    return url.toString();
}

function addToCart(productId, btn) {
    const icon = btn.querySelector('i') || btn;
    fetch('cart-add.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'product_id='+productId+'&quantity=1'
    })
    .then(r=>r.json())
    .then(data => {
        if(data.success) {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i>';
            btn.style.background = '#10b981';
            const cc = document.querySelector('.bb-badge');
            if(cc) cc.textContent = data.count;
            setTimeout(()=>{btn.innerHTML=orig;btn.style.background='';},1500);
        } else alert(data.message||'Could not add to cart.');
    });
}

function addToWishlist(productId) {
    fetch('wishlist-add.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'product_id='+productId
    }).then(r=>r.json()).then(data=>alert(data.message||'Added to wishlist!'));
}

function openQuickView(productId) {
    fetch('quick-view.php?id='+productId)
    .then(r=>r.text()).then(data=>{
        document.getElementById('quick-view-content').innerHTML=data;
        document.getElementById('quickViewModal').style.display='block';
    });
}
function closeQuickView(){document.getElementById('quickViewModal').style.display='none';}
window.onclick=e=>{if(e.target==document.getElementById('quickViewModal'))closeQuickView();}
</script>
</body>
</html>