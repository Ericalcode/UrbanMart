<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];
$fullName = '';
$shopName = '';
$email    = '';
$role     = 'seller';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!um_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $shopName = trim((string) ($_POST['shop_name'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $role     = ($_POST['role'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer';

        if ($fullName === '') {
            $errors[] = 'Full name is required.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($role === 'seller' && $shopName === '') {
            $errors[] = 'Shop name is required for seller accounts.';
        }

        if (!$errors) {
            $pdo = um_db();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);

            if ($check->fetch()) {
                $errors[] = 'An account with that email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (full_name, shop_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $fullName,
                    $role === 'seller' ? $shopName : null,
                    $email,
                    $hash,
                    $role,
                ]);

                $_SESSION['user'] = [
                    'id'        => (int) $pdo->lastInsertId(),
                    'full_name' => $fullName,
                    'shop_name' => $role === 'seller' ? $shopName : null,
                    'email'     => $email,
                    'role'      => $role,
                ];

                um_redirect($role === 'seller' ? 'seller/dashboard.php' : 'index.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Account — UrbanMatt</title>
  <link rel="stylesheet" href="../assets/css/main.css" />
</head>
<body class="auth-page">
  <div class="auth-box">
    <a href="../index.php" class="brand">URBAN<span>MATT</span></a>
    <h1>Create Account</h1>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <p><?= um_e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="stack">
      <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />

      <label>Account Type
        <select name="role" id="roleSelect">
          <option value="seller" <?= $role === 'seller' ? 'selected' : '' ?>>Seller (Post &amp; manage products)</option>
          <option value="buyer" <?= $role === 'buyer' ? 'selected' : '' ?>>Buyer</option>
        </select>
      </label>

      <label>Full Name
        <input type="text" name="full_name" required value="<?= um_e($fullName) ?>" />
      </label>

      <label id="shopNameField">Shop Name
        <input type="text" name="shop_name" value="<?= um_e($shopName) ?>" placeholder="e.g. Rift Matte Goods" />
      </label>

      <label>Email Address
        <input type="email" name="email" required value="<?= um_e($email) ?>" />
      </label>

      <label>Password (min 8 chars)
        <input type="password" name="password" required minlength="8" />
      </label>

      <button type="submit" class="btn btn-primary">Register</button>
    </form>

    <p class="auth-footer">Already have an account? <a href="login.php">Sign in</a></p>
  </div>
  <script>
    const roleSelect = document.getElementById('roleSelect');
    const shopField = document.getElementById('shopNameField');
    const syncShopField = () => {
      shopField.style.display = roleSelect.value === 'seller' ? 'flex' : 'none';
    };
    roleSelect.addEventListener('change', syncShopField);
    syncShopField();
  </script>
</body>
</html>
