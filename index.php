<?php
declare(strict_types=1);

require_once 'db.php';
require_once  'auth.php';

$base = um_base_url();
$pdo  = um_db();
$user = um_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    if (!um_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['store_flash'] = 'Invalid session token. Please retry.';
        um_redirect('index.php');
    }

    $productId = (int) ($_POST['product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 1));

    $stmt = $pdo->prepare('SELECT id, name, price_kes, stock, seller_id FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if ($product && (int) $product['stock'] > 0) {
        $_SESSION['cart'] = $_SESSION['cart'] ?? [];
        $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        $nextQty = min((int) $product['stock'], $currentQty + $qty);
        $_SESSION['cart'][$productId] = $nextQty;
        $_SESSION['store_flash'] = $product['name'] . ' added to your bag.';
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    $cat = trim((string) ($_GET['category'] ?? ''));
    $query = http_build_query(array_filter(['q' => $q, 'category' => $cat]));
    um_redirect('index.php' . ($query ? '?' . $query : '') . '#shop');
}

$search   = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

$catStmt = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category ASC');
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT p.id, p.name, p.category, p.price_kes, p.stock, p.badge, p.image_path, p.description,
               COALESCE(NULLIF(u.shop_name, ""), u.full_name) AS shop_name
        FROM products p
        JOIN users u ON u.id = p.seller_id
        WHERE 1=1';
$params = [];

if ($category !== '' && $category !== 'All') {
    $sql .= ' AND p.category = ?';
    $params[] = $category;
}
if ($search !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR u.shop_name LIKE ?)';
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
$flash = $_SESSION['store_flash'] ?? null;
unset($_SESSION['store_flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UrbanMatt — Marketplace</title>
  <link rel="stylesheet" href="<?= um_e($base) ?>/assets/css/main.css" />
</head>
<body>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= um_e($base) ?>/index.php" class="brand">URBAN<span>MATT</span></a>
      <nav class="nav-links">
        <a href="#shop" class="active">Catalog</a>
        <a href="<?= um_e($base) ?>/cart.php">Bag <span class="badge-count"><?= $cartCount ?></span></a>
        <?php if ($user && in_array($user['role'], ['seller', 'admin'], true)): ?>
          <a href="<?= um_e($base) ?>/seller/dashboard.php">My Shop</a>
          <a href="<?= um_e($base) ?>/seller/product_form.php" class="btn btn-primary btn-sm">+ Post Product</a>
        <?php elseif ($user): ?>
          <span class="muted"><?= um_e($user['full_name']) ?></span>
        <?php else: ?>
          <a href="<?= um_e($base) ?>/auth/login.php">Seller Sign In</a>
          <a href="<?= um_e($base) ?>/auth/register.php" class="btn btn-primary btn-sm">Sell on UrbanMatt</a>
        <?php endif; ?>
        <?php if ($user): ?>
          <a href="<?= um_e($base) ?>/auth/logout.php">Logout</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <section class="hero">
    <div class="container">
      <p class="eyebrow">OFFLINE-READY MARKETPLACE</p>
      <h1>Matte essentials.<br />Posted by independent sellers.</h1>
      <p class="subtitle">Every listing is published through a seller account with local image uploads, live stock counts, and KES pricing.</p>
      <div class="hero-actions">
        <a href="#shop" class="btn btn-primary">Browse Catalog</a>
        <a href="<?= um_e($base) ?>/seller/product_form.php" class="btn btn-outline">Post a Product</a>
      </div>
    </div>
  </section>

  <main id="shop" class="container section">
    <?php if ($flash): ?>
      <div class="alert alert-success"><?= um_e($flash) ?></div>
    <?php endif; ?>

    <div class="toolbar">
      <form method="get" action="#shop" class="filter-form">
        <input type="text" name="q" value="<?= um_e($search) ?>" placeholder="Search item or shop..." />
        <select name="category">
          <option value="All">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= um_e((string) $cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= um_e((string) $cat) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        <?php if ($search !== '' || ($category !== '' && $category !== 'All')): ?>
          <a href="<?= um_e($base) ?>/index.php#shop" class="btn btn-outline btn-sm">Reset</a>
        <?php endif; ?>
      </form>
      <span class="muted"><?= count($products) ?> listing<?= count($products) === 1 ? '' : 's' ?></span>
    </div>

    <div class="product-grid">
      <?php if (!$products): ?>
        <p class="muted">No products match your current filter.</p>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <article class="card">
            <div class="card-media">
              <?php if (!empty($p['image_path'])): ?>
                <img src="<?= um_e($base . '/' . ltrim((string) $p['image_path'], '/')) ?>" alt="<?= um_e($p['name']) ?>" />
              <?php else: ?>
                <div class="card-placeholder">URBANMATT</div>
              <?php endif; ?>
              <?php if (!empty($p['badge'])): ?>
                <span class="card-badge"><?= um_e($p['badge']) ?></span>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <span class="card-cat"><?= um_e($p['category']) ?></span>
              <h2 class="card-title"><?= um_e($p['name']) ?></h2>
              <p class="card-shop">Shop: <?= um_e($p['shop_name']) ?></p>
              <p class="card-desc"><?= um_e($p['description']) ?></p>
              <div class="card-footer">
                <div>
                  <div class="price"><?= um_format_kes((int) $p['price_kes']) ?></div>
                  <div class="stock-note"><?= (int) $p['stock'] ?> in stock</div>
                </div>
                <form method="post" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="add_to_cart" />
                  <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>" />
                  <button type="submit" class="btn btn-primary btn-sm" <?= (int) $p['stock'] <= 0 ? 'disabled' : '' ?>>
                    <?= (int) $p['stock'] > 0 ? 'Add to Bag' : 'Sold Out' ?>
                  </button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">
    <div class="container">
      <p>&copy; <?= date('Y') ?> UrbanMatt. Offline PHP &amp; MySQL Marketplace (KES).</p>
    </div>
  </footer>
</body>
</html>
