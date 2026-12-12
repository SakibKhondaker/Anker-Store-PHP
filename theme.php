<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$requested = (string) ($_POST['mode'] ?? $_GET['mode'] ?? '');
if ($requested === 'dark' || $requested === 'light') {
    set_theme($requested);
} else {
    set_theme(current_theme() === 'dark' ? 'light' : 'dark');
}

// Redirect safely back to same-origin path
$redirect = (string) ($_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? '/index.php');
$path = parse_url($redirect, PHP_URL_PATH) ?: '/index.php';
$query = parse_url($redirect, PHP_URL_QUERY);
$target = $path . ($query ? '?' . $query : '');
if (!str_starts_with($target, '/')) {
    $target = '/index.php';
}

header('Location: ' . $target);
exit;
