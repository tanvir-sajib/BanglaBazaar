<?php
require_once 'config.php';

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if ($product_id == 0) {
    header('Location: product-listing.php');
    exit;
}

// Ensure user is logged in to submit review
if (!isset($_SESSION['user_id'])) {
    header('Location: authentication.php?redirect=reviews-ratings.php?product_id=' . $product_id);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if user has purchased this product (for verified badge)
$purchase_check = $db->query("
    SELECT oi.id FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.user_id = $user_id AND oi.product_id = $product_id AND o.status = 'delivered'
");
$verified_purchase = $purchase_check->num_rows > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write a Review</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .review-container { max-width:600px; margin:30px auto; background:#fff; padding:30px; border-radius:8px; box-shadow:0 0 20px rgba(0,0,0,0.1); }
        .rating-input { display:flex; flex-direction:row-reverse; justify-content:flex-end; gap:5px; }
        .rating-input input { display:none; }
        .rating-input label { font-size:30px; color:#ddd; cursor:pointer; transition:color 0.2s; }
        .rating-input input:checked ~ label,
        .rating-input label:hover,
        .rating-input label:hover ~ label { color:#f39c12; }
        .review-text { width:100%; height:150px; padding:12px; border:1px solid #ddd; border-radius:5px; margin:20px 0; font-family:inherit; }
        .image-upload { border:2px dashed #ddd; padding:20px; text-align:center; border-radius:8px; margin-bottom:20px; cursor:pointer; transition:0.2s; }
        .image-upload:hover { border-color:#3498db; }
        .image-preview { display:flex; gap:10px; flex-wrap:wrap; margin-top:10px; }
        .preview-img { width:80px; height:80px; object-fit:cover; border-radius:5px; border:1px solid #ddd; }
        .verified-badge { display:inline-block; background:#27ae60; color:#fff; padding:5px 12px; border-radius:20px; font-size:14px; margin-bottom:15px; }
        .btn { padding:12px 25px; background:#3498db; color:#fff; border:none; border-radius:5px; cursor:pointer; font-size:16px; }
        .btn:hover { background:#2980b9; }
        .product-info { display:flex; align-items:center; gap:20px; margin-bottom:30px; }
        .product-info img { width:80px; height:80px; object-fit:contain; }
    </style>
</head>
<body>
    <?php include 'navigation-header.php'; ?>
    <div class="review-container">
        <?php
        // Fetch product info
        $prod = $db->query("SELECT name, image FROM products WHERE id = $product_id");
        $product = $prod->fetch_assoc();
        ?>
        <div class="product-info">
            <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="">
            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
        </div>
        
        <h2>Write a Review</h2>
        
        <?php if ($verified_purchase): ?>
        <div class="verified-badge">
            <i class="fas fa-check-circle"></i> Verified Purchase
        </div>
        <?php endif; ?>

        <form action="submit-review.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
            
            <!-- Star Rating Input -->
            <div class="rating-input">
                <input type="radio" name="rating" id="star5" value="5"><label for="star5">★</label>
                <input type="radio" name="rating" id="star4" value="4"><label for="star4">★</label>
                <input type="radio" name="rating" id="star3" value="3"><label for="star3">★</label>
                <input type="radio" name="rating" id="star2" value="2"><label for="star2">★</label>
                <input type="radio" name="rating" id="star1" value="1"><label for="star1">★</label>
            </div>

            <!-- Review Text Box -->
            <textarea name="comment" class="review-text" placeholder="Share your experience with this product..." required></textarea>

            <!-- Image Upload Option -->
            <div class="image-upload" onclick="document.getElementById('fileInput').click();">
                <i class="fas fa-cloud-upload-alt fa-2x"></i>
                <p>Click or drag images to upload (max 5)</p>
                <input type="file" id="fileInput" name="images[]" multiple accept="image/*" style="display:none;" onchange="previewImages(event)">
            </div>
            <div id="imagePreview" class="image-preview"></div>

            <button type="submit" class="btn">Submit Review</button>
        </form>
    </div>

    <script>
        function previewImages(event) {
            let preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            Array.from(event.target.files).forEach(file => {
                let reader = new FileReader();
                reader.onload = function(e) {
                    let img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'preview-img';
                    preview.appendChild(img);
                }
                reader.readAsDataURL(file);
            });
        }
    </script>
</body>
</html>