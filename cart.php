<?php
declare(strict_types=1);

require_once  'config/db.php';
require_once  'includes/auth.php';

$base = um_base_url();
$pdo  = um_db();
$user = um_current_user();

$_SESSION['cart'] = $_SESSION['cart'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!um_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['cart_flash'] = 'Invalid session token. Please try again.';
        um_redirect('cart.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_qty') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $qty = (int) ($_POST['qty'] ?? 0);
        if ($productId > 0) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? LIMIT 1');
                $stmt->execute([$productId]);
                $row = $stmt->fetch();
                if ($row && (int) $row['stock'] > 0) {
                    $_SESSION['cart'][$productId] = min((int) $row['stock'], $qty);
                } else {
                    unset($_SESSION['cart'][$productId]);
                }
            }
        }
    } elseif ($action === 'remove') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$productId]);
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        unset($_SESSION['promo_code']);
    } elseif ($action === 'apply_promo') {
        $code = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
        if ($code === 'URBAN10') {
            $_SESSION['promo_code'] = 'URBAN10';
            $_SESSION['cart_flash'] = 'Promo code URBAN10 applied (10% off).';
        } elseif ($code === '') {
            unset($_SESSION['promo_code']);
            $_SESSION['cart_flash'] = 'Promo code cleared.';
        } else {
            unset($_SESSION['promo_code']);
            $_SESSION['cart_flash'] = 'Unknown promo code. Try URBAN10.';
        }
    }

    um_redirect('cart.php');
}

$cartIds = array_keys(array_filter($_SESSION['cart'], static fn($q) => (int) $q > 0));
$items = [];
$subtotalKes = 0;

if ($cartIds) {
    $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT p.id, p.name, p.category, p.price_kes, p.stock, p.image_path,
                COALESCE(NULLIF(u.shop_name, ''), u.full_name) AS shop_name
         FROM products p
         JOIN users u ON u.id = p.seller_id
         WHERE p.id IN ({$placeholders})"
    );
    $stmt->execute($cartIds);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $pid = (int) $row['id'];
        $qty = min((int) $_SESSION['cart'][$pid], (int) $row['stock']);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);
            continue;
        }
        $_SESSION['cart'][$pid] = $qty;
        $lineTotal = $qty * (int) $row['price_kes'];
        $subtotalKes += $lineTotal;
        $row['qty'] = $qty;
        $row['line_total_kes'] = $lineTotal;
        $items[] = $row;
    }
}

$promoCode = $_SESSION['promo_code'] ?? null;
$discountKes = ($promoCode === 'URBAN10') ? (int) round($subtotalKes * 0.10) : 0;
$totalKes = max(0, $subtotalKes - $discountKes);
$cartCount = array_sum(array_map('intval', $_SESSION['cart']));
$flash = $_SESSION['cart_flash'] ?? null;
unset($_SESSION['cart_flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Your Bag — UrbanMatt</title>
  <link rel="stylesheet" href="<?= um_e($base) ?>/assets/css/main.css" />
</head>
<body>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= um_e($base) ?>/index.php" class="brand">URBAN<span>MATT</span></a>
      <nav class="nav-links">
        <a href="<?= um_e($base) ?>/index.php">Catalog</a>
        <a href="<?= um_e($base) ?>/cart.php" class="active">Bag <span class="badge-count"><?= $cartCount ?></span></a>
        <?php if ($user && in_array($user['role'], ['seller', 'admin'], true)): ?>
          <a href="<?= um_e($base) ?>/seller/dashboard.php">My Shop</a>
        <?php endif; ?>
        <a href="<?= um_e($base) ?>/admin/orders.php">Orders</a>
      </nav>
    </div>
  </header>

  <main class="container section">
    <div class="page-head">
      <div>
        <p class="eyebrow">SESSION BAG</p>
        <h1>Your Bag</h1>
      </div>
      <?php if ($items): ?>
        <form method="post" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />
          <input type="hidden" name="action" value="clear" />
          <button type="submit" class="btn btn-outline btn-sm">Clear Bag</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-success"><?= um_e($flash) ?></div>
    <?php endif; ?>

    <?php if (!$items): ?>
      <div class="form-card">
        <p class="muted">Your bag is currently empty.</p>
        <div style="margin-top: 1rem;">
          <a href="<?= um_e($base) ?>/index.php#shop" class="btn btn-primary">Browse Catalog</a>
        </div>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Shop</th>
              <th>Unit Price</th>
              <th>Quantity</th>
              <th>Line Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td>
                  <div class="current-img">
                    <?php if (!empty($item['image_path'])): ?>
                      <img src="<?= um_e($base . '/' . ltrim((string) $item['image_path'], '/')) ?>" alt="<?= um_e($item['name']) ?>" class="thumb" />
                    <?php endif; ?>
                    <strong><?= um_e($item['name']) ?></strong>
                  </div>
                </td>
                <td class="muted"><?= um_e($item['shop_name']) ?></td>
                <td><?= um_format_kes((int) $item['price_kes']) ?></td>
                <td>
                  <form method="post" class="actions-cell">
                    <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="update_qty" />
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>" />
                    <input type="number" name="qty" min="0" max="<?= (int) $item['stock'] ?>" value="<?= (int) $item['qty'] ?>" style="width: 76px;" />
                    <button type="submit" class="btn btn-outline btn-sm">Update</button>
                  </form>
                </td>
                <td><strong><?= um_format_kes((int) $item['line_total_kes']) ?></strong></td>
                <td>
                  <form method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="remove" />
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>" />
                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="two-col" style="margin-top: 1.5rem; align-items: start;">
        <form method="post" class="form-card stack">
          <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />
          <input type="hidden" name="action" value="apply_promo" />
          <label>Promo Code
            <input type="text" name="promo_code" value="<?= um_e((string) $promoCode) ?>" placeholder="URBAN10" />
          </label>
          <button type="submit" class="btn btn-outline">Apply Promo</button>
        </form>

        <div class="form-card stack">
          <div style="display:flex;justify-content:space-between;">
            <span class="muted">Subtotal</span>
            <strong><?= um_format_kes($subtotalKes) ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span class="muted">Discount<?= $promoCode ? ' (' . um_e($promoCode) . ')' : '' ?></span>
            <strong>-<?= um_format_kes($discountKes) ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;border-top:1px solid var(--border);padding-top:0.75rem;">
            <strong>Total</strong>
            <strong class="price"><?= um_format_kes($totalKes) ?></strong>
          </div>
          <a href="<?= um_e($base) ?>/checkout.php" class="btn btn-primary">Proceed to Checkout</a>
        </div>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
