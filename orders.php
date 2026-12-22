<?php
declare(strict_types=1);

require_once  'db.php';
require_once 'auth.php';

$base = um_base_url();
$pdo  = um_db();

$orders = $pdo->query(
    'SELECT id, order_code, customer_name, customer_phone, promo_code, discount_kes, total_kes, status, created_at
     FROM orders
     ORDER BY id DESC
     LIMIT 50'
)->fetchAll();

$itemsByOrder = [];
if ($orders) {
    $ids = array_map(static fn($o) => (int) $o['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT oi.order_id, oi.quantity, oi.unit_price_kes, p.name AS product_name,
                COALESCE(NULLIF(u.shop_name, ''), u.full_name) AS shop_name
         FROM order_items oi
         JOIN products p ON p.id = oi.product_id
         JOIN users u ON u.id = oi.seller_id
         WHERE oi.order_id IN ({$placeholders})
         ORDER BY oi.id ASC"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $itemsByOrder[(int) $row['order_id']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Orders Verification — UrbanMatt</title>
  <link rel="stylesheet" href="<?= um_e($base) ?>/assets/css/main.css" />
</head>
<body>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= um_e($base) ?>/index.php" class="brand">URBAN<span>MATT</span></a>
      <nav class="nav-links">
        <a href="<?= um_e($base) ?>/index.php">Catalog</a>
        <a href="<?= um_e($base) ?>/seller/dashboard.php">My Shop</a>
        <a href="<?= um_e($base) ?>/admin/orders.php" class="active">Orders</a>
      </nav>
    </div>
  </header>

  <main class="container section">
    <div class="page-head">
      <div>
        <p class="eyebrow">VERIFICATION LOG</p>
        <h1>Recent Orders</h1>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Order Code</th>
            <th>Customer</th>
            <th>Items &amp; Shops</th>
            <th>Promo</th>
            <th>Discount</th>
            <th>Total</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$orders): ?>
            <tr>
              <td colspan="8" class="muted">No orders recorded yet.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($orders as $o): ?>
              <?php $lines = $itemsByOrder[(int) $o['id']] ?? []; ?>
              <tr>
                <td><strong><?= um_e($o['order_code']) ?></strong></td>
                <td>
                  <?= um_e($o['customer_name']) ?><br />
                  <span class="muted"><?= um_e($o['customer_phone']) ?></span>
                </td>
                <td>
                  <?php foreach ($lines as $li): ?>
                    <div>
                      <?= (int) $li['quantity'] ?>&times; <?= um_e($li['product_name']) ?>
                      <span class="muted">(<?= um_e($li['shop_name']) ?> — <?= um_format_kes((int) $li['unit_price_kes']) ?>)</span>
                    </div>
                  <?php endforeach; ?>
                </td>
                <td><?= $o['promo_code'] ? um_e($o['promo_code']) : '-' ?></td>
                <td>-<?= um_format_kes((int) $o['discount_kes']) ?></td>
                <td><strong><?= um_format_kes((int) $o['total_kes']) ?></strong></td>
                <td><?= um_e($o['status']) ?></td>
                <td class="muted"><?= um_e($o['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
