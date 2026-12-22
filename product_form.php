<?php
declare(strict_types=1);

require_once 'db.php';
require_once 'auth.php';

$user = um_require_seller();
$base = um_base_url();
$pdo  = um_db();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$editing = false;

$product = [
    'name'        => '',
    'category'    => 'Apparel',
    'price_kes'   => '',
    'stock'       => '10',
    'badge'       => '',
    'image_path'  => null,
    'description' => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND seller_id = ? LIMIT 1');
    $stmt->execute([$id, (int) $user['id']]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Product not found or you do not own this listing.');
    }
    $product = $existing;
    $editing = true;
}

$errors = [];
$categories = ['Apparel', 'Home', 'Lighting', 'Accessories', 'Tech', 'Workspace'];

function um_handle_product_upload(array $file, array &$errors): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errors[] = 'Image upload failed. Please try another file.';
        return null;
    }
    if ((int) ($file['size'] ?? 0) > 3 * 1024 * 1024) {
        $errors[] = 'Image must be 3 MB or smaller.';
        return null;
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $errors[] = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }

    $uploadDir = __DIR__ . '/../assets/img/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $errors[] = 'Could not create upload directory.';
        return null;
    }

    $filename = 'um_' . bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        $errors[] = 'Failed to save uploaded image.';
        return null;
    }

    return 'assets/img/uploads/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!um_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    } else {
        $name        = trim((string) ($_POST['name'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? 'Apparel'));
        $priceKes    = (int) ($_POST['price_kes'] ?? 0);
        $stock       = max(0, (int) ($_POST['stock'] ?? 0));
        $badge       = trim((string) ($_POST['badge'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '') {
            $errors[] = 'Product name is required.';
        }
        if ($category === '') {
            $errors[] = 'Category is required.';
        }
        if ($priceKes <= 0) {
            $errors[] = 'Price in KES must be greater than 0.';
        }
        if ($description === '') {
            $errors[] = 'Description is required.';
        }

        $newImagePath = um_handle_product_upload($_FILES['image'] ?? [], $errors);
        $finalImagePath = $newImagePath ?: $product['image_path'];

        if (!$errors) {
            if ($editing) {
                $stmt = $pdo->prepare(
                    'UPDATE products
                     SET name = ?, category = ?, price_kes = ?, stock = ?, badge = ?, image_path = ?, description = ?
                     WHERE id = ? AND seller_id = ?'
                );
                $stmt->execute([
                    $name,
                    $category,
                    $priceKes,
                    $stock,
                    $badge !== '' ? $badge : null,
                    $finalImagePath,
                    $description,
                    $id,
                    (int) $user['id'],
                ]);

                if ($newImagePath && !empty($product['image_path'])) {
                    $oldFile = realpath(__DIR__ . '/../' . ltrim((string) $product['image_path'], '/'));
                    $uploadsRoot = realpath(__DIR__ . '/../assets/img/uploads');
                    if ($oldFile && $uploadsRoot && str_starts_with($oldFile, $uploadsRoot) && is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }

                $_SESSION['seller_flash'] = 'Listing updated.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (seller_id, name, category, price_kes, stock, badge, image_path, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    (int) $user['id'],
                    $name,
                    $category,
                    $priceKes,
                    $stock,
                    $badge !== '' ? $badge : null,
                    $finalImagePath,
                    $description,
                ]);
                $_SESSION['seller_flash'] = 'Product published to your shop.';
            }

            um_redirect('seller/dashboard.php');
        }

        $product['name']        = $name;
        $product['category']    = $category;
        $product['price_kes']   = $priceKes;
        $product['stock']       = $stock;
        $product['badge']       = $badge;
        $product['description'] = $description;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $editing ? 'Edit Product' : 'Post Product' ?> — UrbanMatt</title>
  <link rel="stylesheet" href="<?= um_e($base) ?>/assets/css/main.css" />
</head>
<body>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= um_e($base) ?>/index.php" class="brand">URBAN<span>MATT</span></a>
      <nav class="nav-links">
        <a href="<?= um_e($base) ?>/seller/dashboard.php">Back to My Shop</a>
        <a href="<?= um_e($base) ?>/auth/logout.php">Logout</a>
      </nav>
    </div>
  </header>

  <main class="container section narrow">
    <p class="eyebrow"><?= $editing ? 'UPDATE LISTING' : 'NEW LISTING' ?></p>
    <h1><?= $editing ? 'Edit Product' : 'Post a Product' ?></h1>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <p><?= um_e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="stack form-card">
      <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />

      <label>Product Name
        <input type="text" name="name" required value="<?= um_e((string) $product['name']) ?>" placeholder="e.g. Matte Obsidian Cap" />
      </label>

      <div class="two-col">
        <label>Category
          <select name="category">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= um_e($cat) ?>" <?= $product['category'] === $cat ? 'selected' : '' ?>><?= um_e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Badge (Optional)
          <input type="text" name="badge" value="<?= um_e((string) $product['badge']) ?>" placeholder="New, Bestseller, Limited" />
        </label>
      </div>

      <div class="two-col">
        <label>Price (KES)
          <input type="number" name="price_kes" min="1" step="1" required value="<?= um_e((string) $product['price_kes']) ?>" placeholder="2500" />
        </label>

        <label>Stock Quantity
          <input type="number" name="stock" min="0" step="1" required value="<?= um_e((string) $product['stock']) ?>" />
        </label>
      </div>

      <label>Product Image (Offline JPG, PNG, WebP — max 3 MB)
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" />
      </label>

      <?php if (!empty($product['image_path'])): ?>
        <div class="current-img">
          <span>Current image:</span>
          <img src="<?= um_e($base . '/' . ltrim((string) $product['image_path'], '/')) ?>" alt="Current preview" class="thumb" />
        </div>
      <?php endif; ?>

      <label>Description
        <textarea name="description" rows="4" required placeholder="Materials, dimensions, finish, and care notes."><?= um_e((string) $product['description']) ?></textarea>
      </label>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Publish Product' ?></button>
        <a href="<?= um_e($base) ?>/seller/dashboard.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </main>
</body>
</html>
