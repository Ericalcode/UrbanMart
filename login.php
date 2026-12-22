<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!um_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    } else {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $errors[] = 'Email and password are required.';
        } else {
            $pdo = um_db();
            $stmt = $pdo->prepare('SELECT id, full_name, shop_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                $errors[] = 'Invalid email or password.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'        => (int) $user['id'],
                    'full_name' => $user['full_name'],
                    'shop_name' => $user['shop_name'],
                    'email'     => $user['email'],
                    'role'      => $user['role'],
                ];

                $redirect = $_SESSION['redirect_after_login'] ?? null;
                unset($_SESSION['redirect_after_login']);

                if ($redirect && str_starts_with($redirect, '/')) {
                    header('Location: ' . $redirect);
                    exit;
                }
                um_redirect($user['role'] === 'seller' ? 'seller/dashboard.php' : 'index.php');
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
  <title>Sign In — UrbanMatt</title>
  <link rel="stylesheet" href="../assets/css/main.css" />
</head>
<body class="auth-page">
  <div class="auth-box">
    <a href="../index.php" class="brand">URBAN<span>MATT</span></a>
    <h1>Sign In</h1>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <p><?= um_e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="stack">
      <input type="hidden" name="csrf_token" value="<?= um_e(um_csrf_token()) ?>" />

      <label>Email Address
        <input type="email" name="email" required value="<?= um_e($email) ?>" />
      </label>

      <label>Password
        <input type="password" name="password" required />
      </label>

      <button type="submit" class="btn btn-primary">Sign In</button>
    </form>

    <p class="auth-footer">New here? <a href="register.php">Create an account</a></p>
  </div>
</body>
</html>
