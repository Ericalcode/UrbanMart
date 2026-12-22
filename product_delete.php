<?php
declare(strict_types=1);

require_once 'db.php';
require_once 'auth.php';

$user = um_require_seller();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !um_verify_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid delete request.');
}

$productId = (int) ($_POST['id'] ?? 0);
if ($productId <= 0) {
    um_redirect('seller/dashboard.php');
}

$pdo = um_db();

$stmt = $pdo->prepare('SELECT image_path FROM products WHERE id = ? AND seller_id = ? LIMIT 1');
$stmt->execute([$productId, (int) $user['id']]);
$product = $stmt->fetch();

if ($product) {
    $del = $pdo->prepare('DELETE FROM products WHERE id = ? AND seller_id = ?');
    $del->execute([$productId, (int) $user['id']]);

    if (!empty($product['image_path'])) {
        $file = realpath(__DIR__ . '/../' . ltrim((string) $product['image_path'], '/'));
        $uploadsRoot = realpath(__DIR__ . '/../assets/img/uploads');
        if ($file && $uploadsRoot && str_starts_with($file, $uploadsRoot) && is_file($file)) {
            @unlink($file);
        }
    }
    $_SESSION['seller_flash'] = 'Listing deleted.';
}

um_redirect('seller/dashboard.php');
