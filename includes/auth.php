<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, role, address, phone, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $cachedUser = $user ?: null;
    return $cachedUser;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'ADMIN';
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please sign in to continue.');
        header('Location: /login.php');
        exit;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'ADMIN') {
        set_flash('error', 'Admin privileges are required to access this page.');
        header('Location: /index.php');
        exit;
    }
    return $user;
}

function cart_count(): int
{
    $user = current_user();
    if (!$user) {
        return 0;
    }
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    return (int) $stmt->fetchColumn();
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Invalid CSRF token. Please refresh and try again.');
    }
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_price(float $amount): string
{
    $formatted = floor($amount) == $amount
        ? number_format($amount, 0)
        : number_format($amount, 2);
    return $formatted . ' BDT';
}

/**
 * Theme state using both PHP Session and Cookie ('light' | 'dark').
 */
function current_theme(): string
{
    $allowed = ['light', 'dark'];
    if (!empty($_SESSION['theme']) && in_array($_SESSION['theme'], $allowed, true)) {
        return $_SESSION['theme'];
    }
    if (!empty($_COOKIE['theme']) && in_array($_COOKIE['theme'], $allowed, true)) {
        $_SESSION['theme'] = $_COOKIE['theme'];
        return $_COOKIE['theme'];
    }
    $_SESSION['theme'] = 'light';
    return 'light';
}

function set_theme(string $theme): void
{
    $normalized = ($theme === 'dark') ? 'dark' : 'light';
    $_SESSION['theme'] = $normalized;
    setcookie('theme', $normalized, [
        'expires'  => time() + (86400 * 30),
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
