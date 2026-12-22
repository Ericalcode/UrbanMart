<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function um_base_url(): string
{
    // Adjust if mounted under a custom path; defaults to project root relative to document root
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $parts = explode('/', trim($script, '/'));
    if (count($parts) >= 2 && in_array($parts[count($parts) - 2], ['auth', 'seller', 'admin'], true)) {
        array_splice($parts, -2);
        return '/' . implode('/', $parts);
    }
    $dir = rtrim(dirname($script), '/\\');
    return ($dir === '' || $dir === '.') ? '' : $dir;
}

function um_redirect(string $path): never
{
    $base = um_base_url();
    $target = str_starts_with($path, '/') ? $path : $base . '/' . ltrim($path, '/');
    header('Location: ' . $target);
    exit;
}

function um_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function um_verify_csrf(?string $token): bool
{
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function um_current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function um_require_login(): array
{
    $user = um_current_user();
    if (!$user) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? um_base_url() . '/index.php';
        um_redirect('auth/login.php');
    }
    return $user;
}

function um_require_seller(): array
{
    $user = um_require_login();
    if (!in_array($user['role'], ['seller', 'admin'], true)) {
        http_response_code(403);
        exit('Seller account required to access this page.');
    }
    return $user;
}

function um_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function um_format_kes(int|float|string $amount): string
{
    return 'KES ' . number_format((int) round((float) $amount), 0, '.', ',');
}
