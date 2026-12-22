<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$user = um_require_seller();
$base = um_base_url();
$pdo  = um_db();

$stmt = $pdo->prepare(
    'SELECT id, name, category, price_kes, stock, badge, image_path, created_at
     FROM products
     WHERE seller_id = ?
     ORDER BY id DESC'
);
$stmt->execute([(int) $user['id']]);
$products = $stmt->fetchAll();

$totalItems = count($products);
$lowStock   = 0;
$stockValue = 0;

foreach ($products as $p) {
    $qty   = (int) $p['stock'];
    $price = (int) $p['price_kes'];
    if ($qty <= 5) {
        $lowStock++;
    }
    $stockValue += $qty * $price;
}

$flash = $_SESSION['seller_flash'] ?? null;
unset($_SESSION['seller_flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Seller Dashboard — UrbanMatt</title>
  <link rel="stylesheet" href="<?= um_e($base) ?>/assets/css/main.css" />
</head>
<body>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= um_e($base) ?>/index.php" class="brand">URBAN<span>MATT</span></a>
      <nav class="nav-links">
        <a href="<?= um_e($base) ?>/index.php">Storefront</a>
        <a href="<?= um_e($base) ?>/seller/dashboard.php" class="active">My Shop</a>
        <a href="<?= um_e($base) ?>/seller/product_form.php" class="btn btn-primary">+ Post Product</a>
        <a href="<?= um_e($base) ?>/auth/logout.php">Logout</a>
      </nav>
    </div>
  </header>

  <main class="container section">
    <div class="page-head">
      <div>
        <p class="eyebrow">SELLER WORKSPACE</p>
        <h1><?= um_e($user['shop_name'] ?: $user['full_name']) ?></h1>
      </div>
      <a href="<?= um_e($base) ?>/seller/product_form.php" class="btn btn-primary">Post New Product</a>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-success"><?= um_e($flash) ?></div>
    <?php endif; ?>

    <div class="stats-grid">
      <div class="stat-card">
        <span>Active Listings</span>
        <strong><?= $totalItems ?></strong>
      </div>
      <div class="stat-card">
        <span>Low Stock (&le; 5)</span>
        <strong><?= $lowStock ?></strong>
      </div>
      <div class="stat-card">
        <span>Inventory Value</span>
        <strong><?= um_format_kes($stockValue) ?></strong>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Image</th>
            <th>Product</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Badge</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$products): ?>
            <tr>
              <td colspan="7" class="muted">No products posted yet. Click "Post New Product" to publish your first listing.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <?php if (!empty($p['image_path'])): ?>
                    <img src="<?= um_e($base . '/' . ltrim((string) $p['image_path'], '/')) ?>" alt="<?= um_e($p['name']) ?>" class="thumb" />
                  <?php else: ?>
                    <div class="thumb-placeholder">NO IMG</div>
                  <?php endif; ?>
                </td>
                <td><strong><?= um_e($p['name']) ?></strong></td>
                <td><?= um_e($p['category']) ?></td>
                <td><?= um_format_kes((int) $p['price_kes']) ?></td>
                <td><?= (int) $p['stock'] ?></td>
                <td><?= $p['badge'] ? um_e($p['badge']) : '-' ?></td>
                <td class="actions-cell">
                  <a href="<?= um_e($base) ?>/seller/product_form.php?id=<?= (int) $p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" action="<?= um_e($base) ?>/seller/product_delete.php" class="inline-form" onsubmit="return confirm('Delete this listing?');">
                    <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
