<?php
// ============================================================
// FILE: BanglaBazaar (UI)/order-confirmation.php  (NEW FILE)
// ============================================================
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: authentication.php"); exit(); }

$order_id = (int)($_GET['order_id'] ?? 0);
if (!$order_id) { header("Location: homepage.php"); exit(); }

// Fetch order
$order_res = mysqli_query($conn,
    "SELECT o.*, u.name as customer_name, u.email
     FROM orders o JOIN users u ON o.user_id = u.id
     WHERE o.id=$order_id AND o.user_id={$_SESSION['user_id']} LIMIT 1");

if (mysqli_num_rows($order_res) === 0) { header("Location: homepage.php"); exit(); }
$order = mysqli_fetch_assoc($order_res);

// Fetch order items
$items_res = mysqli_query($conn,
    "SELECT oi.*, p.name as product_name, p.image
     FROM order_items oi JOIN products p ON oi.product_id = p.id
     WHERE oi.order_id=$order_id");
$items = [];
while ($row = mysqli_fetch_assoc($items_res)) $items[] = $row;
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Order Confirmed! — BanglaBazaar</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;background:#f8fafc;color:#0f172a;padding:40px 20px}
.container{max-width:680px;margin:auto}
.card{background:white;border-radius:20px;padding:40px;box-shadow:0 8px 40px rgba(0,0,0,0.08);margin-bottom:20px}
.success-header{text-align:center;padding-bottom:32px;border-bottom:1px solid #f1f5f9;margin-bottom:32px}
.check{width:72px;height:72px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:32px;color:white}
h1{font-size:26px;font-weight:800;color:#0f172a;margin-bottom:6px}
.sub{color:#64748b;font-size:15px}
.order-id{display:inline-block;background:#ede9fe;color:#6366f1;padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700;margin-top:12px}
.section-title{font-size:14px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.5px;margin-bottom:16px}
.item{display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #f1f5f9}
.item:last-child{border-bottom:none}
.item img{width:56px;height:56px;border-radius:10px;object-fit:cover}
.item .img-placeholder{width:56px;height:56px;border-radius:10px;background:#ede9fe;display:flex;align-items:center;justify-content:center;font-size:22px}
.item .name{flex:1;font-weight:600;font-size:14px}
.item .qty{font-size:13px;color:#64748b}
.item .price{font-weight:700;color:#6366f1}
.summary{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:20px}
.summary-item{background:#f8fafc;border-radius:10px;padding:14px}
.summary-item .label{font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px}
.summary-item .value{font-size:15px;font-weight:700;color:#0f172a}
.total-row{display:flex;justify-content:space-between;align-items:center;padding:16px 0;border-top:2px solid #f1f5f9;margin-top:16px}
.total-row span{font-size:16px;font-weight:800}
.total-row .amount{font-size:22px;color:#6366f1}
.btn-group{display:flex;gap:12px;margin-top:8px}
.btn{flex:1;padding:13px;border-radius:10px;text-align:center;text-decoration:none;font-weight:700;font-size:14px}
.btn-primary{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white}
.btn-outline{border:2px solid #6366f1;color:#6366f1}
.badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700}
.badge-pending{background:#fef3c7;color:#92400e}
.badge-paid{background:#d1fae5;color:#065f46}
</style>
</head><body>
<div class="container">
  <div class="card">
    <div class="success-header">
      <div class="check">✓</div>
      <h1>Order Confirmed! 🎉</h1>
      <p class="sub">Thank you, <?= htmlspecialchars($order['customer_name']) ?>! Your order has been placed successfully.</p>
      <span class="order-id">Order #<?= $order_id ?></span>
    </div>

    <div class="section-title">Order Items</div>
    <?php foreach($items as $item): ?>
    <div class="item">
      <?php if (!empty($item['image'])): ?>
        <img src="uploads/<?= htmlspecialchars($item['image']) ?>" alt="">
      <?php else: ?>
        <div class="img-placeholder">🛍️</div>
      <?php endif; ?>
      <div class="name"><?= htmlspecialchars($item['product_name']) ?><div class="qty">Qty: <?= $item['quantity'] ?></div></div>
      <div class="price">৳<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
    </div>
    <?php endforeach; ?>

    <div class="total-row">
      <span>Total Paid</span>
      <span class="amount">৳<?= number_format($order['total_amount'], 2) ?></span>
    </div>

    <div class="summary">
      <div class="summary-item">
        <div class="label">Payment Status</div>
        <div class="value">
          <span class="badge <?= $order['payment_status'] === 'paid' ? 'badge-paid' : 'badge-pending' ?>">
            <?= ucfirst($order['payment_status'] ?? 'pending') ?>
          </span>
        </div>
      </div>
      <div class="summary-item">
        <div class="label">Payment Method</div>
        <div class="value"><?= ucfirst($order['payment_method'] ?? 'COD') ?></div>
      </div>
      <div class="summary-item">
        <div class="label">Delivery Address</div>
        <div class="value" style="font-size:13px"><?= htmlspecialchars($order['shipping_address'] ?? '') ?></div>
      </div>
      <div class="summary-item">
        <div class="label">Expected Delivery</div>
        <div class="value">3–5 Business Days</div>
      </div>
    </div>

    <div class="btn-group" style="margin-top:28px">
      <a href="user-dashboard.php" class="btn btn-outline">My Orders</a>
      <a href="homepage.php" class="btn btn-primary">Continue Shopping →</a>
    </div>
  </div>
</div>
</body></html>